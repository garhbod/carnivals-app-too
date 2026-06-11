# Issue tracker: Backlog.md MCP

Issues, tasks, and PRDs for this repo are managed via **Backlog.md MCP** tools.

## Conventions

- **Tasks/issues** — use `backlog_task_create` to create, `backlog_task_edit` to update, `backlog_task_list` / `backlog_task_search` to query
- **Documents (PRDs, ADRs, specs)** — use `backlog_document_create` to create, `backlog_document_update` to edit, `backlog_document_list` / `backlog_document_search` to query
- **Milestones** — use `backlog_milestone_add` / `backlog_milestone_list` to group work into releases or phases
- Triage state is recorded via task `status` field and triage labels (see `triage-labels.md`)

## When a skill says "publish to the issue tracker"

Create a new task via `backlog_task_create` with appropriate title, description, labels, and status.

## When a skill says "fetch the relevant ticket"

Use `backlog_task_view` with the task ID, or `backlog_task_search` / `backlog_task_list` to find it.

## When a skill says "create a PRD"

Create a document via `backlog_document_create` with the PRD content.
