<?php

namespace Database\Seeders;

use App\Enums\Contracts\PermissionEnum;
use App\Enums\TenantPermission;
use App\Enums\TenantRole;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Clear the permission cache before seeding so stale cached entries
        // don't interfere with fresh role/permission creation.
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions first (roles reference them).
        foreach (TenantPermission::cases() as $permissionEnum) {
            Permission::firstOrCreate(
                ['name' => $permissionEnum->value, 'guard_name' => 'web'],
                ['is_system' => $permissionEnum->isSystem()],
            );
        }

        // Create roles and sync permissions.
        foreach (TenantRole::cases() as $roleEnum) {
            $role = Role::firstOrCreate(
                ['name' => $roleEnum->value, 'guard_name' => 'web', 'tenant_id' => null],
                ['is_system' => $roleEnum->isSystem()],
            );

            $permissionNames = array_map(
                fn (PermissionEnum $p) => $p->value,
                $roleEnum->permissions(),
            );

            $role->syncPermissions($permissionNames);
        }

        // Clear the cache again after seeding so the newly created roles and
        // permissions are reflected on the next permission check.
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
