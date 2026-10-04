# Twitter-like API (Expivi backend assignment)

A Twitter-like REST API built with Laravel 13 and PHP 8.4:
- **Users:** registration, login and public profiles.
- **Posts:** text, picture and video, with a searchable timeline and polling for new posts.
- **Likes and comments,** where each comment emails the post's author.
- **Image uploads** with background thumbnails, on local or S3-compatible storage.

The code is a modular monolith with hexagonal modules (DDD). Every significant choice is recorded as an ADR.

- **Interactive API docs:** <http://localhost:8000/docs> (after starting it, see below)
- **Decisions:** [`docs/adr/`](docs/adr/), with the step-by-step plan in [`docs/PLAN.md`](docs/PLAN.md)
- **How AI was used:** [below](#how-ai-was-used), with every prompt in [`PROMPTS.md`](PROMPTS.md)

## Run it locally

You only need Docker. Laravel Sail runs PHP 8.4, PostgreSQL 18, Redis, Mailpit, RustFS (S3-compatible storage) and
a queue worker in containers.

```bash
git clone https://github.com/edem-yakubov/test-expivi.git
cd test-expivi

# Install PHP dependencies without a local PHP (only needed once: vendor/bin/sail doesn't exist yet)
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
    laravelsail/php84-composer:latest composer install --ignore-platform-reqs

cp .env.example .env
vendor/bin/sail up -d
vendor/bin/sail artisan key:generate
vendor/bin/sail artisan storage:link
vendor/bin/sail artisan migrate --seed    # --seed adds demo content: sign in as demo@example.com / password
```

| Service | Address |
|---------|---------|
| API | <http://localhost:8000> (docs at `/docs`) |
| Mailpit (catches outgoing mail) | <http://localhost:8025> |
| RustFS console (S3-compatible storage) | <http://localhost:9001> (`sail` / `password`) |
| PostgreSQL | `localhost:5432` (`sail` / `password`, databases `laravel` and `testing`) |

**Queue worker:** the `queue` container runs `queue:work` for thumbnails, emails and file clean-up. A worker keeps
the code it started with, so after changing code run `vendor/bin/sail artisan queue:restart`.

**Scheduler:** the hourly orphan sweeper (`images:prune-orphans`) needs `vendor/bin/sail artisan schedule:work`,
or a cron entry in production.

### Try it

```bash
TOKEN=$(curl -s -X POST http://localhost:8000/api/v1/auth/login -H 'Accept: application/json' \
    -H 'Content-Type: application/json' -d '{"email":"demo@example.com","password":"password"}' \
    | php -r 'echo json_decode(stream_get_contents(STDIN))->data->token;')

curl -s 'http://localhost:8000/api/v1/posts?q=helo' -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"
```

## Run the tests

```bash
make ci                     # what CI runs: code style (ECS + Pint) + Larastan level 8 + PHPUnit
make test                   # tests only; make unit, integration or feature for one level
make test MODULE=Post       # one module, the same as running `make test` inside modules/Post
make test FILTER=timeline   # only tests whose name matches
make pint                   # fix the code style (make lint only checks it)
make stan                   # Larastan level 8
make help                   # every target, and the module names
```

- **Make targets:** they run the commands through Sail (`PHP=php` runs them on the host), and every target takes
  `MODULE=<Name>`. Each module has its own small Makefile for the same targets; `make:module` creates it.
  `vendor/bin/sail composer ci` does the same as `make ci`.
- **Code style:** Pint's Laravel preset, plus two layout rules from ECS (`ecs.php`): lines of at most 120
  characters, and each call on another call's result on its own line. `make pint` applies both.
- **Where tests run:** through Sail. They use the separate PostgreSQL `testing` database, which is only reachable
  inside the Docker network.
- **CI:** GitHub Actions runs the same checks, with PostgreSQL and Redis, on every push to `main`.

## The API

All endpoints live under `/api/v1`, and all of them except register and login need
`Authorization: Bearer <token>`. JSON uses snake_case; single resources come wrapped in `data`, lists as
`data` + `meta`.

| Area | Endpoints |
|------|-----------|
| Auth | `POST /auth/register` · `POST /auth/login` · `POST /auth/logout` |
| Me | `GET /me` · `POST /me/avatar` (multipart) · `DELETE /me/avatar` |
| Profiles | `GET /users/{id}` · `GET /users/{id}/posts` · `GET /users/{id}/liked-posts` · `GET /users/{id}/comments` |
| Posts | `GET /posts?q=&cursor=&limit=` (timeline, fuzzy search) · `GET /posts/poll?after=` · `POST /posts` · `GET /posts/{id}` · `DELETE /posts/{id}` · `POST /posts/bulk-delete` |
| Likes | `PUT /posts/{id}/like` · `DELETE /posts/{id}/like` |
| Comments | `GET /posts/{id}/comments` · `POST /posts/{id}/comments` · `DELETE /comments/{id}` |

- **Posts:** each one carries everything a card needs: the author (name, username, avatar), the type-specific
  payload (a picture with its processing status and thumbnails, or a video URL with its provider), the like and
  comment counts, and viewer flags (`can_delete`, `has_liked`).
- **Errors:** every error is an RFC 9457 problem (`application/problem+json`), with a machine-readable `type` such
  as `/problems/not-post-author`.
- **Docs:** everything is described in [`docs/openapi.yaml`](docs/openapi.yaml), and the tests keep it true.

## Architecture

```
modules/
├── Shared/     shared kernel: AggregateRoot, UUID v7 identities, domain error categories, ports
│               (transactions, after-commit event bus, clock), problem+json rendering, module provider base
├── Identity/   users, registration/login (Sanctum tokens), profiles, avatars
├── Post/       posts and their types, timeline, fuzzy search, polling, bulk delete, cached like/comment counts
├── Media/      images: storage, validation limits, queued thumbnails, processing state (Spatie Media Library)
├── Like/       race-safe likes
└── Comment/    comments and the email to the post's author
```

Every module has the same four parts:

| Part | Holds | Depends on |
|------|-------|------------|
| `Domain/` | aggregates, value objects, domain events, repository ports, domain exceptions | pure PHP; nothing from Laravel |
| `Application/` | use cases (handlers), Laravel Data DTOs (input validation and views), ports, contracts for other modules | its domain and the shared kernel |
| `Infrastructure/` | controllers and routes, Eloquent persistence models and mappers, queries, jobs, mail, storage, the module's provider and migrations | anything |
| `Tests/` | `Unit/`, `Integration/`, `Feature/` | anything |

A new module starts from a generator, which creates this layout and registers the module's provider:

```bash
vendor/bin/sail artisan make:module Blog                        # layout + provider
vendor/bin/sail artisan make:module Blog --model=Article --all  # + aggregate, persistence, migration, factory, controller
```

Run it again on an existing module to add another model: it only adds missing files, and prints the provider
lines to paste.

How modules work together:
- **Contracts:** modules talk through each other's application contracts (`PostDirectory`, `PostCounters`,
  `UserDirectory`, `ImageLibrary`) or react to domain events (the Post module keeps its like and comment counts
  from `PostLiked`, `PostUnliked`, `CommentPlaced` and `CommentDeleted`), never by reaching into another module's
  domain or tables.
