---
id: TASK-00010
title: Remove role Column from team_members & team_invitations
status: To Do
assignee: []
created_date: '2026-06-16 02:00'
labels:
  - multitenancy
  - migration
  - cleanup
dependencies: []
priority: medium
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
PRD Phase 1 success criterion 5: Drop `role` column from `tenant_members` and `tenant_invitations` since roles will be tracked in `model_has_roles` (after spatie integration).

## Re-opened — Not Actually Implemented

The `role` column still exists on both tables:
- `database/migrations/2026_01_27_000001_create_teams_table.php` — `$table->string('role')` on both `tenant_members` and `tenant_invitations`
- `app/Models/Membership.php` — `#[Fillable(['tenant_id', 'user_id', 'role'])]` with `TenantRole` cast
- `app/Models/TenantInvitation.php` — `#[Fillable(['tenant_id', 'email', 'role', ...])]` with `TenantRole` cast

All references in the previous summary use old "team" naming. After Task #11, tables are `tenant_members`/`tenant_invitations`.

**What's needed (blocked by Task #8):**
- Create migration to add `intended_role` to `tenant_invitations`, copy data, drop `role` from both tables
- Update `Membership` model: remove `role` cast and fillable
- Update `TenantInvitation` model: rename to `intended_role`, add accessor
- Update `CreateTenant`, `TenantMemberController`, `TenantInvitationController` to use spatie roles instead of pivot role
- Update factories, notification, and all tests
- The Task #11 plan explicitly scoped this as separate: "the `role` column on `tenant_members`/`tenant_invitations` remain untouched"
<!-- SECTION:DESCRIPTION:END -->
