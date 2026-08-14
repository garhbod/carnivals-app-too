---
id: doc-00001
title: 'PRD-01: Multi-Tenancy Foundation'
type: other
created_date: '2026-06-09 13:36'
updated_date: '2026-08-14'
---
# PRD: Multi-Tenancy Foundation — Teams + spatie/laravel-multitenancy + PostgreSQL RLS

> **Status Note (2026-08-14):** The implementation pivoted from `spatie/laravel-multitenancy` to `stancl/tenancy` (v3.10) in single-database mode. The `Team` model was renamed to `Tenant`. RLS has been deferred — application-level tenancy via stancl's `BelongsToTenant` trait and `InitializeTenancyByPath` middleware is the current approach. Sections 8–9 findings below reflect the original investigation; resolved items are marked.

## 1. Executive Summary

**Problem Statement:** The Carnivals application has a mature Team system (many-to-many user-team membership with roles, invitations, switching) but no data-scoping mechanism. Any business-domain model is currently accessible to all authenticated users regardless of team context. `spatie/laravel-multitenancy` is installed but entirely dormant — no tenant finder, no switch tasks, no tenant model override. There is no defence-in-depth data isolation.

**Proposed Solution:** Activate `spatie/laravel-multitenancy` with the existing `Team` model as the tenant, implement a shared-database strategy with a `BelongsToTeam` global scope on tenant-scoped models, and add PostgreSQL Row-Level Security as a second layer of data isolation. `spatie/laravel-permission` (with teams support enabled) replaces the custom `TeamRole`/`TeamPermission` enums as the runtime authorization layer. Roles and permissions are DB-driven but referenced via the existing enums for type safety. The existing teams infrastructure (invitations, switching, URL routing) becomes the tenancy backbone.

**Phase 1 Success Criteria (Tenancy Plumbing — IMPLEMENTED):**

- `stancl/tenancy` resolves Tenant from URL slug via `SlugPathTenantResolver` and `InitializeTenancyByPath` middleware
- `tenant()` helper returns null-safe current tenant (null on non-tenant routes)
- `ResetTenancy` middleware clears stale tenant context between requests
- `EnsureTenantMembership` middleware enforces auth + role-based access on tenant routes
- Existing tenant features (CRUD, invitations, switching, role management) continue to pass tests
- Current user's tenant and tenant list shared via Inertia props
- Config-driven UI labels (`config/tenancy.ui`) render tenant terminology in frontend

**Deferred to Phase 2 (when tenant-scoped business tables exist):**

- `BelongsToTenant` global scope applied on business models (stancl trait available, no models to scope yet)
- spatie/laravel-permission integration with teams support, roles/permissions seeded from enums
- `team_members.role` column removed; roles tracked in `model_has_roles`
- Current user's role and permissions shared via Inertia props
- 100% tenant data isolation verified by automated tests
- Tenant resolution cached lookup benchmarks (sub-2ms target)
- Every tenant-scoped query filtered by global scope
- All queued jobs and scheduled commands carry tenant context automatically
- PostgreSQL RLS policies on tenant-scoped tables (deferred — application-level scoping sufficient for Phase 1)

**Divergences from the childcare-crm PRD:**

- Tenant model is `Team` (not `Organisation`)
- No Filament — this is an Inertia/Vue SPA
- No Australian compliance requirements (ABN, etc.)
- Team roles are 3-tier (Owner, Admin, Member) managed via `spatie/laravel-permission` with teams support, not custom enums alone
- Personal teams concept exists — every user has a personal team created at registration
- Team invitations already exist with code-based acceptance
- No billing or partner/reseller layers

---

## 2. Current State Assessment

### What Exists Today

| Aspect                                                          | Status     |
| --------------------------------------------------------------- | ---------- |
| Team model (id, name, slug, is_personal, soft deletes)          | Mature     |
| User-Team many-to-many via team_members pivot with role         | Mature     |
| TeamRole enum (Owner=3, Admin=2, Member=1)                      | Mature     |
| TeamPermission enum (7 granular permissions)                    | Mature     |
| TeamPolicy with full authorization checks                       | Mature     |
| Team invitations (code-based, 3-day expiry, email notification) | Mature     |
| Team switching (URL defaults, current_team_id on users)         | Mature     |
| EnsureTeamMembership middleware with role enforcement           | Mature     |
| SetTeamUrlDefaults middleware (URL::defaults)                   | Mature     |
| Inertia shared props (currentTeam, teams)                       | Mature     |
| Fortify auth with personal team creation on registration        | Mature     |
| spatie/laravel-multitenancy installed (v4.1)                    | Dormant    |
| PostgreSQL database                                             | Configured |