- **Writes** go through aggregates.
- **List endpoints** use read models that may join other modules' tables read-only (CQRS-lite), so a timeline
  page costs three queries (five while its like and comment counts aren't in the Redis cache yet).
- **Side effects** (emails, thumbnails, file removal) run after the database commit: the event bus defers
  events, and jobs are dispatched `afterCommit`.

## Design decisions and trade-offs

Each row links to its ADR with the options considered, the reasoning and the limits.

| Decision | Why | Trade-off |
|----------|-----|-----------|
| **Modular monolith, hexagonal modules, pure domain + mappers** ([0001](docs/adr/0001-modular-monolith-with-hexagonal-modules.md)) | Business rules are explicit and framework-free (95 unit tests run in about 0.1 s); modules have seams several developers can own | More code (persistence models and mappers, ports); boundaries are checked in review, not by a tool |
| **UUID v7 ids generated in the domain** ([0002](docs/adr/0002-uuid-v7-identifiers-generated-in-the-domain.md)) | Opaque, time-ordered: B-tree friendly and "newest first" for keyset paging | 16-byte keys |
| **RFC 9457 errors; 403 for non-owners** ([0003](docs/adr/0003-api-errors-as-problem-details.md), [0006](docs/adr/0006-post-deletion-and-authorization.md)) | One error shape; ownership is a domain rule mapped to 403 in one place; posts are public, so a 404 would hide nothing | Slightly more verbose than Laravel's default errors |
| **Sanctum personal access tokens** ([0004](docs/adr/0004-authentication-with-sanctum-tokens.md)) | First-party; works for web and mobile; revocable per device; 30-day expiry; throttled login; unknown email and wrong password look identical | A token lookup per request; no refresh tokens |
| **Post types as class table inheritance** ([0005](docs/adr/0005-post-types-as-class-table-inheritance.md)) | One `posts` table for paging and search; real foreign keys for likes and comments; each type table holds only its own fields | A join per type row when reading |
| **Hard delete with cascades; files removed after commit** ([0006](docs/adr/0006-post-deletion-and-authorization.md)) | The database guarantees nothing dangles; storage can't roll back a committed delete | No undo or audit trail |
| **Contract-tested OpenAPI** ([0007](docs/adr/0007-contract-tested-openapi-documentation.md)) | Every feature-test response is validated against the spec, so the docs can't drift (this caught real bugs) | A hand-written spec; OpenAPI 3.0.3 rather than 3.1 because of the validators |
| **Media: queued thumbnails, visible status, graceful failure, config-only S3** ([0008](docs/adr/0008-media-uploads-thumbnails-and-storage.md)) | JPEG/PNG/WebP ≤ 5 MB and ≤ 8192 px (XSS, upload size, decompression bombs); `pending` → `ready`/`failed`, with the original shown on failure plus a retry command; `MEDIA_DISK=s3`, verified against RustFS | The original keeps EXIF; orphaned files are possible until the sweeper runs |
| **Race-safe likes; counts in the Redis cache** ([0009](docs/adr/0009-likes-and-denormalised-counters.md), [0014](docs/adr/0014-like-and-comment-counts-in-the-redis-cache.md)) | A unique index with `ON CONFLICT DO NOTHING` (20 parallel requests gave one like); the rows are the truth, Redis caches each post's counts, moved with `INCRBY` after each commit and recounted from the rows when missing | Counts are eventually consistent (off by one at most until they expire, 1 h); Redis is on the read path of post lists |
| **Keyset paging, `pg_trgm` search, stateless polling** ([0010](docs/adr/0010-timeline-search-and-polling.md)) | Pages cost the same at any depth; typo-tolerant search on one GIN index; an idle poll is one cache read; a 2-second overlap catches out-of-order commits | Search has no relevance ranking or stemming; poll clients de-duplicate by id |
| **Comments with a queued email** ([0011](docs/adr/0011-comments-and-queued-notifications.md)) | The request never waits for mail (65 ms measured); no email for your own post or for a deleted comment | Emails arrive a moment later; no preferences or digests |
| **Profile: header + three paginated lists** ([0012](docs/adr/0012-public-profile.md)) | Each list is unbounded, so each is paged on its own; counts come from one query | Up to four requests for a full profile screen |
| **Bulk delete: best effort per id, all-or-nothing in the database** ([0013](docs/adr/0013-bulk-delete-and-storage-consistency.md)) | Races and retries don't fail the request; one locked transaction; files are removed after commit; the sweeper reconciles | Storage frees space eventually, not immediately |

## Testing

254 tests, run against PostgreSQL (the same engine as production, since search, `uuid` and constraints are
PostgreSQL features):

| Level | Count | What it covers | Why at this level |
|-------|-------|----------------|-------------------|
| Unit | 95 | Value objects, aggregate rules (only the author deletes, one like per user, status transitions), handlers with in-memory doubles | Fast; documents the business rules without a framework |
| Integration | 46 | Repositories and mappers, cascades and CHECK constraints, Sanctum tokens, real GD thumbnails on a fake disk, after-commit event and job behaviour, cached counts (one test against Redis), the sweeper, the seeder, the module generator | Adapters are where persistence and infrastructure bugs hide |
| Feature | 113 | Every endpoint: 401, 403, 404, 422 and the happy path, response shapes (checked against OpenAPI), queued side effects, query-count guards | The contract clients depend on |

- **Also verified by hand against the running stack:**
  - 20 concurrent likes produced one row;
  - thumbnails processed through the Redis worker;
  - comment emails arrived in Mailpit;
  - storage switched to RustFS by configuration only.
- **Not tested:** framework and package internals, such as image resizing quality or Sanctum's hashing.

## Known compromises

- **Modules share one database.** Read models join other modules' tables read-only (the timeline joins `users` and
  `likes`; profile counts read `posts`, `likes` and `comments`). Cached counts no longer do: the Post module asks
  the Like and Comment modules to count their own rows (`LikeCounts`, `CommentCounts`), which is the pattern the
  remaining joins would follow. It keeps a page at a fixed number of queries, but a module can't be moved to its
  own database without first replacing those joins with contract calls or projections.
