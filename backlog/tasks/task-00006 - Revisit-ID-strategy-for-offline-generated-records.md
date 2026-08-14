---
id: TASK-00006
title: Revisit ID strategy for offline-generated records
status: To Do
assignee: []
created_date: '2026-06-09 14:20'
labels:
  - multitenancy
  - architecture
  - prd-follow-up
dependencies: []
documentation:
  - doc-00001
priority: low
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Evaluate whether the application should keep BIGINT primary keys with optional public/client IDs or migrate to ULID/UUID if offline/client-side record creation or distributed write requirements become real. doc-00001 currently recommends keeping BIGINT for Phase 1.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [ ] #1 Offline/client-side ID generation requirements are documented before proposing schema changes.
- [ ] #2 The evaluation compares keeping BIGINT primary keys plus public/client IDs against migrating primary keys to ULID/UUID.
- [ ] #3 The evaluation covers impacts on RLS policies, route model binding, existing foreign keys, factories, tests, and API payloads.
<!-- AC:END -->
