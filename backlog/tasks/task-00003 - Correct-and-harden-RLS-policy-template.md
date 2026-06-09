---
id: TASK-00003
title: Correct and harden RLS policy template
status: To Do
assignee: []
created_date: '2026-06-09 14:20'
labels:
  - multitenancy
  - rls
  - prd-follow-up
dependencies: []
documentation:
  - doc-00001
priority: high
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Fix the PostgreSQL RLS policy template identified in doc-00001 so it matches the application's BIGINT team IDs and has explicit behavior when no current tenant is set. This must be in place before tenant-scoped business tables are added to the policy list.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [ ] #1 RLS policy casts compare `team_id` against `app.current_team_id` as BIGINT rather than UUID.
- [ ] #2 Missing or no-current-tenant behavior is explicitly defined using PostgreSQL-safe handling such as `current_setting(..., true)` where appropriate.
- [ ] #3 Once a tenant-scoped table fixture or real tenant-scoped table exists, automated tests prove matching-team access succeeds and cross-team access fails at the database layer.
<!-- AC:END -->
