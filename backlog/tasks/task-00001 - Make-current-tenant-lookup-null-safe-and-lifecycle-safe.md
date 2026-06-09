---
id: TASK-00001
title: Make current-tenant lookup null-safe and lifecycle-safe
status: To Do
assignee: []
created_date: '2026-06-09 14:20'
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
- [ ] #1 Current tenant reads use a null-safe multitenancy API such as `Team::current()` or `app(Spatie\Multitenancy\Contracts\IsTenant::class)::current()` instead of unsafe container key reads.
- [ ] #2 Routes without a tenant forget any current tenant and clear or reset RLS session state intentionally.
- [ ] #3 Automated tests cover a tenant route, a no-tenant route, and sequential tenant then no-tenant requests without stale tenant context or binding exceptions.
<!-- AC:END -->
