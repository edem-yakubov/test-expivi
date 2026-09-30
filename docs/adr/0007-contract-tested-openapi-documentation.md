# 0007 — Contract-tested OpenAPI documentation

- **Status:** Accepted
- **Date:** 2026-09-30
- **Decision IDs:** D11.1 (see [plan](../PLAN.md#9-decision-log)), settled early in Step 4

## Context

The brief requires API documentation (OpenAPI, a Postman or Insomnia collection, or similar). Documentation that
is written once and then drifts from the code is worse than none, because clients trust it.

## Options considered

1. **Generated from code** (e.g. Scramble). Always in sync with routes, but response schemas are inferred, and
   laravel-data support is part of a paid tier. Error responses and conditional rules are hard to describe
   precisely.
2. **A Postman collection only.** Handy for trying the API, but not a specification that tests can check against.
3. **A hand-written OpenAPI document, checked by the test suite.** Precise, reviewable, and it cannot drift
   silently.

## Decision

Option 3:

- `docs/openapi.yaml` describes every endpoint, request body, response and error, in **OpenAPI 3.0.3**. The plan
  said 3.1, but the PHP validators (`league/openapi-psr7-validator`) only support 3.0.x. Response schemas use
  `additionalProperties: false`, so an undocumented field is a contract violation too.
- **Every API response in every feature test is validated against it automatically:** `Tests\TestCase` hooks into
  test-response creation and checks status, content type, headers and body with
  `osteel/openapi-httpfoundation-testing`, using the matched route (`/api/v1/posts/{post}`) as the operation. Only
  tests of test-only routes opt out. Adding an endpoint, a field or an error without documenting it fails the
  suite.
- `GET /docs` serves Swagger UI (from a CDN, no build step) over `GET /docs/openapi.yaml`, and the root endpoint
  links to it. A test checks that the document itself is valid OpenAPI.

## Consequences

- Positive: the documentation is as trustworthy as the tests. Reviewers read one precise document, and
  error responses (the problem types) are documented per operation.
- Negative: the document is maintained by hand, and feature tests run a little slower (the parsed document is
  cached for the whole run).
- Limits: requests aren't validated against the document, because tests deliberately send invalid input. A
  Postman collection can be generated from the document if a reviewer prefers one.
