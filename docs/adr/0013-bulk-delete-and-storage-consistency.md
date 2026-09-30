# 0013 — Bulk delete and database/storage consistency

- **Status:** Accepted
- **Date:** 2026-09-30
- **Decision IDs:** D10.1 (see [plan](../PLAN.md#9-decision-log)); builds on ADR-0006 and ADR-0008

## Context

Bonus requirement: users delete several of their own posts in one request, together with their files. The brief
asks how partial failures are handled, and how the database and the storage are kept consistent.

## Options considered

**Partial failures**

1. **All-or-nothing:** reject the whole request if any id is unknown or not owned. Simple to reason about, but it
   punishes normal races: a client retrying after a timeout, or two of the user's devices deleting overlapping
   posts, gets an error for posts that are already gone.
2. **Best effort per id:** delete what the user may delete, report the rest.

**Consistency**

1. Delete files inside the database transaction. A storage failure would roll back the deletion, and a rollback
   after deleting files leaves rows pointing to nothing.
2. Delete rows in the transaction and files afterwards, reconciling if the file step fails.

## Decision

- **Endpoint:** `POST /api/v1/posts/bulk-delete` with `{"ids": [...]}`: 1–100 distinct UUIDs. `POST` rather than
  `DELETE`, because many clients and proxies drop a DELETE body. It answers 200 with
  `{"data": {"deleted": [...], "failed": [{"id", "reason"}]}}`, in request order.
- **Partial failures (best effort):** an unknown id is `not_found`; someone else's post is `forbidden` (the same
  rule as ADR-0006, per item instead of per request). Neither blocks the user's own posts. Invalid input (empty
  list, over 100, not a UUID, duplicates) rejects the whole request with 422 before anything happens.
- **Database: all-or-nothing** for the deletable posts. One transaction locks their rows (`SELECT … FOR UPDATE`, so
  overlapping bulk deletes wait for each other and never double-publish a deletion), runs one `DELETE … WHERE id IN
  (…)`, and lets `ON DELETE CASCADE` remove type rows, likes and comments. Any failure rolls everything back and
  nothing is reported as deleted.
- **Storage:** picture files are removed after the commit by the same queued, retried removal job as single
  deletions (ADR-0008). A rolled-back deletion never queues it. The job deletes files first and rows second, so
  when storage fails the rows stay for the retry.
- **Invariant:** the database never references a missing file. The only possible inconsistency is the opposite:
  files without rows (a removal whose retries all failed, or a crash between writing a file and committing).
- **Reconciliation:** `php artisan images:prune-orphans`, scheduled hourly (`--dry-run` to preview):
  - It removes images that no picture post or avatar references, once older than a grace period (60 minutes by
    default). A picture is uploaded just before its post is saved, so it is briefly unreferenced by design.
  - It deletes media folders (Spatie stores each item under its id) that have no media row behind them.

## Consequences

- Positive: retries and multi-device races are harmless; the response tells the client exactly what happened; the
  database stays consistent under any failure; storage converges within an hour.
- Negative: freeing storage is eventually consistent, and the sweeper scans the media disk's top-level folders.
  That is fine locally or for thousands of folders; with millions on S3 it would read a manifest or use bucket
  inventory reports.
- The scheduler has to run (`artisan schedule:work` locally, cron in production). Sail doesn't start one by
  default.
