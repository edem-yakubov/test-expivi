# Architecture Decision Records

Short records of significant decisions: the context, the options we weighed, what we chose and what it costs us.
Decisions start as rows in the [plan's decision log](../PLAN.md#9-decision-log); once accepted, the architecturally
significant ones get an ADR here.

- Copy [`0000-template.md`](0000-template.md) to `NNNN-short-title.md` (next free number).
- ADRs are immutable once accepted. To change a decision, write a new ADR that supersedes the old one and update
  the old one's status.

| ADR | Title | Status | Decision IDs |
|-----|-------|--------|--------------|
| [0001](0001-modular-monolith-with-hexagonal-modules.md) | Modular monolith with DDD and hexagonal modules | Accepted | D2.1–D2.6 |
| [0002](0002-uuid-v7-identifiers-generated-in-the-domain.md) | UUID v7 identifiers generated in the domain | Accepted | prompt #1, D1.1 |
| [0003](0003-api-errors-as-problem-details.md) | API errors as RFC 9457 problem details | Accepted | D2.7 |
| [0004](0004-authentication-with-sanctum-tokens.md) | Authentication with Sanctum personal access tokens | Accepted | D3.1, D3.2 |
| [0005](0005-post-types-as-class-table-inheritance.md) | Post types as class table inheritance | Accepted | D4.1–D4.3 |
| [0006](0006-post-deletion-and-authorization.md) | Post deletion and authorization | Accepted | D4.4, D4.5 |
| [0007](0007-contract-tested-openapi-documentation.md) | Contract-tested OpenAPI documentation | Accepted | D11.1 |
| [0008](0008-media-uploads-thumbnails-and-storage.md) | Media: uploads, thumbnails, failures and storage | Accepted, amended by 0010 | D5.1–D5.5 |
| [0009](0009-likes-and-denormalised-counters.md) | Likes and denormalised counters | Accepted, counters superseded by 0014 | D7.1, D7.2 |
| [0010](0010-timeline-search-and-polling.md) | Timeline pagination, fuzzy search and polling | Accepted | D6.1–D6.3 |
| [0011](0011-comments-and-queued-notifications.md) | Comments and queued email notifications | Accepted, amended by 0014 | D8.1, D8.2 |
| [0012](0012-public-profile.md) | Public profile: header plus paginated lists | Accepted | D9.1 |
| [0013](0013-bulk-delete-and-storage-consistency.md) | Bulk delete and database/storage consistency | Accepted | D10.1 |
| [0014](0014-like-and-comment-counts-in-the-redis-cache.md) | Like and comment counts in the Redis cache | Accepted | D15.1 |