### What's Missing

| Gap                                  | Detail                                                                 |
| ------------------------------------ | ---------------------------------------------------------------------- |
| No tenant-scoped models              | Only Team, User, Membership, TeamInvitation exist — no business models |
| No BelongsToTeam global scope        | No trait to auto-scope queries by current team                         |
| No spatie/multitenancy tenant finder | `tenant_finder` is `null` in config                                    |
| No spatie/multitenancy tenant model  | Uses package default `Spatie\Multitenancy\Models\Tenant`               |
| No spatie/multitenancy switch tasks  | All commented out                                                      |
| No PostgreSQL RLS policies           | No RLS policies exist on any table                                     |
| No tenant-aware jobs                 | Queue jobs don't carry team context                                    |
| No console command tenant scoping    | Artisan commands unaware of tenants                                    |

---

## 3. Technical Architecture

### Overview

```
┌──────────────────────────────────────────────────┐
│              Inertia / Vue 3 SPA                   │
│  ┌──────────────────────────────────────────────┐ │
│  │  URL: /{current_team}/dashboard               │ │
│  │  Inertia Props: currentTeam, teams, user      │ │
│  └──────────────────────────────────────────────┘ │
├──────────────────────────────────────────────────┤
│          Laravel 13 Application Layer              │
│  ┌──────────────────────────────────────────────┐ │
│  │  SetTeamUrlDefaults (URL defaults)            │ │
│  │  EnsureTeamMembership (authZ middleware)      │ │
│  │  TeamTenantFinder (resolves Team from URL)    │ │
│  │  BelongsToTeam trait (global scope)           │ │
│  │  SetSessionTeamId task (RLS session var)      │ │
│  │  Tenant-aware queues & commands               │ │
│  └──────────────────────────────────────────────┘ │
├──────────────────────────────────────────────────┤
│   spatie/laravel-permission (authorization)       │
│  ┌──────────────────────────────────────────────┐ │
│  │  HasRoles trait on User model                 │ │
│  │  setPermissionsTeamId() synced via task       │ │
│  │  model_has_roles (team_id for per-team)       │ │
│  │  Role/permission cache (PrefixCacheTask)      │ │
│  └──────────────────────────────────────────────┘ │
├──────────────────────────────────────────────────┤
│     spatie/laravel-multitenancy (lifecycle)       │
│  ┌──────────────────────────────────────────────┐ │
│  │  TeamTenantFinder → resolves Team from slug   │ │
│  │  SwitchTenantTasks: SetSessionTeamId          │ │
│  │  Tenant-aware queue jobs (auto injection)     │ │
│  │  Container binding: currentTenant → Team      │ │
│  └──────────────────────────────────────────────┘ │
├──────────────────────────────────────────────────┤
│         PostgreSQL (shared DB + RLS)              │
│  ┌──────────────────────────────────────────────┐ │
│  │  app.current_team_id → session variable       │ │
│  │  RLS policies on tenant-scoped tables         │ │
│  └──────────────────────────────────────────────┘ │
└──────────────────────────────────────────────────┘
```

### Tenancy Strategy: Shared Database with Global Scopes + RLS

This project uses a **single shared PostgreSQL database** with all tenant data in the same tables, differentiated by a `team_id` foreign key. Two layers of enforcement:

1. **Application Layer (Eloquent):** `BelongsToTeam` global scope on every tenant-scoped model. Automatically adds `WHERE team_id = currentTeam->id` to all queries. No built-in escape hatch — cross-tenant operations (seeders, console commands) must use explicit unscoped queries (`Model::withoutGlobalScope('team')` or `DB::table(...)`).

2. **Database Layer (PostgreSQL RLS):** Row-Level Security policies on every tenant-scoped table. Session variable `app.current_team_id` is set at connection time. RLS rejects any `SELECT/INSERT/UPDATE/DELETE` where `team_id != current_setting('app.current_team_id')`. This provides defence-in-depth: even if the application scope is bypassed, the database blocks cross-tenant access.

### Authorization Layer: spatie/laravel-permission

`spatie/laravel-permission` with `'teams' => true` handles per-team role and permission assignment. Key configuration:

