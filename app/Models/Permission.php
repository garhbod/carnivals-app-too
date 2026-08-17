<?php

namespace App\Models;

use RuntimeException;
use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    protected $fillable = ['name', 'guard_name', 'is_system'];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::deleting(function (self $permission): void {
            if ($permission->is_system) {
                throw new RuntimeException("System permission '{$permission->name}' cannot be deleted.");
            }
        });
    }
}
