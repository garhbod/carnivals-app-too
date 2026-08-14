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
- [ ] #1 Focused tests cover tenant finder behavior, route middleware wiring, tenant switching compatibility, and queue tenant context.
- [x] #2 The 419 CSRF issue was a pre-existing test infrastructure problem — resolved in Task #11 by disabling `PreventRequestForgery` in TestCase and enabling `RefreshDatabase`.
- [ ] #3 The relevant multitenancy/tenant/auth test subset passes (73/73 currently green).
- [ ] #4 Verify queue tenant context works (Risk R3) — confirm `queues_are_tenant_aware_by_default` is effective with a test
- [ ] #5 After laravel-permission integration, add regression tests for: role/permission seeding verification, per-tenant role assignment, per-tenant permission check, cross-tenant isolation
- [ ] #6 All existing tests/Feature/Tenants/* tests continue to pass after permission migration
<!-- AC:END -->
