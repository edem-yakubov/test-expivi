# 0006 — Post deletion and authorization

- **Status:** Accepted; amended 2026-10-04 (see [Amendments](#amendments))
- **Date:** 2026-09-30
- **Decision IDs:** D4.4, D4.5; amended by D16.2 (see [plan](../PLAN.md#9-decision-log))

## Context

Only the author can delete a post. The brief asks us to decide what happens to a post's comments, likes and files
when it is deleted, and how the API responds when a user acts on a resource they don't own, applied consistently.

## Options considered

**Deletion**

1. **Hard delete** the post; dependent rows go with it through foreign keys; files are removed afterwards.
2. **Soft delete** (`deleted_at`) with a delayed purge. It allows restore and moderation, but every query has to
   filter deleted rows, counters and uniqueness get subtle, and nothing in the brief asks for a restore.

**Non-owner response**

1. **403 Forbidden:** "you are not allowed to do this".
2. **404 Not Found:** hides that the resource exists.

## Decision

**Hard delete (D4.4):**

- `DELETE /api/v1/posts/{post}` deletes the `posts` row in one transaction. The type rows (`post_videos`,
  `post_pictures`), and later the post's likes and comments, disappear with it through `ON DELETE CASCADE`. The
  database guarantees nothing is left pointing at a deleted post, whichever code path deletes it.
- **Files** are not deleted inside the transaction: storage can't take part in a database transaction, and a slow
  or failing storage call must not block or undo a deletion that already succeeded. The delete handler asks the
  Media module to remove a picture post's image (`ImageLibrary::remove()`), which is a queued, retried job
  dispatched only **after the commit**. So the database never references a missing file; at worst, storage
  briefly holds an orphan until the job succeeds.
- `Post::delete()` records a `PostDeleted` event, which the event bus also dispatches only after the commit. The
  Post module drops the deleted post's cached like and comment counts on it (ADR-0014).
- Deleting an already deleted or unknown post is a 404 (`/problems/post-not-found`).

**403 for non-owners (D4.5):**

- Posts and comments are visible to every signed-in user, so hiding their existence behind a 404 protects nothing,
  and it would confuse clients that just displayed the post. A non-author gets **403** with
  `/problems/not-post-author`.
- The rule lives in the domain (`Post::delete(UserId $actor)` throws `NotPostAuthor`, an `AccessDenied`), not in
  controllers or policies, and ADR-0003 maps every `AccessDenied` to 403 in one place. Comments (Step 8) and bulk
  delete (Step 10) follow the same pattern, which keeps the response consistent across the API.
- The authorization check runs before anything changes: a rejected deletion records no event and touches no row.

## Consequences

- Positive: consistency is enforced by the database; no deleted-flag checks throughout the code; authorization is
  one tested domain rule with one HTTP mapping.
- Negative: deletion can't be undone, and there is no audit trail of deleted content. Both are out of scope, and
  soft deletes or an audit log could be added later without changing the API.
- File removal is eventually consistent (seconds, or longer if storage is down). An orphan sweeper (Step 10)
  covers jobs that fail permanently.

## Amendments

- **2026-10-04** (prompt #32): corrected how files are removed. This ADR was written in Step 4 and said the Media
  module would react to `PostDeleted`. Since Step 5 the delete handlers have asked the image library directly, and
  no listener ever removed files. The behaviour described (removal after the commit, queued and retried) was
  always the one in the code.
- **2026-10-03** (prompt #20, D16.2): `PostDeleted` got its first listener, which drops the deleted post's cached
  counts.
