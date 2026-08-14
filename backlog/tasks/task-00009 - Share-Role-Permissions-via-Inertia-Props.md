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
dependencies: []
priority: medium
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
PRD Phase 1 success criterion 7: Share `currentTeamRole` and `currentTeamPermissions` via Inertia shared props for frontend consumption.

## Implementation completed:
- Updated `HandleInertiaRequests::share()` to add `currentTeamRole` (string|null) and `currentTeamPermissions` (TeamPermissions DTO|null) as lazy props
- Updated `resources/js/types/global.d.ts` to add type definitions for the new shared props
- Props are resolved lazily via closures to avoid unnecessary computation when not needed
<!-- SECTION:DESCRIPTION:END -->
