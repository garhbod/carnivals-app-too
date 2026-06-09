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
Resolve the under-specified RLS bypass and no-tenant behavior identified in doc-00001 §9.6. The architecture mentions bypassing RLS for Super Admin / no-tenant context, but the implementation does not define a super-admin model, a concrete PostgreSQL policy, or exact no-tenant behavior. These rules need to be specified before relying on RLS for operational or administrative workflows.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [ ] #1 Define a super-admin model (or identify an existing user/role pattern) that should bypass RLS tenant scoping.
- [ ] #2 Specify the concrete PostgreSQL RLS policy rules — one for tenant-scoped queries (filtered by team_id) and one for super-admin/no-tenant context (unfiltered).
- [ ] #3 Define exact no-tenant behavior: what happens when app.current_team_id is not set — should queries return no rows, all rows (for super-admin), or error?
- [ ] #4 Add automated tests verifying RLS enforcement for tenant users and RLS bypass for super-admin / no-tenant context.
<!-- AC:END -->
