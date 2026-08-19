---
id: doc-00001
title: 'PRD-01: Multi-Tenancy Foundation'
type: other
created_date: '2026-06-09 13:36'
updated_date: '2026-08-19 04:31'
---
# PRD: Multi-Tenancy Foundation — Tenants + stancl/tenancy (single-database mode)

> **Status Note (2026-08-15):** The implementation pivoted from `spatie/laravel-multitenancy` to `stancl/tenancy` (v3.10) in single-database mode. The `Team` model was renamed to `Tenant`. RLS has been deferred — application-level tenancy via stancl's `BelongsToTenant` trait and `InitializeTenancyByPath` middleware is the current approach. **Sections 1–7 have been rewritten** to reflect the current implementation. Sections 8–9 contain original investigation findings with resolved markers.

## 1. Executive Summary

**Problem Statement:** The Carnivals application has a mature Tenant system (many-to-many user-tenant membership with roles, invitations, switching) but no data-scoping mechanism. Any business-domain model is currently accessible to all authenticated users regardless of tenant context. There is no defence-in-depth data isolation.

**Proposed Solution:** `stancl/tenancy` (v3.10) in single-database mode provides the tenancy backbone. The `Tenant` model extends `Stancl\Tenancy\Database\Models\Tenant` with BIGINT IDs and slug-based URL resolution via `SlugPathTenantResolver` + `InitializeTenancyByPath` middleware. `TenantRole`/`TenantPermission` enums provide in-memory authorization — `spatie/laravel-permission` integration is deferred to Phase 2 when tenant-scoped business models exist. RLS is deferred — application-level tenancy is the sole enforcement layer.

**Phase 1 Success Criteria (Tenancy Plumbing — IMPLEMENTED):**

- `stancl/tenancy` resolves Tenant from URL slug via `SlugPathTenantResolver` and `InitializeTenancyByPath` middleware
- `tenant()` helper returns null-safe current tenant (null on non-tenant routes)
- `ResetTenancy` middleware clears stale tenant context between requests
- `EnsureTenantMembership` middleware enforces auth + role-based access on tenant routes
- Existing tenant features (CRUD, invitations, switching, role management) continue to pass tests (77/77)
- Current user's tenant and tenant list shared via Inertia props (`currentTenant`, `tenants`, `tenantLabels`)
- Config-driven UI labels (`config/tenancy.ui`) render tenant terminology in frontend

**Deferred to Phase 2 (when tenant-scoped business tables exist):**