- **Post and Like/Comment know each other.** Like and Comment call Post's contracts (`PostDirectory`,
  `PostCounters`) and implement its `LikeCounts` / `CommentCounts`; Post listens to their events to keep its
  counts. Both directions go through published contracts and events, never internals, but it is a two-way
  dependency.
- **No transactional outbox.** Events are dispatched after the commit. If Redis is down at that moment, the email
  job or the count change is lost: the failure is reported and the request still succeeds, since its data is
  committed. Counts heal on expiry or with `posts:reconcile-counters`; a lost email is not retried. An outbox table
  with a relay would close this gap.
- **Polling skips posts in a burst.** More than 50 new posts between two polls return the newest 50 with
  `has_more`, and the client reloads the timeline instead of paging through the poll.

## What I left out, and what I'd do with more time

- **Left out:** follow graph and personalised feed, editing posts, reposts and replies, hashtags and mentions,
  email verification and password reset, account deletion, moderation and reporting, video upload and transcoding.
- **More time:**
  - **Real-time:** push (Reverb/WebSockets or SSE) instead of polling.
  - **Search:** a search engine (Meilisearch or OpenSearch via Scout) for relevance, stemming and language
    features.
  - **Architecture checks:** a rule tool such as Deptrac or phpat in CI (rejected here for scope).
  - **Media:**
    - strip EXIF from originals on upload;
    - signed URLs for private media;
    - responsive image variants;
    - a two-step "upload, then attach" flow for flaky mobile networks.
  - **Operations:**
    - a scheduler container and Horizon for queue insight;
    - observability (logs, metrics, traces);
    - rate limits on more endpoints.
  - **Tests:** mutation testing, and load tests for the timeline and polling.

