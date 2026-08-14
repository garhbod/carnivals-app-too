---
id: TASK-00007
title: Specify RLS bypass and no-tenant behavior
status: To Do
assignee: []
created_date: '2026-06-09 14:24'
updated_date: '2026-06-09 14:24'
labels:
    - multitenancy
    - prd-follow-up
dependencies: []
documentation:
    - doc-00001
priority: medium
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->

Decide on RLS bypass and no-tenant behavior for the multitenancy system. The PostgreSQL `super_admin` role has been removed — `withoutTeam()` on the `BelongsToTeam` trait is the sole cross-tenant escape hatch. The RLS policy defaults to fail-closed: unset `app.current_team_id` yields NULL, which matches no rows. This task documents and validates that decision.

<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria

<!-- AC:BEGIN -->

- [ ] #1 Confirm `withoutTeam()` is the only cross-tenant escape hatch — no PostgreSQL-level bypass role exists.
- [ ] #2 Confirm the RLS policy is fail-closed: when `app.current_team_id` is not set, queries return zero rows (NULL comparison).
- [ ] #3 Verify automated tests cover: cross-tenant read blocking, cross-tenant insert blocking, fail-closed on unset variable, and null-safe `current_setting`.
- [ ] #4 Document that a PostgreSQL-level RLS bypass (e.g. `super_admin` role) is deferred until a concrete platform admin requirement exists with defined users, operations, and audit trail.
  <!-- AC:END -->
