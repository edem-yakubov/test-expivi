# 0011 — Comments and queued email notifications

- **Status:** Accepted; the `comments_count` column is superseded by
  [0014](0014-like-and-comment-counts-in-the-redis-cache.md); amended 2026-10-03 (see [Amendments](#amendments))
- **Date:** 2026-09-30
- **Decision IDs:** D8.1, D8.2; amended by D16.2, D16.3 and D16.6 (see [plan](../PLAN.md#9-decision-log))

## Context

Users place text comments on posts, visible to everyone; only the author can delete a comment. Placing a comment
emails the post's owner, and the brief requires the email to be sent outside the request: the commenter must not
wait for it.

## Decision

**Comments (D8.2):**

- A Comment module owns the `comments` table, which cascades with its post and author. Text is 1–500 characters,
  trimmed. `POST /api/v1/posts/{post}/comments` (201), `GET /api/v1/posts/{post}/comments` (oldest first, like a
  conversation, keyset-paginated), `DELETE /api/v1/comments/{comment}`.
- Only the author deletes: `Comment::delete()` throws `NotCommentAuthor`, which ADR-0003 renders as a 403
  (`/problems/not-comment-author`). This is the same rule and response as posts (ADR-0006), so the API is
  consistent. The post's author can't delete other people's comments either; moderation is out of scope.
- `posts.comments_count` changes in the same transaction as the comment, through the Post module's
  `PostCounters` contract (ADR-0009). `posts:reconcile-counters` fixes drift for both counters. *Since ADR-0014
  the count lives in the Redis cache and changes after the comment is committed: the Comment module publishes
  `CommentPlaced` and `CommentDeleted`, and the Post module moves its cached count (D16.2).*

**Notification (D8.1):**

1. `Comment::place()` records `CommentPlaced` with the post's author, looked up through the Post module's
   `PostDirectory` contract.
2. The event bus dispatches it only after the comment's transaction commits (ADR-0001), so no email is ever sent
   for a comment that rolled back.
3. A **queued listener** (3 attempts, backoff 10 s and 60 s) picks it up on the queue worker. The request itself
   only pushes a job: verified end to end, the comment was answered in 65 ms and the email was sent by the worker
   and received by Mailpit.
4. The application handler decides: no email for a comment on your own post, and none for a comment deleted before
   the job ran. It reads the recipient's address through the Identity module's `UserDirectory` contract, never its
   tables. It then hands a notice to a `PostAuthorNotifier` port.
5. The infrastructure adapter sends an on-demand Laravel mail notification (subject "‹Name› commented on your post",
   quoting the comment). Mailpit catches it in Sail; `MAIL_*` configures a real mailer.

## Consequences

- Positive: commenting is fast and never fails because of mail; a mail outage is retried and ends in `failed_jobs`
  instead of losing the comment; the rules (skip self, skip deleted) are unit-tested without mail.
- Negative: emails arrive a moment later (as fast as the queue); there's no per-user notification preference or
  digest; one email per comment can be noisy on busy posts. If the queue can't be reached right after the commit,
  that email is lost: the failure is reported and the comment request still succeeds, because there is no
  transactional outbox (D16.3).
- With more time: notification settings, batching or digests, and in-app notifications alongside email.

## Amendments

- **2026-10-03** (prompt #20, D16.2): the Comment handlers no longer change the post's comment count. The Post
  module moves it on `CommentPlaced` and `CommentDeleted` (which had no listener before).
- **2026-10-03** (prompt #20, D16.3): a listener that fails after the commit, such as a queue that can't take the
  email job, is reported instead of failing the request.
- **2026-10-03** (prompt #25, D16.6): `CommentModel`, `CommentMapper` and `EloquentCommentRepository` replace the
  query-builder repository. Saving is a plain insert, because a comment never changes after it is placed.
