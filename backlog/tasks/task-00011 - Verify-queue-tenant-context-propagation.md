---
id: TASK-00011
title: Verify queue tenant context propagation
status: To Do
assignee: []
created_date: '2026-08-15'
labels:
  - multitenancy
  - tests
  - queue
dependencies: []
priority: medium
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Verify that `QueueTenancyBootstrapper` (already configured in `config/tenancy.php` bootstrappers) propagates the initialized tenant to queued jobs. This covers the PRD Phase 1 success criterion "All queued jobs and scheduled commands carry tenant context automatically" — currently deferred to Phase 2 in the PRD but the bootstrapper is already configured, so the test is actionable now.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [ ] #1 A Pest feature test dispatches a job while a tenant is initialized, processes the queue, and asserts `tenant()` returns the initialized tenant inside the job (covers `QueueTenancyBootstrapper`); unauthenticated/no-tenant dispatch asserts `tenant()` is null inside the job.
<!-- AC:END -->
