# 0001 — Modular monolith with DDD and hexagonal modules

- **Status:** Accepted; amended 2026-10-03 (see [Amendments](#amendments))
- **Date:** 2026-09-30
- **Decision IDs:** D2.1, D2.2, D2.3, D2.4, D2.5, D2.6; amended by D16.1 and D16.3–D16.7
  (see [plan](../PLAN.md#9-decision-log))

## Context

The brief asks for code structured "as you would in a large codebase that several developers maintain for years"
and leaves the architecture to us. The domain has a few clearly separable areas: identity, posts, media, likes and
comments. Each has its own rules (only the author deletes, one like per user, thumbnails processed
asynchronously). Several developers should be able to work on them without stepping on each other.

## Options considered

1. **Default Laravel structure** (`app/Models`, `app/Http/Controllers`, …). Everyone knows it, but it groups
   code by technical type. Business rules end up spread across models, controllers and form requests, and nothing
   separates the areas from each other.
2. **Modules with Eloquent models as domain entities (DDD-lite).** Less code, but the domain depends on the
   framework and the database schema, and rules can't be tested without booting Laravel.
3. **Modular monolith where every module is hexagonal:** a pure domain, an application layer of use cases and
   ports, and infrastructure adapters.

## Decision

Option 3. Business code lives in `modules/<Module>/` under the `Modules\<Module>\` namespace (D2.1), each with the
same four parts:

| Part | Contains | May depend on |
|------|----------|---------------|
| `Domain/` | aggregates, value objects, domain events, repository interfaces, domain exceptions | Shared domain, `ramsey/uuid` |
| `Application/` | command/query handlers, Laravel Data DTOs (D2.3), ports, contracts for other modules | its Domain, Shared, `spatie/laravel-data` |
| `Infrastructure/` | HTTP controllers and `routes.php` (D2.2), Eloquent persistence models and repositories, migrations (D2.5), queue jobs, mail, storage, the module's service provider | anything |
| `Tests/` | `Unit/`, `Integration/`, `Feature/` (D2.6) | anything |

- **Pure domain + mappers (D2.4).** Domain classes are plain PHP. Eloquent models are persistence models inside
  Infrastructure, and repositories map between the two. Business rules are unit-tested in milliseconds without
  the framework. Every module's repository is built on its Eloquent model (D16.6), so they all read the same way.
- **CQRS-lite.** Writes go through aggregates. List endpoints (timeline, profile) use query services that read
  optimised SQL straight into DTOs, because hydrating aggregates to render a feed would waste work. These read
  models may join other modules' tables read-only. That keeps a page at a fixed number of queries and is the
  price of one shared database (README, "Known compromises").
- **Laravel Data as application DTOs (D2.3).** Commands and views are Data objects. Controllers type-hint them and
  get validation for free (no `FormRequest` classes), and there is no second DTO layer to map. An uploaded file
  reaches a command as the Media module's `ImageUpload`, cast from the request's file after validation, so the
  application layer imports nothing from Laravel's HTTP layer (D16.1).
- **Folders name the role (D16.7).** In `Application/`, `Command/` and `Query/` hold each input next to its
  handler, `View/` the output views, `Port/` every interface whose adapter lives in Infrastructure (read models
  included) and `Contract/` what the module offers other modules.
- **Module boundaries.** A module uses another module's application contracts or reacts to its domain events. It
  never reaches into another module's domain internals or infrastructure. When a module needs data that another
  module owns, it declares the contract and the owner implements it (`LikeCounts`, `CommentCounts`, D16.5).
  Identities used everywhere (`UserId`, `PostId`) live in the Shared kernel, and so do the errors raised for them
  (`PostNotFound`, `UserNotFound`, D16.4).
- **Co-location (D2.5, D2.6).** Migrations and tests sit inside the module they belong to, so a module can be
  read, changed or removed as one unit. Laravel still runs migrations in global timestamp order.
- **Shared kernel.** `modules/Shared` provides the building blocks (`AggregateRoot`, `Identifier`, domain
  exception categories), the ports every module needs (`TransactionManager`, `EventBus`, `Clock`), their Laravel
  adapters, the `ModuleServiceProvider` base and API error rendering (ADR-0003). The event bus dispatches after
  the commit; a listener that fails then is reported instead of failing a request whose data is already
  committed (D16.3).

## Consequences

- Positive: business rules are explicit, framework-independent and cheap to test. Modules have clear owners and
  seams, and Laravel-specific choices (queues, storage, search) are swappable adapters behind ports.
- Negative: more code than a standard Laravel app, namely persistence models plus mappers and a port per external
  concern. New developers need a short orientation (`AGENTS.md`, this ADR).
- No tool enforces the dependency rules (Deptrac was rejected in D1.4). They are checked in code review.
- At larger scale, a module could be extracted into a service along its existing seams: its ports become network
  clients and its domain events go on a message broker.

## Amendments

- **2026-10-03** (prompts #20, #24, #25, #27 and #28; D16.1, D16.3–D16.7), after an architecture review of the
  finished project (prompt #19). The decision stands; these parts of how it is carried out changed:
  - the application layer no longer imports Laravel's `UploadedFile`: commands carry an `ImageUpload`;
  - `PostNotFound` and `UserNotFound` exist once, in the Shared kernel, instead of once per module;
  - a listener that fails after the commit is reported, not thrown into the request;
  - data owned by another module is asked for through a contract the owner implements (`LikeCounts`,
    `CommentCounts`), and the read models' read-only joins are named as a compromise;
  - Like and Comment got Eloquent persistence models, so every repository is Eloquent-based;
  - `Application/Data` became `Application/View`, and the read-model interfaces moved to `Application/Port`.