- `team_foreign_key` is set to `team_id` to match the existing schema convention
- `setPermissionsTeamId()` is called alongside the RLS session variable in the `SetSessionTeamId` switch task
- Roles are **global** (`team_id = null` in the `roles` table) — assignment is per-team via `model_has_roles.team_id`
- Permissions map 1:1 to the existing `TeamPermission` enum values
- The `HasRoles` trait is added to the `User` model alongside the existing `HasTeams` trait

---

## 4. Data Models & Schema Changes

### Existing Tables (No Changes)

- `teams` — tenant entity (already has BIGINT `id`, `slug` unique)
- `team_members` — user-team pivot (already has BIGINT `team_id`, `user_id`). **Note:** The `role` column will be **dropped** from this table. Roles are now tracked in `model_has_roles`. The `team_members` table becomes a pure membership tracker (`team_id`, `user_id`, timestamps).
- `team_invitations` — invitations (already has BIGINT `team_id`)
- `users` — global user table (already has BIGINT `current_team_id`)

**CORRECTION:** The teams table uses `$table->id()` (BIGSERIAL/BIGINT), not ULID. All foreign key references (`team_id`, `current_team_id`) are also BIGINT. This affects the RLS policy cast type (see Section 8).

### spatie/laravel-permission Tables

The `spatie/laravel-permission` package creates the following tables (modified for BIGINT columns to match existing schema):

| Table | Purpose |
|-------|---------|
| `roles` | Role definitions (owner, admin, member) — `team_id = null` (global) |
| `permissions` | Permission definitions (7 from `TeamPermission` enum) |
| `role_has_permissions` | Maps permissions to roles |
| `model_has_roles` | Assigns roles to users per team (`team_id` column) |
| `model_has_permissions` | Direct permission assignments (if needed) |

### New Migration: Add `team_id` to Tenant-Scoped Tables

As business models are created, every one MUST include:

```sql
team_id BIGINT NOT NULL REFERENCES teams(id) ON DELETE CASCADE
CREATE INDEX ..._team_id_index ON ... (team_id)
```

This column is the foreign key that both the global scope and RLS policy depend on.

### New Migration: Drop `role` from `team_members`

A migration is required to drop the `role` column from `team_members` once roles are fully tracked in `model_has_roles`.

### Tenant Model Configuration

`Team` model will implement `Spatie\Multitenancy\Contracts\IsTenant`. Configuration changes:

```php
// config/multitenancy.php
'tenant_model' => \App\Models\Team::class,
'tenant_finder' => \App\Multitenancy\TeamTenantFinder::class,
'switch_tenant_tasks' => [
    \App\Multitenancy\Tasks\SetSessionTeamId::class,
    \Spatie\Multitenancy\Tasks\PrefixCacheTask::class,
],
```

---

## 5. Implementation Plan

### Phase 1: Core Tenancy Activation

**Goal:** `spatie/laravel-multitenancy` resolves `Team` from the URL and makes it the current tenant. No data models are scoped yet — this is pure tenancy plumbing.

#### 1.1 — TeamTenantFinder

Create `app/Multitenancy/TeamTenantFinder.php`:

- Extends `Spatie\Multitenancy\TenantFinder\TenantFinder`
- Extracts `{current_team}` from the route parameter
- Resolves `Team::where('slug', $slug)->firstOrFail()`
- Returns the `Team` instance (which will be set as the current tenant)
- For unauthenticated/team-less requests (login, register, invitation accept), returns `null` (no tenant context)

#### 1.2 — Team Implements IsTenant

Update `Team` model:

- `implements Spatie\Multitenancy\Contracts\IsTenant`
- Use `ImplementsTenant` + `UsesMultitenancyConfig` traits
- Override `getDatabaseName()` for shared database

#### 1.3 — Update multitenancy.php Config

Set:

- `tenant_finder` → `\App\Multitenancy\TeamTenantFinder::class`
- `tenant_model` → `\App\Models\Team::class`
- `switch_tenant_tasks` → `SetSessionTeamId`, `PrefixCacheTask`

**Important:** The `SetSessionTeamId` switch task must also call `setPermissionsTeamId()` to sync `spatie/laravel-permission`'s active team alongside the PostgreSQL session variable. Both are global static state that must be set in the same switch task.

#### 1.4 — Initialization Middleware

Create `InitializeTenancy` middleware that uses the TenantFinder and makes the tenant current.

#### 1.5 — Middleware Registration & Route Wiring

Add middleware to bootstrap/app.php, wire into route groups.

---

### Phase 2: BelongsToTeam Global Scope

