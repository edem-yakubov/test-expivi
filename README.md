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

## Quality checks

```bash
vendor/bin/sail composer ci       # Pint (style) + Larastan level 8 + PHPUnit
vendor/bin/sail composer format   # fix code style
vendor/bin/sail artisan test      # tests only
```

Run the tests through Sail: they use the separate PostgreSQL `testing` database, which is only reachable inside
the Docker network. GitHub Actions runs the same checks on every push to `main`.

## Documentation

| What | Where |
|------|-------|
| The brief | [`docs/ASSIGNMENT.md`](docs/ASSIGNMENT.md) |
| Plan, step status and decision log | [`docs/PLAN.md`](docs/PLAN.md) |
| Architecture Decision Records | [`docs/adr/`](docs/adr/) |
| AI usage: every prompt, verbatim | [`PROMPTS.md`](PROMPTS.md) |
| Agent instructions | [`AGENTS.md`](AGENTS.md), [`CLAUDE.md`](CLAUDE.md) |

Design decisions, trade-offs and "what I'd do with more time" are written up as the implementation progresses;
the final version of this README lands in Step 11 of the plan.
