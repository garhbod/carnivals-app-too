<?php

namespace Database\Seeders;

use App\Enums\TeamPermission;
use App\Enums\TeamRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Seed the roles and permissions for team authorization.
     *
     * Roles are global (team_id = null). Per-team role assignment
     * happens in model_has_roles via the team foreign key.
     */
    public function run(): void
    {
        Permission::unguard(true);

        try {
            foreach (TeamPermission::cases() as $permission) {
                Permission::firstOrCreate([
                    'name' => $permission->value,
                    'guard_name' => 'web',
                ]);
            }
        } finally {
            Permission::unguard(false);
        }

        foreach (TeamRole::cases() as $teamRole) {
            $role = Role::firstOrCreate([
                'name' => $teamRole->value,
                'guard_name' => 'web',
            ]);

            $permissions = collect($teamRole->permissions())
                ->map(fn (TeamPermission $perm) => $perm->value)
                ->all();

            $role->syncPermissions($permissions);
        }
    }
}
