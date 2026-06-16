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
Create stable regression evidence for the multitenancy foundation described in doc-00001. Existing targeted test runs reportedly failed with broad 419 CSRF responses and duplicate-key database errors, so this task should isolate real multitenancy coverage from unrelated or flaky failures.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [ ] #1 Focused tests cover tenant finder behavior, route middleware wiring, team switching compatibility, queue tenant context, and RLS/session variable setup.
- [ ] #2 The cause of existing targeted 419 CSRF responses and duplicate-key database errors is investigated and resolved or documented as unrelated to the multitenancy change.
- [ ] #3 The relevant multitenancy/team/auth test subset passes, or any remaining failures are documented as isolated and unrelated to the multitenancy foundation.
- [ ] #4 Verify queue tenant context works (Risk R3) — confirm `queues_are_tenant_aware_by_default` is effective with a test
- [ ] #5 After laravel-permission integration, add regression tests for: role/permission seeding verification, per-team role assignment, per-team permission check, cross-team isolation
- [ ] #6 All existing tests/Feature/Teams/* tests continue to pass after permission migration
<!-- AC:END -->
