# 0005 — Post types as class table inheritance

- **Status:** Accepted
- **Date:** 2026-09-30
- **Decision IDs:** D4.1, D4.2, D4.3 (see [plan](../PLAN.md#9-decision-log))

## Context

Posts come in three types with their own fields: text, picture (+ text) and video (+ text). The brief forbids one
table holding the columns of every type and asks us to explain the model we choose. The timeline has to list, page
and search all posts together, and likes and comments must reference any post.

## Options considered

1. **Class table inheritance (CTI):** a `posts` base table with what every post has, plus one table per type for
   its own fields, sharing the post's primary key.
2. **Table per type with nothing shared.** No nullable columns at all, but the timeline becomes a `UNION` of three
   tables. Pagination, search and counts get complicated, and likes and comments need a polymorphic reference
   without real foreign keys.
3. **Polymorphic content tables** (Laravel morphs: `posts.postable_type`/`postable_id`). Close to CTI, but the
   reference is a string plus an id, so the database can't enforce integrity.
4. **A JSON column** for type-specific fields. Technically not "a column per type", but it bypasses schema
   validation and indexing, which is exactly what the rule is trying to prevent.

## Decision

Class table inheritance:

| Table | Holds | Keys |
|-------|-------|------|
| `posts` | `id`, `author_id`, `type` (`text`/`picture`/`video`), `text` (nullable), timestamps | PK `id`; FK to `users`; index `(author_id, id)` |
| `post_videos` | `url` (≤ 2048), `provider` | PK and FK `post_id` → `posts`, `ON DELETE CASCADE` |
| `post_pictures` | the picture reference and its fields (Step 5) | same pattern |

A text post needs no extra table: its only field, the text, is shared by all types (picture and video posts use it
as an optional caption). The database backs the rules up with a CHECK constraint on `type` and a CHECK that text
posts always have text.

In the domain, one `Post` aggregate is **composed** with a type-specific `PostContent` (`TextContent`,
`VideoContent`, `PictureContent` in Step 5), which mirrors the table layout. Inheritance would mean three aggregate
classes with duplicated rules. The mapper turns one `posts` row plus its type row into the right content.

Rules (D4.2, D4.3):

- **Text:** at most 280 characters (counted as characters, not bytes), trimmed. Required for text posts, optional
  for the others.
- **Video URL:** https only (clients embed it in https pages), at most 2048 characters, and on an allowed site
  (`POST_VIDEO_ALLOWED_HOSTS`, default `youtube.com,youtu.be,vimeo.com`, subdomains included; empty allows any
  https site). The provider (`youtube`/`vimeo`/null) is detected so clients can pick an embed player. Lookalike
  hosts such as `evilyoutube.com` or `youtube.com.evil.test` are rejected. Stored URLs are loaded without
  re-checking the allowlist, so narrowing the configuration never breaks old posts.
- **Input shape:** `POST /api/v1/posts` takes a `type` discriminator: text posts need `text`; video posts need
  `video_url`, which is forbidden for other types.

## Consequences

- Positive: the timeline, search and counters work on one indexed table; likes and comments get real foreign keys
  to `posts`; each type table only holds its own fields, so there are no columns that are always null for other
  types; adding a type is a new table plus a new `PostContent`, with no change to the others.
- Negative: reading a video or picture post joins its type table (one `LEFT JOIN` per type in the read model).
  Writes touch two tables, inside one transaction.
- Rejected alternative, for the record: a single wide table would be simpler, but the brief rules it out, and it
  would also allow invalid combinations such as a text post with a video URL.
