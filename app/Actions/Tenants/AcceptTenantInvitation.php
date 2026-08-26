<?php

namespace App\Actions\Tenants;

use App\Models\TenantInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\QueueableAction\QueueableAction;

class AcceptTenantInvitation
{
    use QueueableAction;

    public function execute(User $user, TenantInvitation $invitation): void
    {
        DB::transaction(function () use ($user, $invitation) {
            $tenant = $invitation->tenant;

            $tenant->memberships()->firstOrCreate(
                ['user_id' => $user->id],
            );

            setPermissionsTeamId($tenant->id);
            $user->syncRoles($invitation->intended_role->value);

            $invitation->update(['accepted_at' => now()]);

            $user->switchTenant($tenant);
        });
    }
}
