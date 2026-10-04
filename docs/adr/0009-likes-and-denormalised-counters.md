# 0009 — Likes and denormalised counters

- **Status:** Accepted; the counters (D7.2) are superseded by
  [0014](0014-like-and-comment-counts-in-the-redis-cache.md); amended 2026-10-03 (see [Amendments](#amendments))
- **Date:** 2026-09-30
- **Decision IDs:** D7.1, D7.2; amended by D16.2 and D16.6 (see [plan](../PLAN.md#9-decision-log))

> The like rules below (unique index, idempotent endpoints) still hold. The `likes_count` column is gone: since
> ADR-0014 the counts live in the Redis cache, changed after each commit and recounted from the rows when missing.
> The Like module doesn't change them itself: it publishes `PostLiked` and `PostUnliked`, and the Post module moves
> its cached count (D16.2).

## Context

Users like and unlike posts. A user can like a post only once, even when several requests arrive at the same
time (double taps, retries, flaky mobile networks). Every post in the timeline shows its number of likes, so
counting has to be cheap.

## Options considered

**Uniqueness:** check-then-insert in PHP (racy: two requests both see "not liked" and both insert) versus a
database unique constraint.

**Counting:** a `COUNT(*)` subquery per post on every page (always exact, but the cost grows with popular posts
and hits every timeline request) versus a denormalised `likes_count` column kept in sync.

**API:** a `POST` toggle (not idempotent: a retried request undoes itself) versus `PUT` / `DELETE` on the like.

## Decision

- **Endpoints (D7.1):** `PUT /api/v1/posts/{post}/like` and `DELETE /api/v1/posts/{post}/like`, both idempotent.
  Both answer 200 with `{post_id, liked, likes_count}`, so clients update the card without refetching. An unknown
  post is a 404 (`/problems/post-not-found`, the same type as everywhere else).
- **Once per user:** a `UNIQUE (post_id, user_id)` index plus `INSERT … ON CONFLICT DO NOTHING`. Of several
  concurrent inserts, one wins and the others wait for it, then insert nothing. Verified against the running app
  with 20 parallel requests from one user: all got 200, one row, `likes_count` 1.
- **Counter (D7.2):** `posts.likes_count` (with `CHECK (likes_count >= 0)`) changes only when a like row was
  actually inserted or deleted, in the same transaction, through an atomic
  `UPDATE posts SET likes_count = likes_count ± 1 … RETURNING likes_count`. The row lock serialises concurrent
  changes, so no update is lost and the count always equals the number of rows.
- **Module boundary:** the Like module owns the `likes` table. It changes the counter through the Post module's
  `PostLikeCounter` contract (split into `PostDirectory` and `PostCounters` when comments arrived) rather than
  writing to `posts` directly. The post read model joins `likes` read-only for `viewer.has_liked`.
- **Safety net:** `php artisan posts:reconcile-counters` recomputes the counters from the rows and fixes any drift,
  e.g. after a manual database edit. It normally fixes nothing.
- Likes are deleted with their post or their user (`ON DELETE CASCADE`, ADR-0006).

## Consequences

- Positive: the like rule holds under any concurrency without application locks; timeline pages read counts from a
  column; retries are harmless.
- Negative: two writes per like (the row and the counter), and a hot post's row lock serialises its likes.
  That is fine at this scale; at very high volume, counts would move to sharded counters or an async aggregate.
- Comments count the same way when they arrive (Step 8).

## Amendments

- **2026-10-03** (prompt #20, D16.2): the Like module no longer calls the Post module to change a count. Its
  handlers publish `PostLiked` or `PostUnliked` when a like row was actually added or removed, the Post module
  moves its cached count on the event, and the handlers read the count for their answer through the now read-only
  `PostCounters` contract.
- **2026-10-03** (prompt #25, D16.6): the repository is built on an Eloquent model (`LikeModel`,
  `EloquentLikeRepository`) like the other modules' repositories. The insert is still
  `INSERT … ON CONFLICT DO NOTHING`, which is what the one-like rule rests on.
