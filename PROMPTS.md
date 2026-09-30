# Prompt Log

Every prompt given to AI agents during this project, in chronological order.
Prompts are stored **verbatim** (typos included) so the trail is honest; the
*Outcome* line summarises what the agent did in response.

Maintained according to the rule in [`CLAUDE.md`](CLAUDE.md) / [`AGENTS.md`](AGENTS.md).

| # | Date | Topic |
|---|------|-------|
| 1 | 2026-09-30 | Project bootstrap, agent/prompt docs, full implementation plan |

---

## #1 — 2026-09-30 — Project bootstrap, agent/prompt docs, full implementation plan

**Agent:** Claude Code (Claude Opus 5.5)

**Prompt:**

```text
/Users/edemyakubov/Library/Containers/com.apple.mail/Data/Library/Mail\ Downloads/EBFC7586-2F1E-4566-B3FA-41B044819500/Expivi-Backend-Assignment.md its codding assesment for company expivi. we need to create a twitter-clone with provided inforamtion in file. You need to init project (its laravel 13 with php8.4), init git repo, create md files for Agents, Cluade, Promts. store all promts that iam providing to you. We will use sail for docker-compose; DDD as architecture; PHP Unit as testing. All domain should consist full hexcagonal ddd arch. (domain, model, apllication, infra, tests). Also i want to use Laravel media library for files, Laravel Data for DTO (instead of laravel formrequests); All ids's in models should be UUID (mb v7); lets create a full plan implementation and than decide each step. got git we will use github. dontforget to store this promt.
```

**Outcome:**

- Found an existing Laravel 13.34 / PHP 8.4 skeleton with Laravel Boost already installed; initialised the git
  repository (`main`) and committed the untouched skeleton as the baseline.
- Copied the brief to [`docs/ASSIGNMENT.md`](docs/ASSIGNMENT.md).
- Added agent instruction files: project rules in [`AGENTS.md`](AGENTS.md) (outside the Boost-generated block),
  Claude Code workflow in [`CLAUDE.md`](CLAUDE.md), and this prompt log.
- Wrote the full implementation plan with per-step decision points in [`docs/PLAN.md`](docs/PLAN.md) and an ADR
  scaffold in [`docs/adr/`](docs/adr/).
- Checked that the planned packages support Laravel 13 (laravel-data 4.23, medialibrary 11.23, Sanctum 4.3,
  Sail 1.68, Larastan 3.12, Deptrac 4.7).
- Nothing installed yet: installing Sail and the other packages is Step 1 and waits on the decisions for that step.
