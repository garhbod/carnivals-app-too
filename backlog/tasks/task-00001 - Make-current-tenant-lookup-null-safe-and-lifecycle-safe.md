---
id: TASK-00001
title: Make current-tenant lookup null-safe and lifecycle-safe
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
Resolve the multitenancy lifecycle issue identified in doc-00001 where code reads the current tenant through `app('currentTenant')`, which can throw when no tenant is current. The outcome should make tenant/no-tenant request flows safe for auth, non-tenant routes, and sequential requests.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 Current tenant reads use stancl's `tenant()` helper which returns null when tenancy is not initialized.
- [x] #2 Routes without a tenant don't initialize tenancy; `ResetTenancy` middleware ends stale context at request start.
- [x] #3 `TenantResolutionTest` covers tenant route, non-tenant route, sequential tenant→non-tenant, and unauthenticated access.
<!-- AC:END -->

## Final Summary

<!-- SECTION:FINAL_SUMMARY:BEGIN -->
## Implementation Complete

**What stancl provides (no code needed):**
- `tenant()` helper returns null when tenancy is not bound — AC#1 satisfied natively
- `InitializeTenancyByPath` only runs on routes with `tenancy` middleware — AC#2 satisfied by architecture

**What was missing (now implemented):**
- `app/Http/Middleware/ResetTenancy.php` — calls `tenancy()->end()` at the start of each request to prevent stale tenant context from leaking across requests (matters in tests and long-running processes)
- Registered as first web middleware in `bootstrap/app.php` via `$middleware->web(prepend: [...])`

**Tests (4 tests, all pass):**
- `tests/Feature/Tenants/TenantResolutionTest.php`
  - Tenant route resolves `tenant()` correctly ✅
  - Non-tenant route returns null from `tenant()` ✅
  - Tenant context does not leak to subsequent non-tenant request ✅
  - Unauthenticated user on non-tenant route gets null ✅

**Verification:** `php artisan test --compact` — 77 passed. `vendor/bin/pint --dirty --format agent` — clean.
<!-- SECTION:FINAL_SUMMARY:END -->
