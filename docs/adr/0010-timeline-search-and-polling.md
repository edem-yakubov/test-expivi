# 0010 — Timeline pagination, fuzzy search and polling

- **Status:** Accepted
- **Date:** 2026-09-30
- **Decision IDs:** D6.1, D6.2, D6.3 (see [plan](../PLAN.md#9-decision-log)). Amends ADR-0008 on when picture
  files are stored.

## Context

The timeline lists all posts, paginated, with each post's author and like count. It must support searching the
text, including fuzzy matching. A separate, performant endpoint lets clients poll for new posts, and it must know
which posts are new for the client that is polling.

## Decision

### Pagination (D6.1)

Keyset (cursor) pagination on the post id, newest first. Ids are UUID v7, so `ORDER BY id DESC` is creation
order, and the next page is `WHERE id < :cursor` on the primary key. `meta.next_cursor` is opaque and null on the
last page; `limit` is 1–50 (default 20).

Offset pagination was rejected: `OFFSET n` gets slower the deeper you scroll, and new posts arriving between two
requests shift every page, which shows duplicates. Keyset pages are the same cost at any depth and stay stable
while new posts arrive, as the tests show.

**Query cost:** one query returns a page with its authors, type rows, like counts and the viewer's likes (joins,
not N+1); then one batch lookup loads the pictures and avatars, plus the media rows behind them. A test locks a
20-post page with pictures at three queries.

### Fuzzy search (D6.2)

PostgreSQL `pg_trgm` behind the post read model. `q` matches posts whose text contains the query
(case-insensitive `ILIKE`, with `%` and `_` escaped), or, from 3 characters on, has a word similar to it
(`q <% text`, word similarity ≥ 0.6). One GIN trigram index serves both conditions; `EXPLAIN` shows a `BitmapOr`
of two scans on `posts_text_trgm_idx`. For common terms the planner instead walks the primary key backwards and
stops at the page limit. Results stay in time order, so search pages with the same cursor.

**Limits:**

- Trigrams handle missing, extra or wrong letters (`helo`, `hellp` → `hello`) better than swapped ones (`wrold` has
  too few trigrams in common with `world` to reach 0.6).
- Queries of 1–2 characters only match as substrings.
- There is no relevance ranking (results are newest first), no stemming (`running` doesn't find `ran`) and no
  language awareness.
- Very large tables make the GIN index heavy to maintain.

Past that point the next step is a search engine (Meilisearch or OpenSearch via Scout). Only the read model's
search clause would change.

Rejected alternatives: MySQL `FULLTEXT` has no typo tolerance, and a search engine now would add a service and
eventual consistency for a problem PostgreSQL already solves at this scale.

### Polling (D6.3)

`GET /api/v1/posts/poll?after=<id>`. The client tells the server what it has, so the server keeps no per-client
state:

- **Fast path:** a cache entry (Redis) holds the id of the most recently committed post, recorded by a listener
  after each post's transaction commits. If it equals `after`, nothing was published since, and the answer comes
  without a database query (a test asserts zero queries).
- **Otherwise:** posts with `id > after`, newest first, at most 50 (`meta.has_more` tells the client to reload the
  timeline instead), and `meta.next_after` to send next time.
- **Commit-order race:** ids are assigned before commit, so a post can commit a few milliseconds after a post with
  a newer id. A client that polled in between would never see it with a plain `id > after`. Two mitigations:
  1. **Short publish transactions** (this amends ADR-0008). A picture is uploaded before the post's transaction
     opens, and the post id is generated right before the insert, so a slow S3 upload never stretches the gap
     between id and commit. The image belongs to the uploading user; if publishing fails, the image is removed
     again.
  2. **An overlap window.** The query reaches 2 seconds before `after`'s creation time (UUID v7 carries it), so
     late commits inside that window are delivered. The response may repeat posts the client has, and clients
     de-duplicate by id (documented in the OpenAPI spec). A test publishes a post with an older id after a newer
     one and checks it is delivered.
- Throttled to 120 polls per minute per user, only to stop runaway loops.

## Consequences

- Positive: pages cost the same at any depth; search needs no extra infrastructure and uses an index; an idle poll
  costs a single cache read; nothing is lost to commit reordering within 2 seconds.
- Negative: polling clients must de-duplicate, and a publish transaction held open for more than 2 seconds could
  still slip past (none of ours come close). Deleted posts aren't signalled by polling; clients learn it with a
  404 when opening one.
- At larger scale: push (WebSockets/SSE via Laravel Reverb) instead of polling, and a search engine for relevance
  and language features.
