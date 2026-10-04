# 0014 — Like and comment counts in the Redis cache

- **Status:** Accepted; amended 2026-10-03 (see [Amendments](#amendments))
- **Date:** 2026-10-03
- **Decision IDs:** D15.1 (see [plan](../PLAN.md#9-decision-log)); supersedes the counters of ADR-0009 (D7.2) and
  the `comments_count` column of ADR-0011; amended by D16.2, D16.3 and D16.5

## Context

Every post shows how many likes and comments it has. ADR-0009 kept these as `posts.likes_count` and
`posts.comments_count`, changed with `UPDATE … RETURNING` in the same transaction as the like or comment. That made
the Like and Comment modules write to the Post module's table, added a second write and a row lock to every like (a
popular post serialises its likes), and kept derived data in the posts table. The counts should live in Redis.

## Options considered

1. **Redis as the only store** (INCR/DECR, never recounted). Fastest, but Redis is configured as a cache here: a
   flush, an eviction or a restart without persistence would lose the counts for good.
2. **Invalidate on write, recount on read.** Each change deletes the cached count, and the next read counts the
   rows. Always exact and simple, but a popular post is recounted after every like.
3. **Rows as the truth, Redis as a cache of their counts.**

## Decision

Option 3:

- The `likes` and `comments` rows are the truth. The counter columns are dropped by a migration whose `down()`
  restores and backfills them.
- Redis holds `posts:{id}:likes` and `posts:{id}:comments` through the Laravel cache store, so tests run on the array
  store (and one test on the real Redis store). Keys expire after `posts.counters.ttl` (1 hour by default).
- **Changes** are made by the Post module itself. The Like and Comment modules publish `PostLiked`, `PostUnliked`,
  `CommentPlaced` and `CommentDeleted`; the Post module's `KeepPostCounters` listener moves the count when the event
  is dispatched, which is only after the like or comment is committed, so a rolled-back change is never counted.
  `PostCounters`, the contract other modules see, is read-only. A deleted post's counts are dropped on `PostDeleted`.
  A failing listener is reported and never fails the committed request; the lost change is bounded by the expiry.
  A change is an atomic `INCRBY`/`DECRBY` of the cached count. A count the cache doesn't hold is recounted from the
  rows instead of incremented: the change is already committed, so the recount includes it, and the key gets its
  expiry (incrementing a missing key would create it without one).
- **Reads:** a list page (timeline, profile lists, poll) reads all its counts with one `MGET`; missing counts are
  recounted with one grouped `COUNT` per table and cached. The Like and Comment modules count their own rows
  behind the Post module's `LikeCounts` and `CommentCounts` contracts, so the cache adapter reads no foreign table.
  A timeline page costs three queries with cached counts and five without, whatever its size.
- The like endpoints still answer with the new count: the listener has run by the time the transaction returns, and
  the handler reads the count.
- `posts:reconcile-counters` now recounts every post from its rows and replaces the cached counts, e.g. after a
  manual database edit. Day to day nothing needs it: missing counts are recounted on read, and every count expires.
- Verified against the running stack: a seeded post's cached count matched its rows; a like moved it from 2 to 3
  and the unlike back to 2, without resetting the key's expiry; after the key was deleted, the next read recounted
  2 and cached it for another hour.

## Consequences

- Positive: likes and comments write only their own rows (one write, no lock on the post row); the posts table holds
  no derived data; counts are served from memory; Redis can be flushed at any time without losing anything.
- Negative: counts are eventually consistent. A crash between the commit and the cache update, or a recount racing
  with a change, can leave a count off by one until it expires (at most `posts.counters.ttl`). Cold counts cost two
  grouped queries per page. Redis is now on the read path of every post list.
- With more time: extend the expiry of counts that are read often, and fall back to counting the rows when Redis is
  unavailable.

## Amendments

The Decision section above already describes the amended design.

- **2026-10-03** (prompt #20, D16.2, D16.3): the counts are moved by the Post module's `KeepPostCounters` listener
  on events from Like and Comment. Before, the Like and Comment handlers called `PostCounters` themselves after
  their transaction, so every new source of a count had to remember that call. `PostCounters` became read-only for
  other modules, `PostDeleted` drops a deleted post's counts, and a failing listener is reported instead of failing
  the request.
- **2026-10-03** (prompt #22): a change to a count the cache doesn't hold recounts instead of incrementing, so
  `INCRBY` can no longer create a key without an expiry.
- **2026-10-03** (prompt #24, D16.5): recounting goes through `LikeCounts` and `CommentCounts`, implemented by the
  Like and Comment modules. The cache adapter no longer reads their tables.