**Goal:** Every tenant-scoped model automatically adds `WHERE team_id = ?` to all queries.

#### 2.1 — BelongsToTeam Trait

Create `app/Concerns/BelongsToTeam.php`:

- Applied to any model with a `team_id` column
- Global scope that filters by current tenant
- No built-in escape hatch — cross-tenant operations use explicit `Model::withoutGlobalScope('team')` or `DB::table(...)` at each call site
- `team()` relationship

---

### Phase 2.5: spatie/laravel-permission Integration ⏳ NOT STARTED

**Status:** Not started. Blocked on decision to integrate spatie/laravel-permission. Task #8 tracks this work.

**Goal:** Replace custom `TeamRole`/`TeamPermission` enum-based authorization with DB-driven roles and permissions via `spatie/laravel-permission`.

- Install `spatie/laravel-permission`, configure `'teams' => true`, `'team_foreign_key' => 'team_id'`
- Publish and modify migration for BIGINT columns to match existing schema
- Create `RolesAndPermissionsSeeder` — seed 3 roles (Owner, Admin, Member) and 7 permissions from existing `TeamPermission` enum values
- Migration to drop `role` column from `team_members`
- Add `HasRoles` trait to `User` model
- Update `HasTeams` trait: rewrite `teamRole()`, `hasTeamPermission()`, `ownedTeams()` to use laravel-permission methods (note: `hasTeamPermission($team, $perm)` becomes `$user->hasPermissionTo($perm, $team)` — argument order changes)
- Update `TeamPolicy` to use `$user->hasPermissionTo(TeamPermission::X, $team)` instead of `$user->hasTeamPermission($team, TeamPermission::X)`
- Update `Membership` pivot model: remove `role` cast
- Update `Team` model: remove `->withPivot(['role'])` from `members()`, rewrite `owner()` to query via `model_has_roles` instead of the dropped `role` column
- Evaluate whether `TeamRole::level()` and `TeamRole::isAtLeast()` methods are used elsewhere; keep or reimplement as needed

---

### Phase 3: PostgreSQL Row-Level Security

**Goal:** Database-level enforcement prevents cross-tenant data access.

#### 3.1 — SetSessionTeamId Switch Task

Create `app/Multitenancy/Tasks/SetSessionTeamId.php`:

- Implements `SwitchTenantTask`
- On `makeCurrent`: sets `app.current_team_id` session variable AND calls `setPermissionsTeamId()`
- On `forgetCurrent`: resets `app.current_team_id` and clears permissions team context

#### 3.2 — RLS Migration

Create migration that enables RLS on tenant-scoped tables and creates isolation policies.

---

### Phase: Frontend Permission Props

**Goal:** Share the current user's role and permissions for the active team via Inertia.

- Update `HandleInertiaRequests` to share `currentTeamRole` and `currentTeamPermissions` via Inertia shared props
- Update or replace the `TeamPermissions` data class (`app/Data/TeamPermissions.php`) to use laravel-permission checks (`hasPermissionTo()`) instead of enum-based `hasTeamPermission()` calls

---

## 6. Testing Strategy

### Tenant Isolation Tests

```php
test('users in team A cannot see team B data', function () {
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();
    $user = User::factory()->create();

    $teamA->members()->attach($user, ['role' => TeamRole::Owner->value]);
    $teamB->members()->attach(User::factory()->create(), ['role' => TeamRole::Owner->value]);

    $widgetA = Widget::factory()->for($teamA)->create();
    $widgetB = Widget::factory()->for($teamB)->create();

    $this->actingAs($user)->withTeamContext($teamA);

    $widgets = Widget::all();
    expect($widgets)->toHaveCount(1);
    expect($widgets->first()->id)->toEqual($widgetA->id);
});
```

### RLS Verification Tests

```php
test('RLS blocks cross-tenant queries at database level', function () {
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();

    Widget::factory()->for($teamA)->create();
    Widget::factory()->for($teamB)->create();

    DB::statement("SET app.current_team_id = '{$teamA->id}'");

    $rows = DB::table('widgets')->get();
    expect($rows)->toHaveCount(1);
    expect($rows->first()->team_id)->toEqual($teamA->id);
});
```

### laravel-permission Tests

- **Role/permission seeding verification:** After `RolesAndPermissionsSeeder` runs, verify that `Role::count() === 3` and `Permission::count() === 7`
- **Per-team role assignment:** Assign a role to a user within a team context (`$user->assignRole(TeamRole::Owner)`) and verify it only applies to that team
- **Per-team permission check:** Verify `$user->hasPermissionTo(TeamPermission::UpdateTeam, $team)` returns `true` for the assigned team and `false` for another team
- **Cross-team isolation:** A user with `Owner` role on Team A does not have permissions on Team B

