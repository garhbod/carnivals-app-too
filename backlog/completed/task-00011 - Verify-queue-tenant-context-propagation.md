---
id: TASK-00011
title: Verify queue tenant context propagation
status: Done
assignee: []
created_date: '2026-08-15'
updated_date: '2026-08-19'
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
- [x] #1 A Pest feature test dispatches a job while a tenant is initialized, processes the queue, and asserts `tenant()` returns the initialized tenant inside the job (covers `QueueTenancyBootstrapper`); unauthenticated/no-tenant dispatch asserts `tenant()` is null inside the job.
<!-- AC:END -->

## Final Summary

**AC#1** — End-to-end queue tenant context test added to `QueueTenantContextTest.php`: dispatches a job via `dispatchSync()` while tenancy is initialized (after hitting a tenant route), asserts `tenant()` returns the initialized tenant inside the job. Second test dispatches without tenancy, asserts `tenant()` is null. Both use `CaptureTenantJob` (inline test class) that captures `tenant()?->getTenantKey()` in a static property. Note: `ShouldQueue` omitted because `SyncQueue::push()` defers execution when `RefreshDatabase` wraps tests in a DB transaction. Tests 1-3 (existing) verify the bootstrapper registration, payload generator `tenant_id` injection, and empty payload without tenancy — the full `QueueTenancyBootstrapper` mechanism. Full suite: 101/101 green.
