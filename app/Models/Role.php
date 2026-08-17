<?php

namespace App\Models;

use RuntimeException;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    protected $fillable = ['name', 'guard_name', 'tenant_id', 'is_system'];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::deleting(function (self $role): void {
            if ($role->is_system) {
                throw new RuntimeException("System role '{$role->name}' cannot be deleted.");
            }
        });
    }
}
