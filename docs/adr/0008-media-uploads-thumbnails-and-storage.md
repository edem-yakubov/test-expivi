# 0008 — Media: uploads, thumbnails, failures and storage

- **Status:** Accepted; amended by [ADR-0010](0010-timeline-search-and-polling.md): picture files are now stored
  before the post's transaction and belong to the uploading user; amended 2026-10-03 (see
  [Amendments](#amendments))
- **Date:** 2026-09-30
- **Decision IDs:** D5.1–D5.5 (see [plan](../PLAN.md#9-decision-log)); follows ADR-0006 for deletion; amended by D16.1

## Context

Picture posts upload their image through the API; avatars do too. The brief asks us to validate files and explain
the limits, store them on configurable storage (local out of the box, S3-compatible by configuration only),
generate thumbnails asynchronously while exposing a processing state, and decide what happens when processing fails.

## Decision

**A Media module owns images** and wraps Spatie Media Library behind the `ImageLibrary` contract. Other modules
store, render and remove images through that contract only and reference them by `ImageId` (shared kernel):

- The `images` table (owner, purpose, status, dimensions) is the module's aggregate. Spatie's `media` table
  (UUID keys) holds the file and its conversions and belongs to the image.
- `post_pictures.image_id` references the image (restrict on delete, so an image in use can't disappear), and so
  does `users.avatar_image_id` (set to null on delete).
- A command hands an upload over as `ImageUpload`: the file's local path and the extension guessed from its
  content. The Media module's laravel-data cast turns the request's file into it after validation, so neither the
  commands nor the contract depend on Laravel's `UploadedFile` (D16.1).

**Upload flow (D5.1):** a picture post is one multipart `POST /api/v1/posts` (`type=picture`, `image`, optional
`text`); an avatar is `POST /api/v1/me/avatar`. The image is stored inside the same transaction as the post, so
there is no separate upload step that could leave unattached files behind. A two-step "upload, then attach"
flow is future work. *Since ADR-0010 a picture post's image is stored just before the post's transaction and
removed again if publishing fails; an avatar is still stored inside its transaction.*

**Validation limits (D5.2)**, enforced before anything is stored:

| Limit | Why |
|-------|-----|
| JPEG, PNG, WebP only, detected from the file content (a text file renamed to `.jpg` is refused) | the formats every client renders; SVG can carry scripts (XSS), GIF animation would be lost in thumbnails |
| at most 5 MB | upload time and storage cost for mobile clients; enforced by validation and by Spatie's `max_file_size` |
| at most 8192×8192 pixels | a small file can decode to gigabytes of pixels (decompression bomb); the header is checked before any processing |

**Thumbnails and state (D5.3):** after the commit, a queued job generates two WebP thumbnails. Pictures keep
their aspect ratio and fit in 480×480 (`small`) and 1280×1280 (`medium`), never upscaled. Avatars are cropped to
squares of 96 and 400 pixels. Every image payload carries `status` (`pending` → `ready` | `failed`), the
original's `width`/`height` (so clients can reserve space), `original_url`, and `thumbnails` once ready.
Stored file names are the image id, never the uploader's file name. Re-encoding the thumbnails drops EXIF
metadata such as GPS.

**Failures (D5.4):** the job is tried 3 times (waiting 10 s, then 60 s). If it still fails, the image becomes
`failed`, the failure is logged, and the job lands in `failed_jobs`. The post **stays published** and clients
show the original image. `php artisan images:retry-failed` puts failed images back to `pending` and queues them
again. A late failure never downgrades an image that is already `ready`.

**Storage (D5.5):** `MEDIA_DISK` selects the disk: `public` (local, via `php artisan storage:link`) by default,
or `s3` for AWS S3 or any S3-compatible store (RustFS in Sail). Nothing else changes. This was verified against
RustFS: the original and both thumbnails land in the bucket and are served from `AWS_URL`. Each media row
remembers its disk, so changing `MEDIA_DISK` later leaves existing files readable. URLs are public, because
every post is visible to all signed-in users anyway.

**Removal and consistency:** removing images (a deleted picture post, a replaced avatar) happens in a queued job
dispatched after the commit, with 5 attempts and backoff. The job deletes the files first and the rows second.
If storage fails, the rows stay, the job retries, and the database never points to a missing file. The media
disks throw on storage errors, so failures can't pass silently.

## Consequences

- Positive: storage and processing are swappable adapters; clients always know what to render; failures degrade
  gracefully (the original stays visible) and can be recovered with one command.
- Negative: a crash between writing the file and committing the post can leave an orphan file. The same goes for
  a removal job whose retries are all used up. The orphan sweeper in Step 10 reconciles storage with the database.
- Limits: the original keeps its EXIF metadata; production would strip it on upload. There are no responsive
  `srcset` variants or video uploads. URLs are permanent public URLs, not signed and expiring.

## Amendments

- **2026-10-03** (prompt #20, D16.1): `ImageLibrary::store()` takes an `ImageUpload` instead of Laravel's
  `UploadedFile`, which the application layer had been importing against its own dependency rule (ADR-0001).
  Validation, limits, storage and thumbnails are unchanged. Checked again on the running stack on 2026-10-04:
  with `MEDIA_DISK=s3` the original and both thumbnails landed on RustFS and were removed again.