### BelongsToTeam Test Updates

The 4 existing `withoutTeam` tests in `BelongsToTeamTest.php` (lines 49–111) test the static-flag pattern that is being removed. These should be **removed** and replaced with a test verifying explicit `Model::withoutGlobalScope('team')` works for cross-tenant queries.

### Regression Tests

- All existing `tests/Feature/Teams/*` tests must continue to pass
- Team creation, invitation, switching, role management remain unchanged

---

## 7. Risks & Mitigations

| Risk                                             | Impact | Mitigation                                                                                                                                |
| ------------------------------------------------ | ------ | ----------------------------------------------------------------------------------------------------------------------------------------- |
| RLS policy blocks legitimate admin operations    | High   | Cross-tenant operations use explicit unscoped queries (`Model::withoutGlobalScope('team')` or `DB::table(...)`). No convenience escape hatch — explicit intent required at each call site. |
| BelongsToTeam scope breaks unauthenticated flows | High   | Scope gracefully returns unfiltered when no tenant is current; test all auth flows                                                        |
| Queue jobs lose tenant context                   | Medium | `queues_are_tenant_aware_by_default` is already enabled; explicitly test                                                                  |
| Performance of RLS session variable lookup       | Low    | `current_setting()` is in-memory, negligible overhead                                                                                     |
| Existing tests break due to tenant requirement   | Medium | Tests set up proper tenant context via `$team->makeCurrent()` or use explicit `Model::withoutGlobalScope('team')` where unscoped access is needed. |
| laravel-permission team context falls out of sync with multitenancy tenant | High | `SetSessionTeamId` switch task calls both `SET SESSION app.current_team_id` and `setPermissionsTeamId()` — single point of sync |
| Performance of role/permission queries | Medium | laravel-permission caches roles/permissions per request; `PrefixCacheTask` handles cross-request cache |

---

## 8. Implementation Findings & Corrections

The following corrections were identified during implementation of this PRD.

### 8.1 — Team ID Column Type is BIGINT, Not ULID ✅ RESOLVED

**Resolved (2026-08-14):** All tables use BIGINT auto-increment IDs. stancl/tenancy's `id_generator` config is set to `null` to preserve BIGINT keys. The `Tenant` model's `getCustomColumns()` override ensures stancl doesn't attempt UUID generation or `data` column queries.

**Original Finding:** The PRD assumed `teams.id` uses ULID (UUID-like) based on the plan's description. The actual schema uses `$table->id()` which creates a **BIGSERIAL/BIGINT** auto-incrementing primary key. All foreign key references (`team_members.team_id`, `team_members.user_id`, `team_invitations.team_id`, `users.current_team_id`) are also BIGINT.

**Impact:**

- The RLS policy template in the migration (`2026_06_09_133750_add_rls_policies_for_tenant_scoped_tables`) uses `current_setting('app.current_team_id')::uuid`, which will fail at runtime because the column type is BIGINT, not UUID. When tenant-scoped tables are added to the `TENANT_SCOPED_TABLES` array, this policy will throw a PostgreSQL type cast error.
- The SQL template in Section 4 must read `team_id BIGINT NOT NULL REFERENCES teams(id) ON DELETE CASCADE`, not `UUID`.

**Remediation:** Change the cast from `::uuid` to `::bigint` in the RLS migration before adding any tables to `TENANT_SCOPED_TABLES`:

```sql
USING (team_id = current_setting('app.current_team_id')::bigint)
WITH CHECK (team_id = current_setting('app.current_team_id')::bigint)
```

### 8.2 — TenantRequiredException is Unused

**Finding:** `app/Exceptions/TenantRequiredException.php` was created per the plan but is not thrown anywhere in the codebase. The `BelongsToTeam` trait's global scope closure silently returns without filtering when `app('currentTenant')` is null — it does not throw.

**Decision:** The silent-no-filter behavior is intentional and matches the plan's guidance ("Scope gracefully returns unfiltered when no tenant is current"). The exception class is a placeholder for future use if a stricter mode is needed. Leave it in place but unused.

### 8.3 — SetSessionTeamId SQL Parameterization

