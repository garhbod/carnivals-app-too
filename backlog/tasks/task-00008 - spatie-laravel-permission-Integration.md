---
id: TASK-00008
title: spatie/laravel-permission Integration
status: Done
assignee: []
created_date: '2026-06-16 02:00'
labels:
  - multitenancy
  - permissions
  - laravel-permission
dependencies: []
priority: high
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
PRD Phase 2.5: Integrate spatie/laravel-permission for team-scoped role/permission management. The package was installed but dormant — no config, migrations, seeder, or trait usage.

## Implementation completed:
- Published and configured `config/permission.php` with `teams => true` and `team => App\Models\Team::class`
- Created `RolesAndPermissionsSeeder` seeding 3 roles (owner, admin, member) and 7 permissions from `TeamPermission` enum
- Added `HasRoles` trait to `User` model with `HasTeams::teams` winning over `HasRoles::teams` via `insteadof` resolution
- Updated `SetSessionTeamId` switch task to also call `setPermissionsTeamId()` (Risk R6 mitigation)
- Rewrote `HasTeams::teamRole()`, `hasTeamPermission()`, `ownedTeams()`, `toTeamPermissions()` to use laravel-permission
- Updated `Team::owner()` to query via `model_has_roles` instead of pivot role
- Updated `CreateTeam`, `TeamMemberController`, `TeamInvitationController` to assign roles via laravel-permission
- Created `attachMember()` test helper that creates membership + assigns permission role
- Updated all tests to use the helper
- Pint-cleaned
<!-- SECTION:DESCRIPTION:END -->
