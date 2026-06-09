---
id: TASK-00002
title: Fix BelongsToTeam global-scope escape hatch
status: To Do
assignee: []
created_date: '2026-06-09 14:20'
labels:
  - multitenancy
  - prd-follow-up
dependencies: []
documentation:
  - doc-00001
priority: high
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Redesign the `BelongsToTeam` escape hatch described in doc-00001 so cross-tenant access is explicit and reliable. The current callback-style helper does not disable the global scope for arbitrary queries created inside the callback because `withoutGlobalScope()` returns a builder.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [ ] #1 `BelongsToTeam::withoutTeam()` or its replacement reliably disables team scoping only for the intended explicit code path.
- [ ] #2 A tenant-scoped test model/table fixture or equivalent test harness exists for proving scope behavior.
- [ ] #3 Automated tests prove normal queries are scoped to the current team and explicit escape-hatch queries can cross tenants only when requested.
<!-- AC:END -->
