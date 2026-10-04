# Architecture Decision Records

Short records of significant decisions: the context, the options we weighed, what we chose and what it costs us.
Decisions start as rows in the [plan's decision log](../PLAN.md#9-decision-log); once accepted, the architecturally
significant ones get an ADR here.

- Copy [`0000-template.md`](0000-template.md) to `NNNN-short-title.md` (next free number).
- Accepted ADRs can be amended (D16.8). When a decision stands but how it is carried out changes, edit the ADR so
  that it describes the code as it is, add an entry under **Amendments** at its end (date, what changed and why,
  the prompt and decision behind it) and note the amendment in its Status line and in the table below.
- When a decision itself is replaced, write a new ADR that supersedes the old one and update the old one's status.

| ADR | Title | Status | Decision IDs |
|-----|-------|--------|--------------|
| [0001](0001-modular-monolith-with-hexagonal-modules.md) | Modular monolith with DDD and hexagonal modules | Accepted, amended 2026-10-03 | D2.1–D2.6, D16.1, D16.3–D16.7 |
| [0002](0002-uuid-v7-identifiers-generated-in-the-domain.md) | UUID v7 identifiers generated in the domain | Accepted | prompt #1, D1.1 |
| [0003](0003-api-errors-as-problem-details.md) | API errors as RFC 9457 problem details | Accepted, amended 2026-10-04 | D2.7, D16.4, D16.9 |
| [0004](0004-authentication-with-sanctum-tokens.md) | Authentication with Sanctum personal access tokens | Accepted, amended 2026-10-04 | D3.1, D3.2, D16.9 |
| [0005](0005-post-types-as-class-table-inheritance.md) | Post types as class table inheritance | Accepted | D4.1–D4.3 |
| [0006](0006-post-deletion-and-authorization.md) | Post deletion and authorization | Accepted, amended 2026-10-04 | D4.4, D4.5, D16.2 |
| [0007](0007-contract-tested-openapi-documentation.md) | Contract-tested OpenAPI documentation | Accepted | D11.1 |
| [0008](0008-media-uploads-thumbnails-and-storage.md) | Media: uploads, thumbnails, failures and storage | Accepted, amended by 0010 and on 2026-10-03 | D5.1–D5.5, D16.1 |
| [0009](0009-likes-and-denormalised-counters.md) | Likes and denormalised counters | Accepted, counters superseded by 0014, amended 2026-10-03 | D7.1, D7.2, D16.2, D16.6 |
| [0010](0010-timeline-search-and-polling.md) | Timeline pagination, fuzzy search and polling | Accepted | D6.1–D6.3 |
| [0011](0011-comments-and-queued-notifications.md) | Comments and queued email notifications | Accepted, amended by 0014 and on 2026-10-03 | D8.1, D8.2, D16.2, D16.3, D16.6 |
| [0012](0012-public-profile.md) | Public profile: header plus paginated lists | Accepted | D9.1 |
| [0013](0013-bulk-delete-and-storage-consistency.md) | Bulk delete and database/storage consistency | Accepted | D10.1 |
| [0014](0014-like-and-comment-counts-in-the-redis-cache.md) | Like and comment counts in the Redis cache | Accepted, amended 2026-10-03 | D15.1, D16.2, D16.3, D16.5 |
