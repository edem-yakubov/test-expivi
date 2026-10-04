# 0004 — Authentication with Sanctum personal access tokens

- **Status:** Accepted; amended 2026-10-04 (see [Amendments](#amendments))
- **Date:** 2026-09-30
- **Decision IDs:** D3.1, D3.2; amended by D16.9 (see [plan](../PLAN.md#9-decision-log))

## Context

Users must register and log in before they can access any content. The API has to work for any client, web or
mobile, and the brief lets us choose the authentication mechanism.

## Options considered

1. **Sanctum personal access tokens.** First-party. The client sends an opaque Bearer token; the database stores
   only its SHA-256 hash. One token per device, revocable one at a time.
2. **Sanctum SPA cookie auth.** Session cookies with CSRF protection. Convenient for a first-party website on the
   same domain, awkward for mobile apps and third-party clients.
3. **Laravel Passport (OAuth2).** Full authorization server, refresh tokens and scopes. Overkill without third-party
   API consumers.
4. **JWT** (third-party package). Stateless, but revoking a token before it expires needs a denylist, which
   brings back the database lookup JWT was meant to avoid.

## Decision

Sanctum personal access tokens (D3.1), with these choices:

- `POST /api/v1/auth/register` creates the account and returns a token straight away (201).
  `POST /api/v1/auth/login` issues a new token (200). Both accept an optional `device_name`, which becomes the
  token name. `POST /api/v1/auth/logout` revokes only the token used for that request, so other devices stay
  signed in.
- **Lifetime:** tokens expire after 30 days (`SANCTUM_EXPIRATION`, in minutes), and every token response includes
  `expires_at`. Sanctum only accepts tokens (`guard => []`), never session cookies.
- **UUIDs:** the token model uses UUID v7 keys, and the owner reference is `uuidMorphs('tokenable')` with the morph
  alias `user` instead of a class name.
- **Identity fields (D3.2):** email (normalised to lower case, unique), username (3–30 letters, digits or
  underscores; shown as typed but unique regardless of case via a `lower(username)` index), display name, optional
  bio. Login uses the email address.
- **Credential errors** are one 401 problem (`/problems/invalid-credentials`), whether the email is unknown or
  the password is wrong (D16.9). A 422 is left for input that is malformed, such as a missing password. For an
  unknown email the handler still spends one bcrypt hash, so response time doesn't reveal which accounts exist
  either.
- **Brute force:** at most 5 login attempts per minute per email and IP, and 10 registrations per minute per IP.
  Excess requests get a 429 problem with `Retry-After`.
- **Guests** always get a 401 problem on API routes, even without an `Accept: application/json` header. Laravel
  would otherwise try to redirect to a login page that doesn't exist.
- **Layering:** the application layer only knows the `AccessTokens` and `PasswordHasher` ports. Sanctum and bcrypt
  are infrastructure adapters, and controllers turn the authenticated user into a domain `UserId` through
  `CurrentActor`.

## Consequences

- Positive: one mechanism for every client type, revocation per device, and no token secrets at rest. Swapping to
  Passport later only touches the `AccessTokens` adapter.
- Negative: every authenticated request does one indexed lookup in `personal_access_tokens`. Expired tokens stay in
  the table until pruned; `php artisan sanctum:prune-expired` would be scheduled in production.
- Left out: email verification, password reset, refresh tokens, and listing or revoking your other devices' tokens.

## Amendments

- **2026-10-04** (prompt #33, D16.9): wrong credentials answer 401 instead of 422. The first version treated them
  like a validation error (422, with the message under `errors.email`, as Laravel's own login does). 401 is the
  status HTTP defines for failed authentication, so a client can tell a rejected login from a malformed request
  by the status alone. The problem type, the identical answer for an unknown email and a wrong password, and the
  throttling are unchanged.
