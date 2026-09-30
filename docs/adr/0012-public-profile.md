# 0012 — Public profile: header plus paginated lists

- **Status:** Accepted
- **Date:** 2026-09-30
- **Decision IDs:** D9.1 (see [plan](../PLAN.md#9-decision-log))

## Context

Every user has a public profile that shows their posts, the posts they liked and their comments.

## Options considered

1. **One aggregated response** with all three lists embedded. One request, but each list is unbounded: either the
   response grows without limit, or each embedded list needs its own paging inside one document, which is awkward
   for clients and caches.
2. **A header plus three separately paginated lists.**

## Decision

Option 2:

| Endpoint | Content | Order | Served by |
|----------|---------|-------|-----------|
| `GET /api/v1/users/{id}` | name, username, bio, avatar, `counts` (posts, liked posts, comments) | — | Identity |
| `GET /api/v1/users/{id}/posts` | the user's posts | newest first | Post |
| `GET /api/v1/users/{id}/liked-posts` | posts the user liked | most recently liked first | Post |
| `GET /api/v1/users/{id}/comments` | the user's comments (with `post_id`) | newest first | Comment |

- Lists use the same post and comment shapes and the same keyset paging as the timeline (`meta.next_cursor`), so
  clients reuse their rendering and paging code. Liked posts page on the like's own time-ordered id, so the order
  is "when liked", not "when posted".
- The counts come from one query of three index-only `COUNT`s in Identity's read side. It reads the other modules'
  tables read-only, as read models may (ADR-0001). Calling their application layers instead would create a
  dependency cycle, since Comment already depends on Identity. There are no denormalised user counters: one profile
  view isn't a hot path.
- Unknown users are a 404 (`/problems/user-not-found`) on the header and on every list.
- Private fields (the email) appear only on `GET /me`, never on a profile.

## Consequences

- Positive: each list scales independently and loads lazily (tabs, infinite scroll); consistent shapes across the
  API.
- Negative: a full profile screen needs up to four requests, which clients can issue in parallel.
