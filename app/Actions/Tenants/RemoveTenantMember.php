<?php

namespace App\Actions\Tenants;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\QueueableAction\QueueableAction;

class RemoveTenantMember
{
    use QueueableAction;

    public function execute(Tenant $tenant, User $user): void
    {
        $tenant->memberships()
            ->where('user_id', $user->id)
            ->firstOrFail();

        DB::transaction(function () use ($tenant, $user) {
            setPermissionsTeamId($tenant->id);
            $removedRoles = $user->roles()->pluck('name')->toArray();

            activity('membership')
                ->performedOn($tenant)
                ->withProperties([
                    'target_user_id' => $user->id,
                    'roles' => $removedRoles,
                ])
                ->event('member_removed')
                ->log('Removed member from tenant');

            $tenant->memberships()
                ->where('user_id', $user->id)
                ->delete();

            foreach ($removedRoles as $role) {
                $user->removeRole($role);
            }

            if ($user->isCurrentTenant($tenant)) {
                $user->switchTenant($user->personalTenant());
            }
        });
    }
}
