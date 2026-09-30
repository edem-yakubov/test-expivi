# 0002 — UUID v7 identifiers generated in the domain

- **Status:** Accepted
- **Date:** 2026-09-30
- **Decision IDs:** fixed in prompt #1 ("All ids in models should be UUID (mb v7)"); PostgreSQL from D1.1

## Context

Every model needs a primary key. The API exposes identifiers in URLs, for example `/api/v1/posts/{id}`, and the
timeline will be paginated and polled by "newest first" (Steps 6 and 7).

## Options considered

1. **Auto-increment integers.** Compact and ordered, but they leak volume ("post 1042"), are enumerable, and are
   only known after the insert, so an aggregate has no identity until the database gives it one.
2. **Random UUID v4.** Opaque and generated anywhere, but random: B-tree inserts land all over the index (page
   splits, cache misses), and they have no order.
3. **UUID v7** (RFC 9562). Opaque and generated anywhere, and the first 48 bits are a Unix timestamp in
   milliseconds, so values sort by creation time.

## Decision

UUID v7, generated in the domain by `Modules\Shared\Domain\Model\Identifier::generate()` (`ramsey/uuid`). Each
aggregate has a typed identity (`UserId`, `PostId`, …) that extends `Identifier`. Rules:

- Aggregates receive their identity when they are created, before persistence, so handlers can return it and
  domain events can reference it without a database round trip.
- `Identifier::fromString()` accepts any canonical UUID (8-4-4-4-12 hex, case-insensitive) and stores it in lower
  case. Anything else (URN prefix, braces, whitespace) raises `InvalidIdentifier`, an invariant violation.
- Identities compare by type and value: a `PostId` never equals a `UserId`, even with the same value.
- PostgreSQL stores them in native `uuid` columns (16 bytes).

## Consequences

- Positive: IDs are opaque and not enumerable, and inserts stay close to append-only in B-tree indexes. `ORDER BY
  id DESC` means "newest first" at millisecond granularity, which keyset pagination and polling can rely on.
- Negative: 16 bytes instead of 4 or 8, and IDs are awkward to type during debugging.
- Limits: ordering between IDs created in the same millisecond on different processes isn't guaranteed, and an ID
  exists before its transaction commits. The polling design (Step 6) has to account for both.
- Framework tables keep the keys Laravel gives them unless they back one of our models. Package models we use
  (Sanctum tokens, media) get UUID keys in the steps that introduce them.
