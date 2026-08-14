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
- [ ] #1 `BelongsToTeam::withoutTeam()` or its replacement reliably disables team scoping only for the intended explicit code path.
- [ ] #2 A tenant-scoped test model/table fixture or equivalent test harness exists for proving scope behavior.
- [ ] #3 Automated tests prove normal queries are scoped to the current team and explicit escape-hatch queries can cross tenants only when requested.
<!-- AC:END -->

## Final Summary

<!-- SECTION:FINAL_SUMMARY:BEGIN -->
## Implementation Verified

All plan requirements met, plus bonus tests:

**Production code (`app/Concerns/BelongsToTeam.php`):**
- Replaced `$teamScopeCallback` + `Closure` import with static `bool $disableTeamScope` flag
- `bootBelongsToTeam()` scope callback checks flag before applying filter — exact match to plan's code block
- `withoutTeam()` sets flag to true in try, resets to false in finally — exception-safe

**Tests (6 tests, all pass):**
- `tests/Feature/Multitenancy/BelongsToTeamTest.php`
  - Normal queries are scoped to current team ✅
  - `withoutTeam` disables scoping and returns all records ✅
  - Scoping is restored after `withoutTeam` callback completes ✅
  - `withoutTeam` returns the callback value ✅ (bonus)
  - Scoping is restored even when callback throws ✅ (bonus)
  - Queries return zero records for wrong team id ✅ (bonus)

**Test harness:** Inline `BelongsToTeamTestPost` model class with `Schema::create`/`dropIfExists` in `beforeEach`/`afterEach`. Uses `RefreshDatabase` for isolation. Matches plan's suggested approach.

**Verification:** `php artisan test --compact --filter=Multitenancy` — 10 passed, 4 skipped. `vendor/bin/pint --dirty --format agent` — clean.
<!-- SECTION:FINAL_SUMMARY:END -->