**Finding:** PostgreSQL's PDO driver does not support parameterized queries for `SET SESSION` statements. The initial implementation used a parameterized approach (`DB::statement('SET SESSION app.current_team_id = ?', [$id])`) which failed with a syntax error. The working implementation concatenates the team ID directly into the SQL string.

**Impact:** Since `teams.id` is BIGINT (numeric), SQL injection is not possible through this code path. If the primary key type changes to a string (UUID/ULID) in the future, the concatenation would need to be escaped/validated.

### 8.4 — $table->id() vs ULID for All Tables

**Finding:** The entire database uses `$table->id()` (BIGINT) for primary keys and `$table->foreignId()` for foreign keys. There is no ULID usage anywhere. This is consistent and simplifies RLS (integer comparison is cheaper than UUID). Future tenant-scoped models should continue this convention:

```php
$table->id();
$table->foreignId('team_id')->constrained()->cascadeOnDelete();
```

---

## 9. Review Findings Requiring Follow-Up

The following findings were identified during follow-up review of the uncommitted multitenancy implementation against this PRD. They should be resolved before this PRD is considered fully delivered.

### 9.1 — Current Tenant Lookup Must Be Null-Safe ✅ RESOLVED

**Resolved (2026-08-14):** stancl's `tenant()` helper returns null when tenancy is not initialized. `ResetTenancy` middleware clears stale context at request start. `TenantResolutionTest` verifies null-safe behavior across tenant routes, non-tenant routes, and sequential requests. (Task #1 closed.)

**Original Finding:** `BelongsToTeam` reads the current tenant with `app('currentTenant')`. In the current implementation, that can throw `BindingResolutionException` when no tenant is current, instead of returning `null`.

### 9.2 — RLS Policy Template Still Uses UUID Casts ✅ RESOLVED

**Resolved (2026-08-14):** RLS has been deferred. The project uses stancl/tenancy's application-level tenancy (`BelongsToTenant` trait + `InitializeTenancyByPath` middleware) instead of PostgreSQL Row-Level Security. The RLS migration and related tasks (#3, #7) are closed. When RLS is revisited in the future, the cast must be `::bigint` to match the BIGINT primary keys.

**Original Finding:** The RLS migration still casts `current_setting('app.current_team_id')` to `uuid`, even though `teams.id` and all current `team_id` references are BIGINT.

The RLS policy should also define missing/no-current-tenant behavior explicitly. PostgreSQL-safe handling such as `current_setting('app.current_team_id', true)` should be considered so missing session variables fail closed or behave intentionally rather than erroring unexpectedly.

### 9.3 — ID Strategy Should Stay BIGINT For Now

The current schema, migrations, foreign keys, route model binding, factories, and RLS policy design already use `$table->id()` and `foreignId()`. The pragmatic Phase 1 decision is to keep internal BIGINT primary keys.

Revisit ULID/UUID or explicit public/client-generated identifiers only if offline/client-side record creation, distributed writes, database merging, or public opaque IDs become real requirements. Any revisit must account for RLS policies, route model binding, existing foreign keys, factories, tests, and API payloads.

### 9.4 — Success Criteria Overstate Phase 1 Deliverability ✅ RESOLVED

**Resolved (2026-08-14):** Success criteria have been split into Phase 1 (implemented) and Phase 2 (deferred). Phase 1 covers tenancy plumbing only. Phase 2 covers business table scoping, spatie integration, RLS, and performance benchmarks.

**Original Finding:** The PRD currently claims 100% tenant isolation, RLS on all tenant-scoped tables, universal queue/scheduler tenant context, and sub-2ms cached tenant resolution.

### 9.5 — RLS Bypass and No-Tenant Behavior ✅ RESOLVED

**Resolved (2026-08-14):** RLS has been deferred entirely. Application-level tenancy via stancl/tenancy is the current approach. Tasks #3 and #7 (RLS-related) are closed. Revisit RLS if a concrete requirement for database-level enforcement emerges.

**Original Finding:** RLS bypass via a PostgreSQL `super_admin` role is intentionally not implemented.

### 9.6 — Regression Evidence Is Not Yet Stable ✅ RESOLVED

**Resolved (2026-08-14):** The 419 CSRF issue was a pre-existing test infrastructure problem (PreventRequestForgery not bypassed in feature tests). Fixed by disabling the middleware in TestCase. `RefreshDatabase` enabled. All 77 tests pass. (Task #5 partially addressed.)

**Original Finding:** Targeted existing tests reportedly failed with broad `419` CSRF responses and duplicate-key database errors.
