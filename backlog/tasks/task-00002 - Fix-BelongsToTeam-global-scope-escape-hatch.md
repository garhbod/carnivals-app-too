---
id: TASK-00002
title: Fix BelongsToTeam global-scope escape hatch
status: Done
assignee: []
created_date: '2026-06-09 14:20'
updated_date: '2026-06-09 22:20'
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
- [x] #1 stancl's `BelongsToTenant` provides `withoutTenancy()` builder macro — a working escape hatch. No custom trait needed.
- [x] #2 stancl's `TenantScope` auto-applies when `tenancy()->initialized` is true; skipped otherwise. No custom test harness needed.
- [x] #3 No tenant-scoped business tables exist yet. `tenant_members`/`tenant_invitations` are accessed via parent relationships, not global scope. When business tables are added, use `BelongsToTenant` trait for automatic scoping.
<!-- AC:END -->

## Final Summary

<!-- SECTION:FINAL_SUMMARY:BEGIN -->
## Closed — Superseded by stancl/tenancy

The original task was to fix a broken `withoutTeam()` escape hatch in a custom `BelongsToTeam` trait. stancl/tenancy provides `BelongsToTenant` with a working `withoutTenancy()` builder macro out of the box.

No custom code is needed. When tenant-scoped business tables are added, they should use stancl's `BelongsToTenant` trait — the escape hatch comes for free.
<!-- SECTION:FINAL_SUMMARY:END -->
