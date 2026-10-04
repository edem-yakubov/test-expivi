# Implementation Plan — Twitter-like API

> Source brief: [`docs/ASSIGNMENT.md`](ASSIGNMENT.md) · Decisions: [`docs/adr/`](adr/) · Prompt trail: [`PROMPTS.md`](../PROMPTS.md)
>
> This is a living document. We work **one step at a time**: before each step starts, the open decisions of that
> step are presented with a recommendation, the user decides, and the accepted outcome is recorded in the
> [decision log](#9-decision-log) (and as an ADR when it is architecturally significant).

**Status legend:** ✅ done · 🔄 in progress · ⏳ waiting for decisions · ⬜ not started

| Step | Title | Status |
|------|-------|--------|
| 0 | Repository bootstrap & AI trail | ✅ |
| 1 | Tooling & local infrastructure (Sail, PHPUnit, packages, QA) | ✅ |
| 2 | Architecture skeleton & Shared Kernel | ✅ |
| 3 | Identity: registration, login, current user | ✅ |
| 4 | Posts: types, create/show/delete, authorization & errors | ✅ |
| 5 | Media: picture posts, avatars, async thumbnails, storage | ✅ |
| 7 | Likes: idempotent like/unlike under concurrency (done before 6, prompt #9) | ✅ |
| 6 | Timeline: pagination, fuzzy search, polling (needs like counts) | ✅ |
| 8 | Comments: CRUD + queued email to the post owner | ✅ |
| 9 | Public profile: posts, liked posts, comments | ✅ |
| 10 | Bonus: bulk delete with storage consistency | ✅ |
| 11 | API docs, seed data, README, AI-trail wrap-up | ✅ |
| 12 | Module generator `make:module` (after the plan, prompt #14) | ✅ |
| 13 | Makefile: QA gates for the project or one module (prompt #15) | ✅ |
| 14 | Layout rules: one chained call per line, 120-character lines (prompt #16) | ✅ |
| 15 | Like and comment counts in the Redis cache instead of `posts` columns (prompt #17) | ✅ |
| 16 | Architecture review and the refactoring it led to (prompts #19–#33) | ✅ |

---

## 1. Goal

Build a Twitter-like REST API in Laravel covering users, posts (text / picture / video), comments, likes and media
uploads, plus the "beyond CRUD" requirements: fuzzy search, a performant polling endpoint, asynchronous thumbnails
with a visible processing state, race-safe likes, queued email notifications and (bonus) bulk delete. The code
should be structured the way we would structure a large codebase that several developers maintain for years, and
every significant choice must be explainable in the review call.

## 2. Fixed decisions (given in prompt #1)

| Topic | Decision |
|-------|----------|
| Framework / runtime | Laravel 13, PHP 8.4 |
| Local environment | Laravel Sail (Docker Compose) |
| Architecture | DDD, each module fully hexagonal: Domain (Model), Application, Infrastructure, Tests |
| Testing | PHPUnit (Pest, which ships with the skeleton, gets removed) |
| Files | `spatie/laravel-medialibrary` |
| DTOs & input validation | `spatie/laravel-data` (no `FormRequest` classes) |
| Identifiers | UUID v7 for every primary key |
| VCS / hosting | Git + GitHub (the brief requires a private repo with real history) |

## 3. Target architecture (accepted in Step 2, see ADR-0001)

### 3.1 Modules (bounded contexts)

| Module | Owns | Talks to |
|--------|------|----------|
| **Shared** (kernel) | Building blocks: `AggregateRoot`, `DomainEvent`, UUIDv7 identifier base + cross-module IDs (`UserId`, `PostId`), domain exception hierarchy, `Clock`; application ports (`TransactionManager`, `EventBus`), pagination DTOs; Laravel adapters, problem+json error rendering, module service-provider base, test base classes | — |
| **Identity** | Users, registration, login/logout (tokens), current user, public profile header, avatar | Media (upload port) |
| **Post** | Posts and their three types, create/show/delete, bulk delete, timeline, fuzzy search, polling, posts-by-author | Media (upload port) |
| **Media** | Image storage, file validation constraints, thumbnail generation, processing state (pending/ready/failed), disk configuration. Wraps Spatie Media Library behind an application port | — |
| **Like** | Like/unlike, one-like-per-user guarantee | Post (`PostDirectory`, `PostCounters` contracts); publishes `PostLiked` / `PostUnliked`, which Post counts |
| **Comment** | Comments, comments-by-user, notifying the post owner by queued email | Post (contracts), Identity (`UserDirectory`), Media (avatars) |

### 3.2 Layout of one module

```
modules/Post/                     # namespace Modules\Post
├── Domain/                       # pure PHP: no Laravel, no Eloquent, no facades
│   ├── Model/                    # aggregates, entities, value objects (Post, PicturePost, PostText, VideoUrl…)
│   ├── Event/                    # domain events (PostCreated, PostDeleted…)
│   ├── Repository/               # repository interfaces (ports)
│   └── Exception/                # PostNotFound, NotPostAuthor…
├── Application/
│   ├── Command/                  # write use cases: CreatePost + CreatePostHandler…
│   ├── Query/                    # read use cases: query input + handler (Timeline, GetTimelineHandler…)
│   ├── View/                     # output views (Laravel Data); inputs sit next to their handlers (D2.3)
│   └── Port/                     # every interface with an adapter in Infrastructure, read models included
├── Infrastructure/
│   ├── Http/                     # driving adapters: controllers, routes.php
│   ├── Persistence/              # Eloquent models, repository adapters, mappers, Migrations/, factories
│   ├── Search/                   # PostgreSQL trigram search adapter
│   ├── Queue/                    # jobs, listeners
│   └── Provider/                 # PostServiceProvider: binds ports → adapters, loads routes & migrations
└── Tests/
    ├── Unit/                     # domain + application with in-memory adapters (no framework boot)
    ├── Integration/              # adapters against real PostgreSQL / fake storage
    └── Feature/                  # HTTP end-to-end through the kernel
```

`app/` keeps only the Laravel bootstrap (providers list, exception rendering hook); all business code lives in
modules under `modules/`.

### 3.3 Dependency rules

Deptrac was not selected (D1.4), so no tool enforces these rules. They are written down in `AGENTS.md` and checked
in code review for every change.

- `Domain` depends only on `Shared\Domain` and small pure libraries (`ramsey/uuid`).
- `Application` depends on its `Domain`, `Shared\Domain|Application`, and `spatie/laravel-data`.
- `Infrastructure` may depend on everything, including Laravel.
- Across modules, a module may use another module's **Application** contracts (ports, queries, DTOs) and domain
  events, never another module's Domain internals or Infrastructure.
- **CQRS-lite:** writes always go through aggregates and repositories. Reads that list data (timeline, profile)
  use query services that may join tables across modules for performance. They are owned by the module serving the
  endpoint and return DTOs, not aggregates.

### 3.4 Request flow

```
Write: HTTP → Controller → Laravel Data (validated input) → Command handler
            → Aggregate (enforces invariants, records events) → Repository port → Eloquent adapter
            → commit → domain events dispatched after commit → listeners / queued jobs

Read:  HTTP → Controller → Query handler → Read-model port → optimised SQL → Laravel Data view → JSON
```

### 3.5 Cross-cutting conventions (proposed)

- **API:** JSON only, versioned under `/api/v1`, `snake_case` fields, ISO-8601 UTC timestamps.
- **Errors:** RFC 9457 `application/problem+json`, mapped centrally from the domain exception hierarchy
  (`NotFound` → 404, `Forbidden` → 403, `Conflict` → 409, validation → 422).
- **Auth:** every content endpoint needs authentication (the brief says content is for logged-in users only).
- **IDs:** UUIDv7 generated in the Domain (aggregate identity is known before persistence). PostgreSQL `uuid`
  columns. v7 values are time-ordered, so B-tree inserts stay sequential and `ORDER BY id` works as "newest first"
  for keyset pagination.
- **Async:** Redis queues for thumbnails, emails and storage cleanup; jobs are dispatched after commit.
- **N+1 guard:** `Model::preventLazyLoading()` outside production, plus query-count assertions on list endpoints.

## 4. Data model (draft from Step 0; the migrations in each module are the final schema)

| Table | Key columns | Notes |
|-------|-------------|-------|
| `users` | `id uuid PK`, `name`, `username` unique, `email` unique, `password`, `bio` null, timestamps | avatar via Media |
| `personal_access_tokens` | `id uuid PK`, `tokenable` **uuidMorphs**, … | Sanctum, customised for UUIDs |
| `posts` | `id uuid PK`, `author_id FK users`, `type` (`text`/`picture`/`video`, CHECK), `text` null, `likes_count`, `comments_count` (dropped in Step 15: the counts live in the Redis cache), timestamps | base table of class-table inheritance; GIN trigram index on `text`; index `(author_id, id DESC)` |
| `post_pictures` | `post_id uuid PK/FK posts ON DELETE CASCADE`, `media_id`, `alt_text` null | picture-only fields |
| `post_videos` | `post_id uuid PK/FK posts ON DELETE CASCADE`, `url`, `provider` null | video-only fields |
| `media` | Spatie schema with `id uuid PK`, `model` **uuidMorphs**, + `processing_status`, `processing_error` | custom Media model |
| `likes` | `id uuid PK`, `post_id FK CASCADE`, `user_id FK CASCADE`, `created_at`, **UNIQUE (post_id, user_id)** | index `(user_id, id DESC)` for "liked by user" |
| `comments` | `id uuid PK`, `post_id FK CASCADE`, `author_id FK`, `text`, timestamps | indexes `(post_id, id)`, `(author_id, id DESC)` |

## 5. API surface (draft from Step 0; [`docs/openapi.yaml`](openapi.yaml) is the final, contract-tested API)

All routes under `/api/v1`; everything except register/login requires `Authorization: Bearer <token>`.

| Method | Path | Purpose |
|--------|------|---------|
| POST | `/auth/register` | create account → user + token |
| POST | `/auth/login` | → user + token |
| POST | `/auth/logout` | revoke current token |
| GET | `/me` | current user |
| POST / DELETE | `/me/avatar` | upload / remove avatar (multipart) |
| GET | `/users/{id}` | public profile header (name, avatar, bio, counters) |
| GET | `/users/{id}/posts` · `/liked-posts` · `/comments` | profile lists (cursor-paginated) |
| GET | `/posts?q=&cursor=` | timeline, optional fuzzy search |
| GET | `/posts/poll?after={postId}` | posts newer than the client's newest post |
| POST | `/posts` | create text / video (JSON) or picture (multipart) post |
| GET | `/posts/{id}` | single post |
| DELETE | `/posts/{id}` | delete own post |
| POST | `/posts/bulk-delete` | bonus: delete several own posts |
| PUT / DELETE | `/posts/{id}/like` | like / unlike (idempotent) |
| GET / POST | `/posts/{id}/comments` | list / create comments |
| DELETE | `/comments/{id}` | delete own comment |

Each post in a list carries everything a client needs to render it: author (`id`, `name`, `username`, avatar
URLs), `type`, `text`, type-specific payload (picture: processing `status`, original + thumbnail URLs; video: `url`,
`provider`), `likes_count`, `comments_count`, `created_at`, and viewer flags (`liked_by_me`, `can_delete`).

## 6. Testing strategy

| Level | Location | What | Why |
|-------|----------|------|-----|
| Unit | `modules/*/Tests/Unit` | value objects, aggregate invariants (text length, video URL, only-author-deletes, status transitions), command handlers with in-memory repositories | fast, no framework boot, documents the business rules |
| Integration | `modules/*/Tests/Integration` | Eloquent repositories and CTI mapping, trigram search, unique-like constraint, media adapter and conversion-status listeners | adapters are where persistence bugs hide; needs real PostgreSQL |
| Feature | `modules/*/Tests/Feature` | every endpoint: 401 / 422 / 403 / happy path, JSON shape checked against OpenAPI, side effects with `Queue` / `Notification` / `Storage` fakes, query-count guard on lists | the contract clients depend on |

Tests run against a dedicated PostgreSQL `testing` database (Sail creates it), not SQLite, because search,
`uuid` columns and constraint behaviour are PostgreSQL-specific (accepted in D2.6). We don't test framework or
Spatie internals (image resizing itself).

## 7. Quality gates & tooling

- `composer lint` (Pint), `composer analyse` (Larastan, level 8), `composer test` (PHPUnit); `composer ci` runs
  all three.
- The root `Makefile` runs the same gates through Sail (`make ci`, `make test`, `make lint`, `make pint`,
  `make stan`), for the whole project or one module (`MODULE=Post`, or the module's own Makefile) (Step 13).
- ECS (`ecs.php`) adds two layout rules to Pint: one chained call per line and at most 120 characters per line.
  `composer lint` / `make lint` check them, `composer format` / `make pint` apply them (Step 14).
- GitHub Actions runs the same gates with PostgreSQL + Redis service containers on every push to `main`.
- Definition of Done for each step: tests green, all gates green, OpenAPI updated for new endpoints, ADR written
  for accepted decisions, plan status and `PROMPTS.md` outcome updated, commits pushed to `main`.

## 8. Implementation steps

### Step 0 — Repository bootstrap & AI trail ✅

- [x] `git init` (`main`), baseline commit of the untouched skeleton
- [x] `AGENTS.md` project rules (outside the Boost-generated block), `CLAUDE.md` workflow, `PROMPTS.md`
- [x] `docs/ASSIGNMENT.md`, this plan, ADR scaffold
- [x] Private GitHub repository [`edem-yakubov/test-expivi`](https://github.com/edem-yakubov/test-expivi), `main`
  pushed (**D0.1**)

### Step 1 — Tooling & local infrastructure ✅

- [x] `composer.json`: `php ^8.4`
- [x] Sail with PostgreSQL 18, Redis, Mailpit, RustFS (**D1.1**, **D1.2**) plus a `queue` worker service in
  `compose.yaml` (restarts itself after `queue:restart`); `APP_PORT=8000` because port 80 is taken on the dev machine
- [x] Replace Pest with PHPUnit: remove Pest packages and `tests/Pest.php`, convert the example tests, point
  `phpunit.xml` at the PostgreSQL `testing` database (**D2.6**). The `Integration` suite and module globs follow
  in Step 2
- [x] Install the fixed packages: `spatie/laravel-data`, `spatie/laravel-medialibrary`, plus
  `league/flysystem-aws-s3-v3` (the brief needs S3 to be a config-only switch). Their config and migrations are
  published in the steps that use them. Sanctum moved to Step 3, after the auth decision **D3.1**
- [x] Remove frontend scaffolding (**D1.3**)
- [x] Larastan level 8, composer QA scripts, GitHub Actions workflow (**D1.4**)
- [x] Regenerate Boost guidelines (`boost.json`: `sail: true`, PHPUnit instead of Pest, no Tailwind skill); the
  Boost MCP server now runs through Sail
- [x] README quick start for a fresh clone
- Done when: `sail up -d`, `sail artisan migrate` and `sail composer ci` are green locally and on GitHub Actions
  (met: all green, first CI run passed)

### Step 2 — Architecture skeleton & Shared Kernel ✅

- [x] `modules/` layout, `Modules\` PSR-4 autoload (module tests excluded from the production classmap),
  `phpunit.xml` suites globbing `modules/*/Tests/{Unit,Integration,Feature}`, Larastan over `modules/`
  (**D2.1**, **D2.5**, **D2.6**)
- [x] `ModuleServiceProvider` base: binds ports to adapters, loads `Infrastructure/Http/routes.php` under
  `/api/v1` and `Infrastructure/Persistence/Migrations`
- [x] Shared Domain: `AggregateRoot` (records events), `DomainEvent`, `Identifier` (UUIDv7), `UserId`, `PostId`,
  exception hierarchy (`NotFound`, `AccessDenied`, `Conflict`, `InvariantViolation`) with domain error codes
- [x] Shared Application ports: `TransactionManager`, `EventBus` (dispatches after commit), `Clock` (the Domain
  receives time as an argument and stays deterministic). The cursor-page DTO moves to Step 6 with **D6.1**
- [x] Shared Infrastructure: Laravel adapters for the ports, RFC 9457 problem+json rendering (**D2.7**)
- [x] Tests at every level: unit (domain building blocks), integration (transactions and after-commit events
  on PostgreSQL), feature (problem+json over HTTP)
- [x] ADR-0001 (modular DDD + hexagonal), ADR-0002 (UUIDv7), ADR-0003 (problem details)
- Done: 30 tests (13 unit, 6 integration, 11 feature); Pint, Larastan level 8 and CI green

### Step 3 — Identity ✅

- [x] `User` aggregate (`Email`, `Username`, `DisplayName`, `Bio`, `HashedPassword`), `UserRegistered` event,
  `UserRepository` port with an Eloquent adapter that turns unique-index races into domain errors
- [x] Sanctum installed without `install:api` (modules own their routes). UUID token model, `user` morph alias,
  30-day token lifetime, token-only guard
- [x] `POST /auth/register` (201, signs in), `POST /auth/login` (200), `POST /auth/logout` (current device only),
  `GET /me`, `GET /users/{id}` (public header, no email)
- [x] Login and register throttled; identical answers for unknown email and wrong password; API guests always get a
  401 problem
- [x] Shared additions: field-level domain errors, `CurrentActor`, strict Eloquent mode, required morph map,
  snake_case + `data`-wrapped responses
- [x] ADR-0004 (authentication)
- Done: 82 tests (39 unit, 12 integration, 31 feature); Pint, Larastan level 8 and CI green

### Step 4 — Posts core ✅

- [x] Class-table-inheritance schema (**D4.1**): `posts` + `post_videos`, CHECK constraints, cascading type rows
- [x] `Post` aggregate composed with a type-specific `PostContent` (`TextContent`, `VideoContent`; `PictureContent`
  in Step 5), `PostText` (**D4.2**), `VideoUrl` with a configurable allowlist and provider detection (**D4.3**)
- [x] `POST /posts`, `GET /posts/{post}`, `DELETE /posts/{post}`. Only the author deletes → 403
  `/problems/not-post-author` (**D4.5**); deletion cascades and publishes `PostDeleted` after commit (**D4.4**)
- [x] Read model: one query with the author embedded and viewer flags (`viewer.can_delete`)
- [x] API docs pulled forward (**D11.1**): `docs/openapi.yaml` (OpenAPI 3.0.3), every feature-test response
  validated against it, Swagger UI at `/docs`
- [x] ADR-0005 (post types), ADR-0006 (deletion and authorization), ADR-0007 (API docs)
- Done: 138 tests (68 unit, 17 integration, 53 feature); Pint, Larastan level 8 and CI green

### Step 5 — Media & picture posts ✅

- [x] Media module behind the `ImageLibrary` contract: `images` aggregate (owner, purpose, status, dimensions),
  Spatie's `media` table on UUIDs, `ImageId` in the shared kernel
- [x] Picture posts via one multipart `POST /posts` (**D5.1**) with content-based validation: JPEG/PNG/WebP,
  ≤ 5 MB, ≤ 8192×8192 px (**D5.2**)
- [x] Queued WebP thumbnails after commit, `pending` → `ready` | `failed` exposed on every image (**D5.3**)
- [x] 3 attempts with backoff, then `failed`; the original stays visible; `images:retry-failed` (**D5.4**)
- [x] `MEDIA_DISK` switches local ↔ S3/RustFS, verified against RustFS; media disks throw on storage errors
  (**D5.5**)
- [x] Avatars (`POST`/`DELETE /me/avatar`) on the same pipeline; avatars on accounts, profiles and post authors
- [x] File removal after commit (files first, then rows), for deleted picture posts and replaced avatars
- [x] ADR-0008
- Done: 170 tests; Pint, Larastan level 8 and CI green

### Step 7 — Likes ✅ (done before Step 6)

- [x] `PUT` / `DELETE /posts/{id}/like`, idempotent, answering `{post_id, liked, likes_count}` (**D7.1**)
- [x] Once per user: `UNIQUE (post_id, user_id)` + `INSERT … ON CONFLICT DO NOTHING`, verified with 20 parallel
  requests (one row, count 1)
- [x] `posts.likes_count` changed atomically with the row, via the Post module's counter contract (later split into `PostDirectory` + `PostCounters`);
  `posts:reconcile-counters` as a safety net (**D7.2**)
- [x] `likes_count` and `viewer.has_liked` on every post; ADR-0009

### Step 6 — Timeline ✅

- [x] `GET /posts`: keyset pagination on the UUID v7 id, opaque cursor, 1–50 per page (**D6.1**); three queries per
  page (guarded by a test)
- [x] Search: `ILIKE` substring + `pg_trgm` word similarity on one GIN index, time order kept (**D6.2**)
- [x] `GET /posts/poll?after=`: cached "last published" fast path with zero queries, 2 s overlap window, max 50 with
  `has_more`, throttled (**D6.3**); picture uploads moved before the publish transaction (amends ADR-0008)
- [x] ADR-0010
- Done: 202 tests; Pint, Larastan level 8 and CI green

### Step 8 — Comments ✅

- [x] Comment module: place (1–500 chars), list oldest first (keyset), delete (author only → 403) (**D8.2**)
- [x] `posts.comments_count` via `PostCounters` (the Post contract split into `PostDirectory` + `PostCounters`);
  cascades with post and author; reconcile command covers both counters
- [x] `CommentPlaced` → queued listener after commit → on-demand mail to the post's author, skipping own posts and
  deleted comments; recipient from Identity's `UserDirectory` contract (**D8.1**); verified with Mailpit
- [x] ADR-0011

### Step 9 — Public profile ✅

- [x] `GET /users/{id}` with `counts`; `/users/{id}/posts`, `/liked-posts` (by like time), `/comments`, all
  keyset-paginated and 404 for unknown users (**D9.1**)
- [x] ADR-0012
- Done: 229 tests; Pint, Larastan level 8 and CI green

### Step 10 — Bulk delete (bonus) ✅

- [x] `POST /posts/bulk-delete`: 1–100 ids, best effort per id (`not_found`, `forbidden`), all-or-nothing in the
  database (rows locked, one DELETE, cascades) (**D10.1**)
- [x] Picture files removed after commit (files first, rows second); `images:prune-orphans` hourly for
  unreferenced images (grace period) and stray media folders
- [x] ADR-0013

### Step 11 — Docs & delivery ✅

- [x] OpenAPI kept current since Step 4 and contract-tested (**D11.1**)
- [x] Demo seed data through the use cases (demo@example.com / password)
- [x] README: run and test, API overview, architecture, decisions and trade-offs, testing, left out and more time,
  AI usage
- [x] Session summary in `PROMPTS.md`
- Done: 239 tests (96 unit, 32 integration, 111 feature); Pint, Larastan level 8 and CI green

### Step 12 — Module generator ✅ (after the plan, prompt #14)

- [x] `php artisan make:module <Name>`: the module layout and its provider, registered in `bootstrap/providers.php`
  (**D12.1**)
- [x] `--model=` (aggregate, id, repository port, Eloquent model, mapper and repository adapter, bound in the
  provider with a morph alias), `--migration`, `--factory`, `--controller` (empty controller and routes file),
  `--all`, `--force`
- [x] On an existing module, only missing files are added; the provider and `routes.php` are never overwritten, and
  the wiring they need is printed instead (**D12.2**)
- Done: 246 tests (96 unit, 38 integration, 112 feature); generated modules pass Pint, Larastan level 8 and the
  suite as generated

### Step 13 — Makefile ✅ (prompt #15)

- [x] Root `Makefile`: `test`, `unit`, `integration`, `feature`, `lint`, `pint`, `stan`, `ci` and `help`, through
  Sail by default (`PHP=php` for the host); `FILTER=` narrows the tests
- [x] Every target takes `MODULE=<Name>`; each module also has a Makefile that runs the root targets for itself
  (`make test` inside `modules/Post`). `make:module` creates it, and created the existing modules' copies

### Step 14 — Layout rules ✅ (prompt #16)

- [x] ECS next to Pint, limited to layout rules (**D14.1**): a project fixer puts every call on another call's
  result on its own line (Symplify's own fixer skips static and function-call chains); Symplify's LineLengthFixer
  splits long argument, parameter and array lists; a line-length sniff fails on any line over 120 (**D14.2**)
- [x] The whole codebase reformatted once in a separate `style:` commit, listed in `.git-blame-ignore-revs`; long
  comments, strings, attributes and conditions wrapped by hand
- [x] `make lint` / `composer lint` (and so CI) check the rules; `make pint` / `composer format` apply them. The
  `make:module` stubs follow them, so generated modules pass as generated

### Step 15 — Counts in the Redis cache ✅ (prompt #17)

- [x] `posts.likes_count` / `comments_count` dropped; the likes and comments rows are the truth and Redis caches each
  post's counts (`posts:{id}:likes`, `posts:{id}:comments`, 1-hour TTL) (**D15.1**)
- [x] `PostCounters` changes a count after the like or comment is committed, with `INCRBY`/`DECRBY`; a count the
  cache lacks is recounted from the rows. List pages read all counts with one `MGET`, recounting misses with one
  grouped query per table
- [x] `posts:reconcile-counters` recounts every post and refreshes the cache; ADR-0014 (amends 0009 and 0011)
- Done: 253 tests (97 unit, 44 integration, 112 feature); verified on the running stack against Redis

### Step 16 — Architecture review and refactoring ✅ (prompts #19–#33)

- [x] Review of the finished project (prompt #19): eight findings and five smaller risks; the user chose what to fix
- [x] Uploads reach commands as `ImageUpload`, not as Laravel's `UploadedFile` (**D16.1**)
- [x] Like and Comment publish events and the Post module moves its cached counts; `PostCounters` is read-only for
  other modules (**D16.2**). A listener that fails after the commit is reported, not thrown (**D16.3**)
- [x] `PostNotFound` / `UserNotFound` once in the Shared kernel, `AuthorView` in Identity's contracts,
  `UserRegistered` removed (**D16.4**)
- [x] Counter keys always get an expiry; saving a post is a plain insert; the README names the known compromises
  (one shared database, no outbox, the poll burst) (prompt #22)
- [x] Like and Comment count their own rows behind the Post module's `LikeCounts` / `CommentCounts` (**D16.5**)
- [x] Eloquent-based repositories in every module (**D16.6**)
- [x] `Application/View` for output views; every interface with an Infrastructure adapter in `Application/Port`
  (**D16.7**)
- [x] The result checked against the brief on the running stack: every requirement met (prompt #31)
- [x] Accepted ADRs may be amended; amendments recorded in ADR-0001, 0003, 0004, 0006, 0008, 0009, 0011 and 0014
  (**D16.8**)
- [x] Wrong credentials answer 401 instead of 422 (**D16.9**)
- Done: 254 tests (95 unit, 46 integration, 113 feature)

## 9. Decision log

Status: **Fixed** (given by the user) · **Proposed** (awaiting decision) · **Accepted** · **Rejected**.
Accepted architectural decisions get an ADR in [`docs/adr/`](adr/).

### Step 0–1 — bootstrap & tooling

| ID | Decision | Options | Recommendation | Status |
|----|----------|---------|----------------|--------|
| D0.1 | GitHub repository | private repo under `edem-yakubov`; name TBD | private, e.g. `expivi-twitter-api`, push `main` | **Accepted**: private [`edem-yakubov/test-expivi`](https://github.com/edem-yakubov/test-expivi), remote `origin` (prompt #2) |
| D1.1 | Database | **PostgreSQL** · MySQL 8 | PostgreSQL: `pg_trgm` gives real fuzzy search with index support; native `uuid` type; partial and GIN indexes. MySQL FULLTEXT has no typo tolerance and stores UUIDs as `char(36)`/`binary(16)` | **Accepted**: PostgreSQL |
| D1.2 | Sail services | pgsql, redis, mailpit, minio, + `queue` worker container | all: Redis for queue/cache, Mailpit to show the comment email, MinIO to prove the S3 switch is config-only | **Accepted**: all four. MinIO was replaced by **RustFS 1.0.0**: the `minio/minio` image is gone from Docker Hub and Sail 1.68 ships RustFS as its S3-compatible service |
| D1.3 | Frontend scaffolding | keep · remove Vite/Tailwind/npm | remove: API-only project, less noise | **Accepted**: remove |
| D1.4 | QA tooling | Pint + Larastan (level) + Deptrac + GitHub Actions | all of them, Larastan level 8 | **Accepted**: Pint, Larastan level 8, GitHub Actions. **Deptrac rejected**: layer rules are enforced by review |
| D1.5 | Git workflow | commits on `main` · branch per step + PR + merge commit | branch per step, PR, **merge commit (no squash)**, Conventional Commits | **Accepted (user's variant)**: commit and push straight to `main`, no PRs (prompt #3); Conventional Commits, never squash. Since prompt #18 nothing is committed or pushed until the user approves |

### Step 2 — architecture skeleton

| ID | Decision | Options | Recommendation | Status |
|----|----------|---------|----------------|--------|
| D2.1 | Module root & namespace | `src/` + product namespace (e.g. `Chirp\`) · `src/` + `Src\` · `modules/` + `Modules\` | `src/` with a short product namespace | **Accepted (user's choice)**: `modules/` + `Modules\` |
| D2.2 | Where HTTP adapters live | `Infrastructure/Http` · separate `Presentation` layer | `Infrastructure/Http` (driving adapters are infrastructure; matches the requested 4-part layout) | **Accepted** |
| D2.3 | Laravel Data placement | **A:** Data objects are the Application DTOs (commands, queries, views) · **B:** Data objects only in HTTP adapters, mapped to plain Application commands | A: less mapping code; Domain stays framework-free; `Application → laravel-data` becomes an allowed dependency | **Accepted**: A |
| D2.4 | Domain vs persistence model | pure domain entities + Eloquent models as persistence adapters with mappers · Eloquent models as entities | pure domain + mappers (that's what "full hexagonal" means), CQRS-lite reads | **Accepted** |
| D2.5 | Migrations location | per module `Infrastructure/Persistence/Migrations` · global `database/migrations` | per module (cohesion); Laravel still orders them globally by timestamp | **Accepted** |
| D2.6 | Tests location & DB | co-located `modules/*/Tests/{Unit,Integration,Feature}` on PostgreSQL `testing` DB · top-level `tests/` · SQLite in-memory | co-located, PostgreSQL | **Accepted**: co-located in each module, PostgreSQL `testing` DB (DB part asked early for Step 1) |
| D2.7 | Error format | RFC 9457 problem+json · Laravel default `{message, errors}` | problem+json, validation errors kept under `errors` | **Accepted** |

### Steps 3–5 — identity, posts, media

| ID | Decision | Options | Recommendation | Status |
|----|----------|---------|----------------|--------|
| D3.1 | Auth mechanism | Sanctum personal access tokens · Sanctum SPA cookies · Passport (OAuth2) · JWT | Sanctum tokens: first-party, works for web and mobile, revocable per device | **Accepted** (prompt #6) |
| D3.2 | User identity fields | email + unique `username` handle; login by email | as stated | **Accepted** (prompt #6) |
| D4.1 | Post type modelling | **class-table inheritance** (`posts` + `post_pictures` + `post_videos`, shared PK) · polymorphic content tables · table per type + UNION · JSON column | CTI: one table to paginate/search/count and to reference from likes/comments with real FKs; type tables hold only their own fields; no nullable columns for other types | **Accepted** (prompt #7) |
| D4.2 | Text rules | max 280 chars; required for text posts, optional for picture/video | as stated | **Accepted** (prompt #7) |
| D4.3 | Video URL rules | any `https` URL · configurable host allowlist | https only, ≤ 2048 chars, configurable allowlist (YouTube, Vimeo by default), provider detected | **Accepted** (prompt #7) |
| D4.4 | Deletion policy | hard delete, cascade likes/comments via FK, files deleted asynchronously after commit · soft delete + delayed purge | hard delete. The brief asks for no restore flow; FKs keep the DB consistent and file cleanup can't roll back a committed delete | **Accepted** (prompt #7) |
| D4.5 | Non-owner response | 403 · 404 | 403 problem+json: posts and comments are public, so hiding their existence buys nothing. Ownership is checked in the aggregate and mapped centrally | **Accepted** (prompt #7) |
| D5.1 | Picture upload flow | single multipart `POST /posts` · two-step upload then attach `media_id` | single multipart: atomic, no orphan uploads; two-step noted as future work | **Accepted** (prompt #8) |
| D5.2 | Image limits | JPEG/PNG/WebP, ≤ 5 MB, ≤ 8192×8192 px, content-sniffed MIME, no SVG/GIF | as stated; SVG is an XSS vector, the pixel cap guards against decompression bombs | **Accepted** (prompt #8) |
| D5.3 | Thumbnails & state | queued conversions (`thumb`, `medium`, WebP); status column on `media` | as stated; status is exposed on the post payload | **Accepted** (prompt #8) |
| D5.4 | Processing failure | 3 retries with backoff → `failed`; post stays visible with the original image; artisan command re-queues failed media | as stated | **Accepted** (prompt #8) |
| D5.5 | Storage & URLs | `MEDIA_DISK` env (`public` default, `s3` for S3/RustFS); public URLs · signed temporary URLs | env-driven disk, public URLs (content is visible to all users anyway) | **Accepted** (prompt #8) |

### Steps 6–11 — timeline, likes, comments, profile, bulk, docs

| ID | Decision | Options | Recommendation | Status |
|----|----------|---------|----------------|--------|
| D6.1 | Timeline pagination | cursor (keyset on UUIDv7 `id DESC`) · offset/page numbers | cursor: O(1) per page, no duplicates or skips when new posts arrive while scrolling | **Accepted** (prompt #9) |
| D6.2 | Fuzzy search | PostgreSQL `pg_trgm` (GIN, `ILIKE` + `word_similarity`) behind a `PostSearch` port · Scout + Meilisearch · MySQL FULLTEXT | `pg_trgm`: no extra infrastructure, index-backed, typo-tolerant; results in recency order to keep cursor paging; Meilisearch is one adapter away | **Accepted** (prompt #9) |
| D6.3 | Polling | stateless `?after=<newest id the client has>` + cached "latest post id" fast path · server-side "last seen" per user · ETag/304 | stateless cursor + cache fast path (no DB hit when nothing is new); document the commit-order race and its mitigation | **Accepted** (prompt #9) |
| D7.1 | Like semantics | `PUT`/`DELETE /posts/{id}/like` idempotent · `POST` toggle | idempotent PUT/DELETE; unique constraint + `ON CONFLICT DO NOTHING` | **Accepted** (prompt #9) |
| D7.2 | Like/comment counts | denormalised counters updated atomically in the same transaction · `COUNT` subqueries per page | counters, changed only when a row was actually inserted/deleted; reconcile command | **Accepted** (prompt #9); **superseded by D15.1** (prompt #17): the counts moved to the Redis cache |
| D8.1 | Comment notification | domain event → queued mail notification after commit; skip self-comments | as stated | **Accepted** (prompt #10) |
| D8.2 | Comment rules | 1–500 chars; list oldest → newest, cursor-paginated | as stated, plus author-only delete and a `comments_count` counter like likes | **Accepted** (prompt #10) |
| D9.1 | Profile shape | header + separate paginated lists · one aggregated response | separate lists: each is unbounded and needs its own pagination | **Accepted** (prompt #10) |
| D10.1 | Bulk delete semantics | best-effort with per-item result (`deleted` / `not_found` / `forbidden`) · all-or-nothing | best-effort, max 100 ids, owned posts deleted in one transaction, files cleaned after commit | **Accepted** (prompt #11): `POST /posts/bulk-delete`, plus an `images:prune-orphans` sweeper |
| D11.1 | API documentation | hand-written OpenAPI 3.1 + contract tests · Scramble (laravel-data support is paid) · Postman only | hand-written OpenAPI validated in feature tests (docs can't drift), served with a UI at `/docs` | **Accepted early** (prompt #7), so the spec grows with every step. OpenAPI **3.0.3**, since the PHP validators don't support 3.1 (ADR-0007) |

### Step 12 — module generator (after the plan)

| ID | Decision | Options | Recommendation | Status |
|----|----------|---------|----------------|--------|
| D12.1 | What `make:module` generates | working slice (create/show endpoint with DTOs, handlers, OpenAPI entries and tests) · empty skeletons (Laravel `make:*` style) | working slice | **Accepted: empty skeletons** (prompt #14): the layout, the provider and its wiring, and skeleton classes; no endpoints, fields, handlers, OpenAPI entries or tests |
| D12.2 | Running it on an existing module | add the missing files, never overwrite without `--force` · new modules only | add missing files; provider lines are printed to paste, since a hand-edited provider can't be patched safely | **Accepted** (prompt #14) |

### Step 14 — code layout rules (after the plan)

| ID | Decision | Options | Recommendation | Status |
|----|----------|---------|----------------|--------|
| D14.1 | Enforcing "each chained call on its own line" and a line limit (Pint's rules can't, PHPStan has no layout rules) | ECS with Symplify's fixers next to Pint (new dev package, auto-fixes) · custom PHPStan rules (check only, fixes by hand) | ECS, limited to these rules so it doesn't overlap Pint | **Accepted** (prompt #16): `symplify/easy-coding-standard` approved |
| D14.2 | Maximum line length | 120 · 100 · 80 | 120: PSR-12's soft limit, where the docblocks already wrap | **Accepted** (prompt #16) |

### Step 15 — counts in the Redis cache (after the plan)

| ID | Decision | Options | Recommendation | Status |
|----|----------|---------|----------------|--------|
| D15.1 | Where like and comment counts live (replaces D7.2's `posts.likes_count` / `comments_count` columns) | rows + Redis cache (INCR/DECR after commit, recount on a miss, TTL) · Redis only · invalidate on write and recount on read | rows + Redis cache: flushing Redis loses nothing, and a popular post isn't recounted after every like | **Accepted** (prompt #17) |

### Step 16 — architecture review and refactoring (after the plan)

| ID | Decision | Options | Recommendation | Status |
|----|----------|---------|----------------|--------|
| D16.1 | Uploaded files in the application layer | keep Laravel's `UploadedFile` in commands and in `ImageLibrary` · an own `ImageUpload` with a laravel-data cast | `ImageUpload`: the layer's dependency rule holds without an exception | **Accepted** (prompt #20) |
| D16.2 | Who moves the cached like and comment counts | the Like and Comment handlers call `PostCounters` after their transaction · they publish events and the Post module listens | events: the counts are the Post module's business, and its contract becomes read-only | **Accepted** (prompt #20) |
| D16.3 | A listener that fails after the commit | its exception fails the request · report it and dispatch the remaining events | report it: the data is committed, so the request succeeded | **Accepted** (prompt #20) |
| D16.4 | Duplicated not-found errors, a view used across modules, an event nobody listens to | keep them · one `PostNotFound` / `UserNotFound` in Shared, `AuthorView` in Identity's contracts, `UserRegistered` removed | as stated | **Accepted** (prompt #20) |
| D16.5 | Recounting cached counts | the Post module reads the `likes` and `comments` tables · Like and Comment implement Post's `LikeCounts` / `CommentCounts` | the contracts; the read models' other joins stay as a named compromise | **Accepted** (prompt #24) |
| D16.6 | Repositories of Like and Comment | query builder · Eloquent models, like the other modules | none: the user's own call, for readability | **Accepted** (prompt #25) |
| D16.7 | Folder names in `Application/` | `Data/` for views, read-model interfaces in `Query/` · `View/` for views, every interface with an adapter in `Port/` | `View/` and `Port/`: folders name the role | **Accepted** (prompts #27, #28) |
| D16.8 | Changing an accepted ADR | immutable, a new ADR supersedes it · amend it in place and record the change under Amendments | a new ADR-0015 for this step's decisions | **Accepted: amend in place** (prompt #32, the user's call) |
| D16.9 | Status for wrong credentials at login | 422 with the message under `errors.email` (ADR-0004 until now) · 401 | none: the user's own call | **Accepted: 401** (prompt #33) |

## 10. Out of scope (candidates for "with more time")

Follow graph and personalised home feed · email verification and password reset · editing posts · reposts,
quotes and threaded replies · hashtags and mentions · real-time push (Reverb/WebSockets) instead of polling ·
moderation and reporting · soft delete/restore · account deletion · video upload/transcoding · relevance-ranked
search · observability (Telescope/Pulse) · i18n.

## 11. Risks & mitigations

| Risk | Mitigation |
|------|------------|
| Spatie Media Library and Sanctum assume integer keys | custom `Media` / `PersonalAccessToken` models and migrations using `uuid` + `uuidMorphs` |
| Polling can miss a post whose transaction commits after a newer one (IDs are assigned before commit) | short transactions (file upload happens before the DB transaction), overlap window + client-side de-duplication, documented in the ADR |
| DB and storage drift apart (storage isn't transactional) | delete files only after commit, queued with retries, orphan sweeper command |
| Trigram search quality/performance at scale | threshold tuning, minimum query length, `PostSearch` port allows swapping to Meilisearch |
| Full hexagonal adds mapping boilerplate | module templates/conventions established in Step 2; CQRS-lite reads avoid hydrating aggregates for lists |
| No tool enforces layer boundaries (Deptrac rejected in D1.4) | rules written in `AGENTS.md`; every change is reviewed against them; Domain classes stay framework-free by convention |
