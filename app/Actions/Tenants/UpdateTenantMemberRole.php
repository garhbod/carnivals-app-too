<?php

namespace App\Actions\Tenants;

use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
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

        $previousRole = $user->roles()->first()?->name;

        if ($previousRole === $role->value) {
            return;
        }

        DB::transaction(function () use ($tenant, $user, $role, $previousRole) {
            $user->syncRoles($role->value);

            activity('membership')
                ->performedOn($tenant)
                ->withProperties([
                    'target_user_id' => $user->id,
                    'old' => ['role' => $previousRole],
                    'attributes' => ['role' => $role->value],
                ])
                ->event('role_changed')
                ->log('Updated member role');
        });
    }
}
