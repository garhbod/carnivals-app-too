<?php

namespace App\Enums;

use App\Enums\Contracts\PermissionEnum;
use App\Enums\Contracts\RoleEnum;

enum TenantRole: string implements RoleEnum
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Member = 'member';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function isSystem(): bool
    {
        return true;
    }

    /** @return array<PermissionEnum> */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner => TenantPermission::cases(),
            self::Admin => [
                TenantPermission::UpdateTenant,
                TenantPermission::CreateInvitation,
                TenantPermission::CancelInvitation,
            ],
            self::Member => [],
        };
    }

    public function hasPermission(TenantPermission $permission): bool
    {
        return in_array($permission, $this->permissions());
    }

    /** @return array<array{value: string, label: string}> */
    public static function assignable(): array
    {
        return collect(self::cases())
            ->filter(fn (self $role) => $role !== self::Owner)
            ->map(fn (self $role) => ['value' => $role->value, 'label' => $role->label()])
            ->values()
            ->toArray();
    }
}
