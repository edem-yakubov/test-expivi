# 0003 — API errors as RFC 9457 problem details

- **Status:** Accepted; amended 2026-10-04 (see [Amendments](#amendments))
- **Date:** 2026-09-30
- **Decision IDs:** D2.7; amended by D16.4 and D16.9 (see [plan](../PLAN.md#9-decision-log))

## Context

The API serves any client (web, mobile). The brief asks us to decide how the API responds when a user acts on a
resource they don't own, and to apply that consistently. Consistency needs one error format and one place that
decides status codes.

## Options considered

1. **Laravel's default JSON** (`{"message": …, "errors": …}`). No code, but there is no machine-readable error
   type, and every controller is tempted to shape its own errors.
2. **A custom envelope** (`{"error": {"code": …}}`). Flexible, but every client has to learn our invented format.
3. **RFC 9457 problem details** (`application/problem+json`). A standard, self-describing error body with
   `type`, `title`, `status` and `detail`, extensible with extra members.

## Decision

RFC 9457, rendered centrally by `Modules\Shared\Infrastructure\Http\ProblemDetailsRenderer` for `api/*` and JSON
requests:

| Source | Status | `type` |
|--------|--------|--------|
| `NotFound` domain exception | 404 | `/problems/<error-code>`, e.g. `/problems/post-not-found` |
| `AuthenticationFailed` domain exception | 401 | `/problems/<error-code>`, e.g. `/problems/invalid-credentials` |
| `AccessDenied` domain exception | 403 | `/problems/<error-code>` |
| `Conflict` domain exception | 409 | `/problems/<error-code>` |
| `InvariantViolation` (or any other) domain exception | 422 | `/problems/<error-code>` |
| Validation failure (Laravel Data) | 422 | `/problems/validation-failed`, field messages under `errors` |
| Missing authentication | 401 | `about:blank` |
| Other HTTP errors (unknown route, 405, 429, …) | their status | `about:blank`, response headers kept (e.g. `Retry-After`) |
| Anything unexpected | 500 | `about:blank`, generic detail. Outside debug mode nothing internal leaks |

- The domain decides **what** went wrong: it throws an exception of the right category with a stable error code
  (derived from the class name, e.g. `NotPostAuthor` → `not-post-author`) and a client-safe message. The HTTP
  layer decides **how** to present it. Controllers never build error JSON.
- `type` is a relative URI reference (`/problems/…`), as API Platform does. It is identical in every environment,
  so clients can compare it as a string. The OpenAPI document (Step 11) lists every problem type.
- Domain exceptions are expected outcomes, so they are not written to the error log.

## Consequences

- Positive: one predictable error shape for all clients. Machine-readable types let clients branch without
  parsing messages. Ownership errors are handled the same way everywhere, which answers the brief's consistency
  requirement.
- Negative: slightly more verbose than Laravel's default. Clients must accept `application/problem+json`.
- Whether non-owners get 403 or 404 is decided per case in Step 4 (D4.5). This ADR only fixes how either status
  is rendered.

## Amendments

- **2026-10-04** (prompt #33, D16.9): a fifth category, `AuthenticationFailed`, rendered as 401. It was added for
  wrong credentials at login (ADR-0004), which were a 422 invariant violation before. A missing or invalid token
  is still Laravel's own 401 with `about:blank`.
- **2026-10-03** (prompt #20, D16.4): `PostNotFound` and `UserNotFound` moved to the Shared kernel. Three modules
  each had a copy with the same name so that clients saw one problem type; the error codes didn't change.
