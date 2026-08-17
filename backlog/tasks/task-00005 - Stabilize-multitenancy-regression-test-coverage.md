---
id: TASK-00005
title: Stabilize multitenancy regression test coverage
status: To Do
assignee: []
created_date: '2026-06-09 14:20'
updated_date: '2026-06-16 02:00'
labels:
  - multitenancy
  - tests
  - prd-follow-up
dependencies: []
documentation:
  - doc-00001
priority: medium
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Create stable regression evidence for the multitenancy foundation described in doc-00001.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 Focused tests cover tenant finder behavior, route middleware wiring, tenant switching compatibility, and queue tenant context.
- [x] #2 The 419 CSRF issue was a pre-existing test infrastructure problem — resolved by disabling `PreventRequestForgery` in `tests/TestCase.php` and enabling `RefreshDatabase`.
- [x] #3 The relevant multitenancy/tenant/auth test subset passes (85/85 currently green).
- [x] #4 Verify `QueueTenancyBootstrapper` (configured in `config/tenancy.php`) propagates tenant context to queued jobs — verified via unit tests: config check confirms bootstrapper registered, `getPayload()` returns correct `tenant_id` when tenancy initialized, returns empty when not.
- [ ] #5 After laravel-permission integration, add regression tests for: role/permission seeding verification, per-tenant role assignment, per-tenant permission check, cross-tenant isolation
- [ ] #6 All existing tests/Feature/Tenants/* tests continue to pass after permission migration
<!-- AC:END -->

## Final Summary

- **AC#1** — Regression tests added: `TenantResolverTest.php` (resolver slug resolution, 404 on invalid slug, non-member 403, member access, middleware stack initialization) and `QueueTenantContextTest.php` (bootstrapper config, payload generation with/without tenancy). Full suite: 85/85 green.
- **AC#2** — CSRF fix confirmed: `PreventRequestForgery` disabled in `tests/TestCase.php`, `RefreshDatabase` enabled.
- **AC#3** — Test subset green at 85/85 (verified).
- **AC#4** — `QueueTenancyBootstrapper` verified: config check confirms registration, `getPayload()` returns `tenant_id` when tenancy initialized, empty when not. Integration test with sync driver deferred (bootstrapper payload generator registered at boot, not testable via sync dispatch without process isolation).
- **AC#5/#6** — Blocked on Task #8 (spatie integration). Regression tests for role/permission scoping and cross-tenant isolation will be added after migration.
