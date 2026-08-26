<?php

use App\Actions\Tenants\AcceptTenantInvitation;
use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\TenantInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Spatie\QueueableAction\ActionJob;

it('accepts an invitation and creates membership', function () {
    $owner = User::factory()->create();
    $tenant = Tenant::factory()->create();
    $tenant->addMember($owner, TenantRole::Owner);

    $invitee = User::factory()->create();
    $invitation = TenantInvitation::create([
        'tenant_id' => $tenant->id,
        'email' => $invitee->email,
        'intended_role' => TenantRole::Member,
        'invited_by' => $owner->id,
        'expires_at' => now()->addDays(3),
    ]);

    $action = app(AcceptTenantInvitation::class);
    $action->execute($invitee, $invitation);

    $this->assertDatabaseHas('tenant_members', [
        'tenant_id' => $tenant->id,
        'user_id' => $invitee->id,
    ]);

    expect($invitation->fresh()->accepted_at)->not->toBeNull()
        ->and($invitee->fresh()->current_tenant_id)->toBe($tenant->id);
});

it('can be dispatched on queue', function () {
    Queue::fake();

    $owner = User::factory()->create();
    $tenant = Tenant::factory()->create();
    $tenant->addMember($owner, TenantRole::Owner);

    $invitee = User::factory()->create();
    $invitation = TenantInvitation::create([
        'tenant_id' => $tenant->id,
        'email' => $invitee->email,
        'intended_role' => TenantRole::Admin,
        'invited_by' => $owner->id,
        'expires_at' => now()->addDays(3),
    ]);

    app(AcceptTenantInvitation::class)->onQueue()->execute($invitee, $invitation);

    Queue::assertPushed(ActionJob::class);
});
