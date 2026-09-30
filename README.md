# Twitter-like API (Expivi backend assignment)

A Twitter-like REST API built with Laravel 13 and PHP 8.4: users, posts (text, picture, video), comments, likes
and media uploads. **Work in progress:** the [implementation plan](docs/PLAN.md) shows the current step and every
decision made so far.

## Run it locally

You only need Docker. Laravel Sail runs PHP, PostgreSQL, Redis, Mailpit, RustFS and a queue worker in containers.

```bash
git clone https://github.com/edem-yakubov/test-expivi.git
cd test-expivi

# Install PHP dependencies without a local PHP (only needed once: vendor/bin/sail doesn't exist yet)
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
    laravelsail/php84-composer:latest composer install --ignore-platform-reqs

cp .env.example .env
vendor/bin/sail up -d
vendor/bin/sail artisan key:generate
vendor/bin/sail artisan migrate
```

| Service | Address |
|---------|---------|
| API | <http://localhost:8000> |
| Mailpit (catches outgoing mail) | <http://localhost:8025> |
| RustFS console (S3-compatible storage) | <http://localhost:9001> (`sail` / `password`) |
| PostgreSQL | `localhost:5432` (`sail` / `password`, databases `laravel` and `testing`) |

The `queue` container runs `queue:work` automatically. A worker keeps the code it started with in memory, so
after changing code used by queued jobs, run `vendor/bin/sail artisan queue:restart` (the container starts a
fresh worker).

## Try the API

```bash
# Register (returns a Bearer token)
curl -s -X POST http://localhost:8000/api/v1/auth/register \
    -H 'Accept: application/json' -H 'Content-Type: application/json' \
    -d '{"name":"Jane Doe","username":"jane_doe","email":"jane@example.com","password":"secret-pass-1"}'

# Use the token
curl -s http://localhost:8000/api/v1/me -H 'Accept: application/json' -H "Authorization: Bearer <token>"
```

Interactive documentation (Swagger UI) is at <http://localhost:8000/docs>, generated from
[`docs/openapi.yaml`](docs/openapi.yaml). The test suite checks every API response against that document.

Every error is an RFC 9457 problem (`application/problem+json`) with a `type`, `title`, `status` and `detail`, plus
`errors` for field-level problems.

## Quality checks

```bash
vendor/bin/sail composer ci       # Pint (style) + Larastan level 8 + PHPUnit
vendor/bin/sail composer format   # fix code style
vendor/bin/sail artisan test      # tests only
```

Run the tests through Sail: they use the separate PostgreSQL `testing` database, which is only reachable inside
the Docker network. GitHub Actions runs the same checks on every push to `main`.

## Architecture at a glance

A modular monolith. Business code lives in `modules/<Module>/` (namespace `Modules\<Module>\`). Every module
has the same parts: `Domain` (pure PHP rules), `Application` (use cases, Laravel Data DTOs, ports),
`Infrastructure` (HTTP, Eloquent, queues, storage adapters) and its own `Tests` (unit, integration, feature).
`modules/Shared` is the shared kernel. Why this shape: [ADR-0001](docs/adr/0001-modular-monolith-with-hexagonal-modules.md).
IDs are UUID v7 ([ADR-0002](docs/adr/0002-uuid-v7-identifiers-generated-in-the-domain.md)), and errors are
RFC 9457 problem details ([ADR-0003](docs/adr/0003-api-errors-as-problem-details.md)).

## Documentation

| What | Where |
|------|-------|
| The brief | [`docs/ASSIGNMENT.md`](docs/ASSIGNMENT.md) |
| Plan, step status and decision log | [`docs/PLAN.md`](docs/PLAN.md) |
| Architecture Decision Records | [`docs/adr/`](docs/adr/) |
| API specification (OpenAPI 3.0.3) | [`docs/openapi.yaml`](docs/openapi.yaml), rendered at `/docs` |
| AI usage: every prompt, verbatim | [`PROMPTS.md`](PROMPTS.md) |
| Agent instructions | [`AGENTS.md`](AGENTS.md), [`CLAUDE.md`](CLAUDE.md) |

Design decisions, trade-offs and "what I'd do with more time" are written up as the implementation progresses;
the final version of this README lands in Step 11 of the plan.
