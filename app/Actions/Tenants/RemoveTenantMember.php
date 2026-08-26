<?php

namespace App\Actions\Tenants;

use App\Models\Tenant;
use App\Models\User;
use Spatie\QueueableAction\QueueableAction;

class RemoveTenantMember
{
    use QueueableAction;

    public function execute(Tenant $tenant, User $user): void
    {
        $tenant->memberships()
            ->where('user_id', $user->id)
            ->delete();

        setPermissionsTeamId($tenant->id);
        $user->roles()->get()->each(fn ($role) => $user->removeRole($role));

        if ($user->isCurrentTenant($tenant)) {
            $user->switchTenant($user->personalTenant());
        }
    }
}
