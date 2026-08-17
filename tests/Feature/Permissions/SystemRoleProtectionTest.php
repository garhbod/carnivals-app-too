<?php

use App\Enums\TenantPermission;
use App\Enums\TenantRole;
use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\seed;

it('seeds 3 system roles and 7 system permissions', function () {
    seed(RolesAndPermissionsSeeder::class);

    expect(Role::count())->toBe(3)
        ->and(Permission::count())->toBe(7);

    foreach (TenantRole::cases() as $roleEnum) {
        assertDatabaseHas('roles', [
            'name' => $roleEnum->value,
            'guard_name' => 'web',
            'tenant_id' => null,
            'is_system' => true,
        ]);
    }

    foreach (TenantPermission::cases() as $permissionEnum) {
        assertDatabaseHas('permissions', [
            'name' => $permissionEnum->value,
            'guard_name' => 'web',
            'is_system' => true,
        ]);
    }
});

it('syncs permissions to roles per the enum mapping', function () {
    seed(RolesAndPermissionsSeeder::class);

    $owner = Role::where('name', TenantRole::Owner->value)->first();
    expect($owner->permissions)->toHaveCount(7);

    $admin = Role::where('name', TenantRole::Admin->value)->first();
    expect($admin->permissions)->toHaveCount(3)
        ->and($admin->hasPermissionTo(TenantPermission::UpdateTenant->value))->toBeTrue()
        ->and($admin->hasPermissionTo(TenantPermission::DeleteTenant->value))->toBeFalse();

    $member = Role::where('name', TenantRole::Member->value)->first();
    expect($member->permissions)->toHaveCount(0);
});

it('prevents deletion of system roles', function () {
    seed(RolesAndPermissionsSeeder::class);

    $owner = Role::where('name', TenantRole::Owner->value)->first();

    expect(fn () => $owner->delete())
        ->toThrow(RuntimeException::class, 'System role')
        ->and(Role::where('name', TenantRole::Owner->value)->exists())->toBeTrue();
});

it('prevents deletion of system permissions', function () {
    seed(RolesAndPermissionsSeeder::class);

    $permission = Permission::where('name', TenantPermission::UpdateTenant->value)->first();

    expect(fn () => $permission->delete())
        ->toThrow(RuntimeException::class, 'System permission')
        ->and(Permission::where('name', TenantPermission::UpdateTenant->value)->exists())->toBeTrue();
});

it('prevents removing the system flag from a system role', function () {
    seed(RolesAndPermissionsSeeder::class);

    $owner = Role::where('name', TenantRole::Owner->value)->first();

    expect(fn () => $owner->update(['is_system' => false]))
        ->toThrow(RuntimeException::class, 'Cannot remove system flag');
});

it('allows deleting non-system roles', function () {
    seed(RolesAndPermissionsSeeder::class);

    $custom = Role::create(['name' => 'viewer', 'guard_name' => 'web', 'tenant_id' => null, 'is_system' => false]);

    expect(fn () => $custom->delete())->not->toThrow(RuntimeException::class)
        ->and(Role::where('name', 'viewer')->exists())->toBeFalse();
});

it('exposes label and isSystem on enum contracts', function () {
    expect(TenantRole::Owner->label())->toBe('Owner')
        ->and(TenantRole::Owner->isSystem())->toBeTrue()
        ->and(TenantPermission::UpdateTenant->label())->toBe('Update Tenant')
        ->and(TenantPermission::UpdateTenant->isSystem())->toBeTrue();
});
