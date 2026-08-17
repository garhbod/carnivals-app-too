<?php

namespace App\Providers;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class PermissionProtectionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register deletion-audit listeners early (before model boot) so they
        // fire before the model's hard guard throws.
        Event::listen('eloquent.deleting: '.Role::class, function (Role $role): void {
            if ($role->is_system) {
                Log::warning('Blocked deletion attempt for system role.', [
                    'role' => $role->name,
                    'user_id' => auth()->id(),
                ]);
            }
        });

        Event::listen('eloquent.deleting: '.Permission::class, function (Permission $permission): void {
            if ($permission->is_system) {
                Log::warning('Blocked deletion attempt for system permission.', [
                    'permission' => $permission->name,
                    'user_id' => auth()->id(),
                ]);
            }
        });
    }

    public function boot(): void
    {
        // Prevent un-flagging system entities (the flag is immutable once set).
        Role::updating(function (Role $role): void {
            if ($role->isDirty('is_system') && $role->getOriginal('is_system') && ! $role->is_system) {
                throw new RuntimeException("Cannot remove system flag from role '{$role->name}'.");
            }
        });

        Permission::updating(function (Permission $permission): void {
            if ($permission->isDirty('is_system') && $permission->getOriginal('is_system') && ! $permission->is_system) {
                throw new RuntimeException("Cannot remove system flag from permission '{$permission->name}'.");
            }
        });
    }
}
