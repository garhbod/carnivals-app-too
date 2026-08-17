<?php

namespace App\Enums;

use App\Enums\Contracts\PermissionEnum;

enum TenantPermission: string implements PermissionEnum
{
    case UpdateTenant = 'tenant:update';
    case DeleteTenant = 'tenant:delete';

    case AddMember = 'member:add';
    case UpdateMember = 'member:update';
    case RemoveMember = 'member:remove';

    case CreateInvitation = 'invitation:create';
    case CancelInvitation = 'invitation:cancel';

    public function label(): string
    {
        return match ($this) {
            self::UpdateTenant => 'Update Tenant',
            self::DeleteTenant => 'Delete Tenant',
            self::AddMember => 'Add Member',
            self::UpdateMember => 'Update Member',
            self::RemoveMember => 'Remove Member',
            self::CreateInvitation => 'Create Invitation',
            self::CancelInvitation => 'Cancel Invitation',
        };
    }

    public function isSystem(): bool
    {
        return true;
    }
}
