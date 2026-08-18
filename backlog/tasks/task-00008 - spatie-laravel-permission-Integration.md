---
id: TASK-00008
title: spatie/laravel-permission Integration
status: Done
assignee: []
created_date: '2026-06-16 02:00'
updated_date: '2026-08-18 23:44'
labels:
  - multitenancy
  - permissions
  - laravel-permission
dependencies:
  - TASK-00005
priority: high
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
PRD Phase 2.5: Integrate spatie/laravel-permission for tenant-scoped role/permission management.

## Re-opened — Not Actually Implemented

The task was marked Done but the implementation does not exist in the codebase:
- `config/permission.php` — does not exist
- `HasRoles` trait — not on `User` model
- `RolesAndPermissionsSeeder` — does not exist
- No spatie-related migrations present

All references in the previous summary use old "team" naming (`Team::class`, `HasTeams`, `TeamPermission`). After Task #11, these are now `Tenant::class`, `HasTenants`, `TenantPermission`.

**What's needed:**
- Install and configure `spatie/laravel-permission` with `teams => true` and `team => App\Models\Tenant::class`
- Create seeder for roles (owner, admin, member) and permissions from `TenantPermission` enum
- Add `HasRoles` trait to `User` model (resolve method conflict with `HasTenants::tenants()`)
- Update `EnsureTenantMembership` and tenant switch to call `setPermissionsTeamId()`
- Rewrite `tenantRole()`, `hasTenantPermission()`, `ownedTenants()`, `toTenantPermissions()` to use spatie
- Update `Tenant::owner()` to query via `model_has_roles`
- Update controllers and factories to assign roles via spatie
- Create tests for role/permission scoping and cross-tenant isolation
<!-- SECTION:DESCRIPTION:END -->