## How AI was used

I built this with Claude Code as a pair (Claude Opus 5.5; the closing review session ran on Claude Fable 5.1):
I made every decision, and the agent implemented, tested and documented. The trail is committed:

- **[`PROMPTS.md`](PROMPTS.md):** every prompt, verbatim, with what was done in response and a session summary.
- **[`docs/PLAN.md`](docs/PLAN.md):** the plan written before any code. Each step started by presenting its open
  decisions with a recommendation; the decision log records what I chose, including where I overrode a
  recommendation (for example `modules/` + `Modules\`, and no Deptrac).
- **[`docs/adr/`](docs/adr/):** 14 decision records written as the work progressed, and amended (with a dated
  note) when a later decision changed how they are carried out.
- **[`AGENTS.md`](AGENTS.md) and [`CLAUDE.md`](CLAUDE.md):** the project rules the agent followed (architecture,
  conventions, logging every prompt), grown as conventions emerged. The Laravel Boost guidelines and skills sit
  alongside them.
- **Commit history:** small commits straight to `main`, never squashed.

## Documentation

| What | Where |
|------|-------|
| The brief | [`docs/ASSIGNMENT.md`](docs/ASSIGNMENT.md) |
| Plan, step status and decision log | [`docs/PLAN.md`](docs/PLAN.md) |
| Architecture Decision Records | [`docs/adr/`](docs/adr/) |
| API specification (OpenAPI 3.0.3) | [`docs/openapi.yaml`](docs/openapi.yaml), rendered at `/docs` |
| Every prompt, verbatim | [`PROMPTS.md`](PROMPTS.md) |
| Agent instructions | [`AGENTS.md`](AGENTS.md), [`CLAUDE.md`](CLAUDE.md) |
