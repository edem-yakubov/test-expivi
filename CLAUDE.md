# CLAUDE.md

Project rules, architecture and the Laravel Boost guidelines live in `AGENTS.md`, the single source shared by all
agents. They are imported here:

@AGENTS.md

## Claude Code specifics

- **Start every turn by logging the prompt.** Append the user's new prompt verbatim to `PROMPTS.md` (next number,
  date, the table row at the top as well) before any other work. At the end of the turn, write the *Outcome*:
  what changed, commits made, and decisions still open. System reminders, tool output and hook messages are not
  prompts and are not logged.
- **Decision points:** present each step's open decisions from `docs/PLAN.md` with a recommendation (use the
  question tool when the options are clear-cut), then record the answer in the decision log before implementing.
- **Laravel Boost MCP** is configured in `.mcp.json`. Use `search-docs` before relying on version-specific
  Laravel/package APIs, and `database-schema` / `database-query` instead of ad-hoc tinker.
- **Skills** in `.claude/skills/` (Boost-generated): activate `laravel-best-practices` for backend code and
  `testing-best-practices` for tests. Where they suggest `FormRequest`, Eloquent API Resources or Pest, the
  project rules in `AGENTS.md` win.
- **Commits** end with the `Co-Authored-By` trailer from the session's attribution settings. Commit only when the
  user asked for it or the step's workflow calls for it, and never push without the remote being agreed (D0.1).
