---
id: TASK-00009
title: Share Role & Permissions via Inertia Props
status: To Do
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