- `BelongsToTenant` global scope applied on business models (stancl trait available via `Stancl\Tenancy\Database\Concerns\BelongsToTenant`; no models to scope yet)
- spatie/laravel-permission integration with teams support, roles/permissions seeded from enums (Task #9)
- `tenant_members.role` column removed; roles tracked in `model_has_roles` (Task #10)
- Current user's role and permissions shared via Inertia props (Task #9)
- 100% tenant data isolation verified by automated tests
- Tenant resolution cached lookup benchmarks (sub-2ms target)
- Every tenant-scoped query filtered by global scope
- All queued jobs and scheduled commands carry tenant context automatically
- PostgreSQL RLS policies on tenant-scoped tables (deferred — application-level scoping sufficient for Phase 1)

**Divergences from the childcare-crm PRD:**

- Tenant model is `Tenant` (not `Organisation`)
- No Filament — this is an Inertia/Vue SPA
- No Australian compliance requirements (ABN, etc.)
- Tenant roles are 3-tier (Owner, Admin, Member) managed via `TenantRole` enum (Phase 2: spatie/laravel-permission)
- Personal tenants concept exists — every user has a personal tenant created at registration
- Tenant invitations already exist with code-based acceptance
- No billing or partner/reseller layers

---

## 2. Current State Assessment

### What Exists Today

| Aspect                                                          | Status     |
| --------------------------------------------------------------- | ---------- |
| Tenant model (id, name, slug, is_personal, soft deletes)        | Mature     |
| User-Tenant many-to-many via tenant_members pivot with role     | Mature     |
| TenantRole enum (Owner, Admin, Member)                         | Mature     |
| TenantPermission enum (7 granular permissions)                  | Mature     |
| TenantPolicy with full authorization checks                     | Mature     |
| Tenant invitations (code-based, 3-day expiry, email notification) | Mature     |
| Tenant switching (URL defaults, current_tenant_id on users)     | Mature     |
| EnsureTenantMembership middleware with role enforcement         | Mature     |
| SetTenantUrlDefaults middleware (URL::defaults)                 | Mature     |
| Inertia shared props (currentTenant, tenants, tenantLabels)     | Mature     |
| Fortify auth with personal tenant creation on registration      | Mature     |
| stancl/tenancy (v3.10) in single-database mode                  | Active     |
| PostgreSQL database                                             | Configured |

### What's Missing

| Gap                                  | Detail                                                                       |
| ------------------------------------ | ---------------------------------------------------------------------------- |
| No tenant-scoped models              | Only Tenant, User, Membership, TenantInvitation exist — no business models   |
| No BelongsToTenant trait applied     | stancl trait available; no business models to apply it to yet                |
| No spatie/laravel-permission         | In-memory enum-based authorization only; DB-driven roles deferred (Task #9)  |
| No tenant-aware jobs                 | Queue jobs don't carry tenant context (stancl bootstrapper configured)       |
| No console command tenant scoping    | Artisan commands unaware of tenants                                          |
| No PostgreSQL RLS policies           | Deferred — application-level tenancy sufficient for Phase 1                  |
| No cached tenant resolution benchmarks | Sub-2ms target deferred to Phase 2                                         |

---

## 3. Technical Architecture

### Overview

```
┌──────────────────────────────────────────────────┐
│              Inertia / Vue 3 SPA                   │
│  ┌──────────────────────────────────────────────┐ │
│  │  URL: /{current_tenant}/dashboard             │ │
│  │  Inertia Props: currentTenant, tenants,       │ │
│  │                  tenantLabels, user            │ │
│  └──────────────────────────────────────────────┘ │
├──────────────────────────────────────────────────┤
│          Laravel 13 Application Layer              │
│  ┌──────────────────────────────────────────────┐ │
│  │  SetTenantUrlDefaults (URL::defaults)         │ │
│  │  EnsureTenantMembership (authZ middleware)    │ │
│  │  TenantRole / TenantPermission (enum authZ)   │ │
│  │  HasTenants trait (User model)                │ │
│  │  Membership pivot (tenant_members, role cast) │ │
│  └──────────────────────────────────────────────┘ │
├──────────────────────────────────────────────────┤
│          stancl/tenancy (tenancy lifecycle)        │
│  ┌──────────────────────────────────────────────┐ │
│  │  SlugPathTenantResolver → resolves slug       │ │
│  │  InitializeTenancyByPath middleware           │ │
│  │  ResetTenancy middleware (clears context)     │ │
│  │  BelongsToTenant global scope (available)     │ │
│  │  Queue/Filesystem bootstrappers              │ │
│  │  tenant() → null-safe current Tenant         │ │
│  └──────────────────────────────────────────────┘ │
├──────────────────────────────────────────────────┤
│         PostgreSQL (single shared database)        │
│  └──────────────────────────────────────────────┘ │
└──────────────────────────────────────────────────┘
```

### Tenancy Strategy: Single Database with Application-Level Scoping

This project uses **stancl/tenancy in single-database mode** with all tenant data in the same tables, differentiated by a `tenant_id` foreign key. Enforcement is application-level:

1. **Application Layer (Eloquent):** stancl's `BelongsToTenant` global scope (from `Stancl\Tenancy\Database\Concerns\BelongsToTenant`) is available but not yet applied — no business models exist. When applied, it automatically adds `WHERE tenant_id = ?` to all queries. The escape hatch is `withoutTenancy()` builder macro provided by stancl.

2. **No Database Layer (RLS deferred):** PostgreSQL Row-Level Security is deferred. Application-level tenancy via stancl is the sole enforcement layer. RLS will be revisited only if database-level enforcement becomes a concrete requirement.

**Configuration:** `config/tenancy.php` sets `tenant_model => App\Models\Tenant::class`, `id_generator => null` (BIGINT IDs), and bootstrappers for Filesystem and Queue. `SlugPathTenantResolver` is bound in `AppServiceProvider` to resolve the `{current_tenant}` route parameter.

### Authorization Layer: Enum-Based In-Memory Authorization

`TenantRole` and `TenantPermission` enums provide in-memory role and permission checks:

- `TenantRole` (Owner, Admin, Member) with `permissions()`, `hasPermission()`, `assignable()` methods
- `TenantPermission` (7 cases: UpdateTenant, DeleteTenant, AddMember, UpdateMember, RemoveMember, CreateInvitation, CancelInvitation)
- Roles stored on `tenant_members.role` column, cast to `TenantRole` enum via the `Membership` pivot model
- `HasTenants` trait on `User` model provides `toTenantPermissions()` and `hasTenantPermission()` methods

spatie/laravel-permission integration is deferred to Phase 2 (Task #9). When integrated, roles will be seeded from `TenantRole` enum values and permissions from `TenantPermission` enum values.

---

## 4. Data Models & Schema Changes

### Existing Tables

- `tenants` — tenant entity (BIGINT `id`, `slug` unique, `name`, `is_personal`, soft deletes)
- `tenant_members` — user-tenant pivot (BIGINT `tenant_id`, `user_id`, `role` cast to `TenantRole` enum)
- `tenant_invitations` — invitations (BIGINT `tenant_id`, code-based, 3-day expiry)
- `users` — global user table (BIGINT `current_tenant_id`)

**Note:** The `role` column on `tenant_members` will be **dropped** in Phase 2 (Task #10) once roles are tracked in `model_has_roles` via spatie/laravel-permission. Until then, it remains the source of truth for role assignment.

### spatie/laravel-permission Tables — Phase 2 (Task #9)

Not yet created. When implemented, the package will create:

| Table | Purpose |
|-------|---------|
| `roles` | Role definitions (owner, admin, member) — `tenant_id = null` (global) |
| `permissions` | Permission definitions (7 from `TenantPermission` enum) |
| `role_has_permissions` | Maps permissions to roles |
| `model_has_roles` | Assigns roles to users per tenant (`tenant_id` column) |
| `model_has_permissions` | Direct permission assignments (if needed) |

### New Migration: Add `tenant_id` to Tenant-Scoped Tables — Phase 2

As business models are created, every one MUST include:

```php
$table->ulid('id')->primary();
$table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
```

Business-domain models extend `App\Models\TenantScopedModel`, which combines `BelongsToTenant` with Laravel's `HasUlids`. Primary keys are ULIDs so clients can generate IDs for offline-first creation and one-phase sync. Infrastructure models (User, Tenant, Membership, TenantInvitation, Role, Permission) retain BIGINT because they are always server-created. This column is the foreign key that the `BelongsToTenant` global scope filters on.

### New Migration: Drop `role` from `tenant_members` — Phase 2 (Task #10)

A migration is required to drop the `role` column from `tenant_members` once roles are fully tracked in `model_has_roles`.

### Tenant Model Configuration

The `Tenant` model extends `Stancl\Tenancy\Database\Models\Tenant`:

- `getCustomColumns()` returns `['id', 'name', 'slug', 'is_personal', 'created_at', 'updated_at', 'deleted_at']` — disables stancl's default `data` column behavior
- `encodeAttributes()` / `decodeVirtualColumn()` / `getAfterListeners()` overridden to disable VirtualColumn in single-database mode
- `SoftDeletes` trait enabled
- Slug auto-generated from name on create/update; used as route key
- Relations: `members()`, `memberships()`, `invitations()`

**stancl config (`config/tenancy.php`):**

```php
'tenant_model' => \App\Models\Tenant::class,
'id_generator' => null, // BIGINT auto-increment
'bootstrappers' => [
    \Stancl\Tenancy\Bootstrappers\FilesystemTenancyBootstrapper::class,
    \Stancl\Tenancy\Bootstrappers\QueueTenancyBootstrapper::class,
],
```

**AppServiceProvider binding:**

```php
$this->app->bind(
    \Stancl\Tenancy\Resolvers\PathTenantResolver::class,
    \App\Multitenancy\SlugPathTenantResolver::class
);
\Stancl\Tenancy\Database\Concerns\BelongsToTenant::$tenantIdColumn = 'tenant_id';
```

---

## 5. Implementation Plan

### Phase 1: Core Tenancy — IMPLEMENTED ✅

**Goal:** stancl/tenancy resolves Tenant from the URL slug and makes it the current tenant. No data models are scoped yet — this is pure tenancy plumbing.

#### 1.1 — Tenant Model

`App\Models\Tenant` extends `Stancl\Tenancy\Database\Models\Tenant`:

- `getCustomColumns()` override to list all real columns (disables `data` column queries)
- `encodeAttributes()` / `decodeVirtualColumn()` / `getAfterListeners()` overrides to disable VirtualColumn in single-database mode
- `SoftDeletes` trait
- Slug auto-generation from name, used as route key
- Relations: `members()`, `memberships()`, `invitations()`

#### 1.2 — SlugPathTenantResolver

`App\Multitenancy\SlugPathTenantResolver` extends `Stancl\Tenancy\Resolvers\PathTenantResolver`:

- Resolves tenant from `{current_tenant}` route parameter (slug)
- Returns `Tenant::where('slug', $slug)->firstOrFail()`
- For non-tenant routes, returns `null` (tenancy not initialized)

#### 1.3 — Middleware Stack

- **`InitializeTenancyByPath`** (stancl): Initializes tenancy using the resolved tenant
- **`ResetTenancy`**: Calls `tenancy()->end()` at request start to clear stale context
- **`EnsureTenantMembership`**: Checks auth + tenant membership + optional minimum role; auto-switches `current_tenant_id` on the user

#### 1.4 — Route Wiring

Routes prefixed with `{current_tenant}` use middleware chain: `auth`, `verified`, `tenancy`, `EnsureTenantMembership`.

#### 1.5 — Team → Tenant Rename

Full rename: `Team` → `Tenant`, `team_members` → `tenant_members`, `team_invitations` → `tenant_invitations`, `current_team_id` → `current_tenant_id`, `TeamRole` → `TenantRole`, `TeamPermission` → `TenantPermission`, `TeamPolicy` → `TenantPolicy`, `HasTeams` → `HasTenants`, `EnsureTeamMembership` → `EnsureTenantMembership`, `SetTeamUrlDefaults` → `SetTenantUrlDefaults`. All tests in `tests/Feature/Tenants/` (4 test files, 77/77 passing).

#### 1.6 — Config-Driven UI Labels

`config/tenancy.ui` provides singular/plural/possessive labels for frontend rendering.

---

### Phase 2: BelongsToTenant Global Scope — READY FOR BUSINESS MODELS

**Goal:** Every tenant-scoped model automatically adds `WHERE tenant_id = ?` to all queries.

stancl's `BelongsToTenant` trait (`Stancl\Tenancy\Database\Concerns\BelongsToTenant`) is available and configured (`$tenantIdColumn = 'tenant_id'`). Apply `use BelongsToTenant` to business models when they arrive. Escape hatch: `withoutTenancy()` builder macro.

**Convention established:** Future business-domain models extend `App\Models\TenantScopedModel` and use ULID primary keys with BIGINT foreign keys to infrastructure tables. No business models exist yet.

---

### Phase 2.5: spatie/laravel-permission Integration ⏳ NOT STARTED (Task #9)

**Goal:** Replace `TenantRole`/`TenantPermission` enum-based authorization with DB-driven roles and permissions via `spatie/laravel-permission`.

- Install `spatie/laravel-permission`, configure `'teams' => true`, `'team_foreign_key' => 'tenant_id'`
- Publish and modify migration for BIGINT columns to match existing schema
- Create `RolesAndPermissionsSeeder` — seed 3 roles (Owner, Admin, Member) and 7 permissions from existing `TenantPermission` enum values
- Migration to drop `role` column from `tenant_members` (Task #10)
- Add `HasRoles` trait to `User` model
- Update `HasTenants` trait: rewrite `tenantRole()`, `hasTenantPermission()`, `ownedTenants()` to use laravel-permission methods
- Update `TenantPolicy` to use `$user->hasPermissionTo(TenantPermission::X, $tenant)`
- Update `Membership` pivot model: remove `role` cast
- Update `Tenant` model: remove `->withPivot(['role'])` from `members()`, rewrite `owner()` to query via `model_has_roles`

---

### Phase 3: PostgreSQL Row-Level Security — DEFERRED

**Goal:** Database-level enforcement prevents cross-tenant data access.

Deferred entirely. Application-level tenancy via stancl/tenancy is the current approach. RLS will be revisited only if database-level enforcement becomes a concrete requirement. When revisited:

- Session variable `app.current_tenant_id` set via custom switch task
- RLS policies use `::bigint` cast (matching BIGINT primary keys)
- `current_setting('app.current_tenant_id', true)` for safe missing-variable handling

---

### Phase: Frontend Permission Props — DEFERRED (Task #9)

**Goal:** Share the current user's role and permissions for the active tenant via Inertia.

- Update `HandleInertiaRequests` to share `currentTenantRole` and `currentTenantPermissions` via Inertia shared props
- Update or replace the permissions data class to use laravel-permission checks instead of enum-based `hasTenantPermission()` calls
- Blocked on spatie/laravel-permission integration (Task #9)

---

## 6. Testing Strategy

### Tenant Isolation Tests — Phase 2 (requires business models)

```php
test('users in tenant A cannot see tenant B data', function () {
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();
    $user = User::factory()->create();

    $tenantA->members()->attach($user, ['role' => TenantRole::Owner->value]);
    $tenantB->members()->attach(User::factory()->create(), ['role' => TenantRole::Owner->value]);

    tenancy()->initialize($tenantA);

    // Business model queries would be scoped by BelongsToTenant
    $widgets = Widget::all();
    expect($widgets)->toHaveCount(1);
    expect($widgets->first()->tenant_id)->toEqual($tenantA->id);
});
```

### RLS Verification Tests — DEFERRED

RLS has been deferred. These tests will be written when RLS is implemented. The SQL template must use `::bigint` cast:

```sql
USING (tenant_id = current_setting('app.current_tenant_id')::bigint)
WITH CHECK (tenant_id = current_setting('app.current_tenant_id')::bigint)
```

### laravel-permission Tests — Phase 2 (Task #9)

- **Role/permission seeding verification:** After `RolesAndPermissionsSeeder` runs, verify that `Role::count() === 3` and `Permission::count() === 7`
- **Per-tenant role assignment:** Assign a role to a user within a tenant context and verify it only applies to that tenant
- **Per-tenant permission check:** Verify `$user->hasPermissionTo(TenantPermission::UpdateTenant, $tenant)` returns `true` for the assigned tenant and `false` for another tenant
- **Cross-tenant isolation:** A user with `Owner` role on Tenant A does not have permissions on Tenant B

### BelongsToTenant Test Updates — Phase 2

When `BelongsToTenant` is applied to business models, write tests verifying:
- Global scope filters by current tenant
- `withoutTenancy()` bypasses the scope for cross-tenant operations
- Unauthenticated flows are unaffected (stancl's `BelongsToTenant` checks `tenancy()->initialized`)

### Regression Tests

- All `tests/Feature/Tenants/*` tests continue to pass (4 test files, 77/77 tests)
- Tenant creation, invitation, switching, role management remain unchanged
- `TenantResolutionTest` verifies null-safe behavior across tenant routes, non-tenant routes, and sequential requests

---

## 7. Risks & Mitigations

| Risk                                                               | Impact | Mitigation                                                                                                              |
| ------------------------------------------------------------------ | ------ | ----------------------------------------------------------------------------------------------------------------------- |
| `BelongsToTenant` scope breaks unauthenticated flows               | High   | stancl's scope checks `tenancy()->initialized`; `ResetTenancy` clears context. `TenantResolutionTest` covers null-safe paths. |
| `tenant()` returns stale context between requests in tests         | Medium | `ResetTenancy` middleware clears stale context at request start. Tests must call `tenancy()->end()` in teardown.        |
| spatie/laravel-permission team context sync (Phase 2)              | High   | Deferred to Task #9. When implemented, single switch task sets both tenant context and permissions team ID.             |
| stancl VirtualColumn `data` column issue in single-DB mode         | Medium | Mitigated by overriding `encodeAttributes()`, `decodeVirtualColumn()`, `getAfterListeners()` on Tenant model.          |
| Existing tests break due to tenant requirement                     | Medium | Tests set up proper tenant context via `tenancy()->initialize()`. Non-tenant routes don't require tenancy.              |
| Performance of role/permission queries (Phase 2)                   | Medium | laravel-permission caches per request; stancl queue bootstrapper handles cross-request context.                         |

---

## 8. Implementation Findings & Corrections

The following corrections were identified during implementation of this PRD.

### 8.1 — Team ID Column Type is BIGINT, Not ULID ✅ RESOLVED

**Resolved (2026-08-14):** All tables use BIGINT auto-increment IDs. stancl/tenancy's `id_generator` config is set to `null` to preserve BIGINT keys. The `Tenant` model's `getCustomColumns()` override ensures stancl doesn't attempt UUID generation or `data` column queries.

**Original Finding:** The PRD assumed `tenants.id` uses ULID (UUID-like) based on the plan's description. The actual schema uses `$table->id()` which creates a **BIGSERIAL/BIGINT** auto-incrementing primary key. All foreign key references (`tenant_members.tenant_id`, `tenant_members.user_id`, `tenant_invitations.tenant_id`, `users.current_tenant_id`) are also BIGINT.

**Impact:** The RLS policy template (when implemented) must use `::bigint` cast, not `::uuid`:

```sql
USING (tenant_id = current_setting('app.current_tenant_id')::bigint)
WITH CHECK (tenant_id = current_setting('app.current_tenant_id')::bigint)
```

### 8.2 — TenantRequiredException is N/A

**Finding:** `app/Exceptions/TenantRequiredException.php` was created during the spatie/laravel-multitenancy implementation plan but was deleted during the team→tenant rename. The current stancl-based implementation uses `tenancy()->initialized` checks and `ResetTenancy` middleware instead. No exception class is needed — stancl's `BelongsToTenant` scope silently returns unfiltered when tenancy is not initialized.

**Status:** N/A (file deleted during rename; behavior replaced by stancl defaults).

### 8.3 — SetSessionTeamId SQL Parameterization is N/A

**Finding:** The `SetSessionTeamId` switch task was part of the spatie/laravel-multitenancy + RLS architecture. It was deleted during the pivot to stancl/tenancy. RLS has been deferred entirely.

**Status:** N/A (file deleted; RLS deferred).

### 8.4 — ID Strategy for Business-Domain Models ✅ RESOLVED

**Resolved (2026-08-19):** Existing infrastructure tables retain BIGINT auto-incrementing primary keys. Future business-domain tables use ULID primary keys and extend `App\Models\TenantScopedModel`, combining stancl's tenant scope with Laravel's `HasUlids`. Client-provided ULIDs pass through unchanged, enabling offline creation and one-phase sync. Foreign keys to infrastructure tables remain BIGINT; foreign keys between business-domain tables use ULIDs.

The `TenantScopedModelTest` verifies ULID generation, client-provided IDs, tenant auto-fill, tenant isolation, and the `withoutTenancy()` escape hatch.

---

## 9. Review Findings Requiring Follow-Up

The following findings were identified during follow-up review of the uncommitted multitenancy implementation against this PRD. They should be resolved before this PRD is considered fully delivered.

### 9.1 — Current Tenant Lookup Must Be Null-Safe ✅ RESOLVED

**Resolved (2026-08-14):** stancl's `tenant()` helper returns null when tenancy is not initialized. `ResetTenancy` middleware clears stale context at request start. `TenantResolutionTest` verifies null-safe behavior across tenant routes, non-tenant routes, and sequential requests. (Task #1 closed.)

**Original Finding:** `BelongsToTeam` reads the current tenant with `app('currentTenant')`. In the current implementation, that can throw `BindingResolutionException` when no tenant is current, instead of returning `null`.

### 9.2 — RLS Policy Template Still Uses UUID Casts ✅ RESOLVED

**Resolved (2026-08-14):** RLS has been deferred. The project uses stancl/tenancy's application-level tenancy instead of PostgreSQL Row-Level Security. The RLS migration and related tasks (#3, #7) are closed. When RLS is revisited in the future, the cast must be `::bigint` to match the BIGINT primary keys.

**Original Finding:** The RLS migration still casts `current_setting('app.current_team_id')` to `uuid`, even though `teams.id` and all current `team_id` references are BIGINT.

### 9.3 — ID Strategy Decision ✅ RESOLVED

**Resolved (2026-08-19):** BIGINT remains the correct strategy for existing infrastructure models, which are always server-created. ULID is the standard for future business-domain models because offline-first creation requires client-generated IDs, stable parent-child references before sync, and idempotent retries. The decision accounts for route binding, existing foreign keys, factories, tests, and future API payloads.

### 9.4 — Success Criteria Overstate Phase 1 Deliverability ✅ RESOLVED

**Resolved (2026-08-14):** Success criteria have been split into Phase 1 (implemented) and Phase 2 (deferred). Phase 1 covers tenancy plumbing only. Phase 2 covers business table scoping, spatie integration, RLS, and performance benchmarks.

**Original Finding:** The PRD currently claims 100% tenant isolation, RLS on all tenant-scoped tables, universal queue/scheduler tenant context, and sub-2ms cached tenant resolution.

### 9.5 — RLS Bypass and No-Tenant Behavior ✅ RESOLVED

**Resolved (2026-08-14):** RLS has been deferred entirely. Application-level tenancy via stancl/tenancy is the current approach. Tasks #3 and #7 (RLS-related) are closed. Revisit RLS if a concrete requirement for database-level enforcement emerges.

**Original Finding:** RLS bypass via a PostgreSQL `super_admin` role is intentionally not implemented.

### 9.6 — Regression Evidence Is Not Yet Stable ✅ RESOLVED

**Resolved (2026-08-14):** The 419 CSRF issue was a pre-existing test infrastructure problem (PreventRequestForgery not bypassed in feature tests). Fixed by disabling the middleware in TestCase. `RefreshDatabase` enabled. All 77 tests pass. (Task #5 partially addressed.)

**Original Finding:** Targeted existing tests reportedly failed with broad `419` CSRF responses and duplicate-key database errors.
