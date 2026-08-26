<?php

namespace App\Actions\Tenants;

use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use Spatie\QueueableAction\QueueableAction;

class UpdateTenantMemberRole
{
    use QueueableAction;

    public function execute(Tenant $tenant, User $user, TenantRole $role): void
    {
        $tenant->memberships()
            ->where('user_id', $user->id)
            ->firstOrFail();

        setPermissionsTeamId($tenant->id);
        $user->syncRoles($role->value);
    }
}
