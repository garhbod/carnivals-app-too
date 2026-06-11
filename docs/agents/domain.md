# Domain Docs

How the engineering skills should consume this repo's domain documentation when exploring the codebase.

## Before exploring, read these

- **`CONTEXT.md`** at the repo root — project glossary and domain language
- **ADRs** — stored as Backlog.md documents with title prefix `ADR-NNNN:` (e.g. `ADR-0001: Event-sourced orders`). Use `backlog_document_search` with query `ADR` to find all ADRs. Read those that touch the area you're about to work in.

If any of these files don't exist, **proceed silently**. Don't flag their absence; don't suggest creating them upfront. The producer skill (`/grill-with-docs`) creates them lazily when terms or decisions actually get resolved.

## ADR conventions

- ADRs are stored as Backlog.md documents (not filesystem files)
- Title format: `ADR-NNNN: Short description` (e.g. `ADR-0001: Use event sourcing for orders`)
- Use `backlog_document_search` with query `ADR` to list all ADRs
- Use `backlog_document_create` to create new ADRs
- Use `backlog_document_update` to amend existing ADRs

## Use the glossary's vocabulary

When your output names a domain concept (in an issue title, a refactor proposal, a hypothesis, a test name), use the term as defined in `CONTEXT.md`. Don't drift to synonyms the glossary explicitly avoids.

If the concept you need isn't in the glossary yet, that's a signal — either you're inventing language the project doesn't use (reconsider) or there's a real gap (note it for `/grill-with-docs`).

## Flag ADR conflicts

If your output contradicts an existing ADR, surface it explicitly rather than silently overriding:

> _Contradicts ADR-0007 (event-sourced orders) — but worth reopening because…_
