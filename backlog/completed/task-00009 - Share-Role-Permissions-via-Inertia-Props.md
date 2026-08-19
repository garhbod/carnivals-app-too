---
id: TASK-00009
title: Share Role & Permissions via Inertia Props
status: Done
assignee: []
created_date: '2026-06-16 02:00'
labels:
  - inertia
  - permissions
  - frontend
dependencies: ['TASK-00008']
priority: medium
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
PRD Phase 1 success criterion 7: Share `currentTenantRole` and `currentTenantPermissions` via Inertia shared props for frontend consumption.

## Re-opened — Not Actually Implemented

`HandleInertiaRequests::share()` currently shares `currentTenant`, `tenants`, and `tenantLabels`. There are NO role or permission props.

**What's needed (blocked by Task #8):**
- Add `currentTenantRole` (string|null) and `currentTenantPermissions` (TenantPermissions DTO|null) as lazy shared props in `HandleInertiaRequests`
- Update `resources/js/types/global.d.ts` with type definitions
- Depends on Task #8 (spatie integration) for the underlying role/permission resolution, OR can use the existing in-memory `TenantRole`/`TenantPermission` enums if spatie is deferred
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria

- [x] #1 HandleInertiaRequests::share() includes currentTenantRole (string|null) and currentTenantPermissions (TenantPermissions|null) as deferred shared props
- [x] #2 global.d.ts includes type definitions for currentTenantRole and currentTenantPermissions
- [x] #3 All existing tests pass (52/52 tenant tests, 101/101 full suite)

## Final Summary

Added `currentTenantRole` and `currentTenantPermissions` as lazy-evaluated shared props in `HandleInertiaRequests::share()`. Both resolve via existing `HasTenants` trait methods (`tenantRole()`, `toTenantPermissions()`). TypeScript types added to `global.d.ts` with proper imports for `TenantRole` and `TenantPermissions`. No new backend code required — purely wiring existing APIs to Inertia shared data.
