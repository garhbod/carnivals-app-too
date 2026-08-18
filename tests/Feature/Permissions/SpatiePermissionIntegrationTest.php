<?php

use App\Enums\TenantPermission;
use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;

it('user with owner role has all tenant permissions', function () {
    $user = User::factory()->create();
    $tenant = Tenant::factory()->create();

    $tenant->addMember($user, TenantRole::Owner);

    setPermissionsTeamId($tenant->id);

    foreach (TenantPermission::cases() as $permission) {
        expect($user->hasPermissionTo($permission->value))->toBeTrue();
    }
});

it('user with admin role has only 3 permissions', function () {
    $user = User::factory()->create();
    $tenant = Tenant::factory()->create();

    $tenant->addMember($user, TenantRole::Admin);

    setPermissionsTeamId($tenant->id);

    expect($user->hasPermissionTo(TenantPermission::UpdateTenant->value))->toBeTrue()
        ->and($user->hasPermissionTo(TenantPermission::CreateInvitation->value))->toBeTrue()
        ->and($user->hasPermissionTo(TenantPermission::CancelInvitation->value))->toBeTrue()
        ->and($user->hasPermissionTo(TenantPermission::DeleteTenant->value))->toBeFalse()
        ->and($user->hasPermissionTo(TenantPermission::AddMember->value))->toBeFalse()
        ->and($user->hasPermissionTo(TenantPermission::UpdateMember->value))->toBeFalse()
        ->and($user->hasPermissionTo(TenantPermission::RemoveMember->value))->toBeFalse();
});

it('user with member role has no permissions', function () {
    $user = User::factory()->create();
    $tenant = Tenant::factory()->create();

    $tenant->addMember($user, TenantRole::Member);

    setPermissionsTeamId($tenant->id);

    foreach (TenantPermission::cases() as $permission) {
        expect($user->hasPermissionTo($permission->value))->toBeFalse();
    }
});

it('permissions are tenant-scoped', function () {
    $user = User::factory()->create();
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $tenantA->addMember($user, TenantRole::Owner);
    $tenantB->addMember($user, TenantRole::Member);

    setPermissionsTeamId($tenantA->id);
    expect($user->hasPermissionTo(TenantPermission::UpdateTenant->value))->toBeTrue();

    // Clear spatie's cached roles before switching team context
    $user->unsetRelation('roles');
    setPermissionsTeamId($tenantB->id);
    expect($user->hasPermissionTo(TenantPermission::UpdateTenant->value))->toBeFalse();
});

it('syncRoles changes user role for current tenant only', function () {
    $user = User::factory()->create();
    $tenantA = Tenant::factory()->create();
    $tenantB = Tenant::factory()->create();

    $tenantA->addMember($user, TenantRole::Owner);
    $tenantB->addMember($user, TenantRole::Owner);

    setPermissionsTeamId($tenantA->id);
    $user->syncRoles(TenantRole::Member->value);

    // User now has Member in A
    expect($user->fresh()->tenantRole($tenantA))->toBe(TenantRole::Member);

    // User still has Owner in B
    expect($user->fresh()->tenantRole($tenantB))->toBe(TenantRole::Owner);
});

it('TenantPolicy delegates to spatie permissions', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $tenant = Tenant::factory()->create();

    $tenant->addMember($owner, TenantRole::Owner);
    $tenant->addMember($member, TenantRole::Member);

    // Owner can update the tenant
    $this->actingAs($owner)
        ->patch(route('tenants.update', $tenant), ['name' => 'Updated'])
        ->assertRedirect();

    // Member cannot update the tenant (refresh slug after owner's update)
    $this->actingAs($member)
        ->patch(route('tenants.update', $tenant->fresh()), ['name' => 'Hacked'])
        ->assertForbidden();
});

it('removeMember removes spatie roles', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $tenant = Tenant::factory()->create();

    $tenant->addMember($owner, TenantRole::Owner);
    $tenant->addMember($member, TenantRole::Member);

    setPermissionsTeamId($tenant->id);

    // Confirm member has a spatie role
    expect($member->roles()->count())->toBe(1);

    // Remove via controller action
    $this->actingAs($owner)
        ->delete(route('tenants.members.destroy', [$tenant, $member]))
        ->assertRedirect();

    // Spatie role entry removed
    expect($member->fresh()->roles()->count())->toBe(0);
});
