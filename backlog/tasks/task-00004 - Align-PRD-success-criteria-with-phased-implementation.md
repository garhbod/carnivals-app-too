---
id: TASK-00004
title: Align PRD success criteria with phased implementation
status: To Do
assignee: []
created_date: '2026-06-09 14:20'
updated_date: '2026-06-16 02:00'
labels:
  - multitenancy
  - prd-follow-up
  - documentation
dependencies: []
documentation:
  - doc-00001
priority: medium
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Revise doc-00001 so Phase 1 tenancy plumbing is clearly separated from future tenant-isolation guarantees. Current success criteria overstate what can be proven before tenant-scoped business tables, cached lookup benchmarks, scheduler tests, and universal RLS enforcement exist.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [ ] #1 doc-00001 separates Phase 1 deliverables from aspirational future guarantees.
- [ ] #2 The PRD states that the current implementation provides tenancy plumbing until tenant-scoped business tables exist.
- [ ] #3 Unsupported claims for cached tenant lookup, scheduler coverage, and universal RLS enforcement are removed, deferred, or backed by implementation and tests.
- [ ] #4 Section 8.1 note about UUID→BIGINT is marked as resolved (the RLS migration already uses `::bigint`)
- [ ] #5 Section 9.2 finding about UUID casts is updated to reflect the code already uses `::bigint`
- [ ] #6 The PRD's Phase 2.5 laravel-permission section is marked as not started
<!-- AC:END -->
