<?php

namespace App\Actions\Tenants;

use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\TenantInvitation;
use App\Notifications\Tenants\TenantInvitation as TenantInvitationNotification;
use Illuminate\Support\Facades\Notification;
use Spatie\QueueableAction\QueueableAction;

class CreateTenantInvitation
{
    use QueueableAction;

    public function execute(Tenant $tenant, string $email, TenantRole $role, int $invitedBy): TenantInvitation
    {
        $invitation = $tenant->invitations()->create([
            'email' => $email,
            'intended_role' => $role,
            'invited_by' => $invitedBy,
            'expires_at' => now()->addDays(3),
        ]);

        Notification::route('mail', $invitation->email)
            ->notify(new TenantInvitationNotification($invitation));

        return $invitation;
    }
}
