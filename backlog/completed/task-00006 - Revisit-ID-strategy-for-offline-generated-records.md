---
id: TASK-00006
title: Revisit ID strategy for offline-generated records
status: Done
assignee:
  - Main
created_date: '2026-06-09 14:20'
updated_date: '2026-08-19 04:36'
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
## Offline/Client-Side ID Generation Requirements

A future offline-first mobile app requires client-generated IDs for business-domain records. Offline-created records need stable IDs before server sync; related records must reference each other locally before sync (for example, an Event references a Carnival); and retries must be idempotent, using the client-generated ID as the deduplication key.

## Comparison

| Aspect | BIGINT + Public UUID (Dual-ID) | ULID Primary Key |
|--------|-------------------------------|------------------|
| Offline creation | Fails: client cannot know server-assigned BIGINT foreign keys for related records | Works: client generates ULIDs and sets foreign keys locally |
| Sync complexity | Two-phase: create parent, receive server ID, then create children | One-phase: send records with client-generated ULIDs |
| Index locality | BIGINT is sequential, but a separate UUID index is random | ULIDs are time-ordered and B-tree friendly |
| Storage | 8-byte BIGINT plus 16-byte UUID per row, excluding indexes | 16-byte binary ULID or 26-character string representation |
| Laravel support | Requires custom dual-ID generation and mapping | Built-in HasUlids and HasUniqueStringIds support |
| Existing impact | Requires adding public-ID columns and mapping all payloads | No changes to existing infrastructure tables |

## Impact Assessment

- **Route model binding:** Laravel's HasUniqueStringIds validates ULID format and resolves the primary key without custom binding code. Existing infrastructure models continue using their current slug/code route keys.
- **Existing foreign keys:** No changes. Business-model references to infrastructure tables (such as tenant_id and user_id) remain BIGINT. Foreign keys between business models use ULIDs. Spatie's model_has_roles.model_id remains an unsigned BIGINT because it references BIGINT User IDs.
- **Factories:** Future business-model factories omit the primary key and let HasUlids generate it; client-provided IDs can be supplied explicitly for offline-sync fixtures. Existing factories remain unchanged.
- **Tests:** Model-level tenancy tests initialize context with tenancy()->initialize(tenant) and use RefreshDatabase; HTTP tests continue to use the existing tenancy middleware. TenantScopedModelTest verifies the composition end-to-end.
- **API payloads:** When an API layer is added, ULIDs are the public identifiers, so numeric IDs are not exposed and no dual-ID serialization or server-ID mapping is needed.

## Decision

Use ULID primary keys for all future business-domain models. Existing infrastructure models (User, Tenant, Membership, TenantInvitation, Role, Permission) retain BIGINT because they are always server-created. Future business models extend App\Models\TenantScopedModel, which combines stancl's BelongsToTenant with Laravel's HasUlids.

## Implementation Evidence

app/Models/TenantScopedModel.php and tests/Feature/Tenants/TenantScopedModelTest.php establish and verify the convention: ULID auto-generation, client-provided ULID passthrough, tenant auto-fill, current-tenant filtering, withoutTenancy escape hatch, and cross-tenant isolation.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 Offline/client-side ID generation requirements documented: offline-first mobile requires client-generated ULIDs for one-phase sync.
- [x] #2 Evaluation compares BIGINT plus public UUID (fails for offline related records) against ULID primary keys (works); ULID chosen.
- [x] #3 Impacts assessed: route binding, foreign keys, factories, tests, and API payloads; infrastructure FKs remain BIGINT and business-model FKs use ULIDs.
- [x] #4 TenantScopedModel base class and inline test model prove the ULID plus tenant-scope pattern works.
<!-- AC:END -->

## Implementation Plan

<!-- SECTION:PLAN:BEGIN -->
1. Add app/Models/TenantScopedModel.php composing BelongsToTenant and HasUlids.
2. Generate tests/Feature/Tenants/TenantScopedModelTest.php and verify ULID generation, client-provided IDs, tenant scoping, withoutTenancy escape hatch, tenant auto-fill, and cross-tenant isolation.
3. Replace the task description with the offline/client ID requirements, BIGINT+public UUID versus ULID comparison, and impact assessment.
4. Update doc-00001 migration guidance and section 8.4 with the resolved ULID convention.
5. Add and check acceptance criteria, record final summary, set Done, and complete TASK-00006 through Backlog MCP.
<!-- SECTION:PLAN:END -->

## Implementation Notes

<!-- SECTION:NOTES:BEGIN -->
Added TenantScopedModel combining BelongsToTenant and HasUlids for future business-domain models.

TenantScopedModelTest passes 6 tests and 13 assertions, covering generated and client-provided ULIDs, tenant scoping, tenant auto-fill, withoutTenancy, and tenant switching.

Updated doc-00001 migration guidance and resolved ID strategy findings. Existing infrastructure remains BIGINT; future business models use ULID primary keys.

Formatting passed with vendor/bin/pint --dirty --format agent. Tenant regression: 14 passed; permission suite: 14 passed; full suite: 107 passed and 310 assertions.
<!-- SECTION:NOTES:END -->

## Final Summary

<!-- SECTION:FINAL_SUMMARY:BEGIN -->
Implemented the offline-first ID strategy decision. Future business-domain models now extend app/Models/TenantScopedModel.php, composing stancl BelongsToTenant with Laravel HasUlids. Added TenantScopedModelTest covering ULID auto-generation, client-provided ID passthrough, tenant auto-fill, scoped queries, withoutTenancy, and cross-tenant switching.

Updated TASK-00006 with the offline/client ID requirements, BIGINT-plus-public-UUID versus ULID comparison, and impacts across route binding, foreign keys, factories, tests, and API payloads. Updated doc-00001 with the ULID migration convention and resolved strategy findings. Existing infrastructure models and foreign keys remain BIGINT.

Verification: Pint passed; TenantScopedModelTest 6 passed (13 assertions); tenant regression 14 passed (61 assertions); permission suite 14 passed (61 assertions); full suite 107 passed (310 assertions).
<!-- SECTION:FINAL_SUMMARY:END -->
