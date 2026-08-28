<?php

namespace App\Actions\Tenants;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\QueueableAction\QueueableAction;

class DeleteTenant
{
    use QueueableAction;

    public function execute(User $user, Tenant $tenant): void
    {
        DB::transaction(function () use ($user, $tenant) {
            User::where('current_tenant_id', $tenant->id)
                ->where('id', '!=', $user->id)
                ->each(fn (User $affectedUser) => $affectedUser->switchTenant($affectedUser->personalTenant()));

            $memberCount = $tenant->memberships()->count();
            $invitationCount = $tenant->invitations()->count();

            activity('tenants')
                ->performedOn($tenant)
                ->causedBy($user)
                ->withProperties([
                    'member_count' => $memberCount,
                    'invitation_count' => $invitationCount,
                ])
                ->event('tenant_deleted')
                ->log('Deleted tenant and removed all members');

            $tenant->invitations()->delete();
            $tenant->memberships()->delete();
            DB::table('model_has_roles')
                ->where('tenant_id', $tenant->id)
                ->delete();
            $tenant->delete();
        });
    }
}
