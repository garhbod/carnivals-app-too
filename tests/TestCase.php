<?php

namespace Tests;

use App\Enums\TeamPermission;
use App\Enums\TeamRole;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->seedRolesAndPermissions();
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    private function seedRolesAndPermissions(): void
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
