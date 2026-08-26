<?php

use App\Actions\Tenants\CreateTenantInvitation;
use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\Tenants\TenantInvitation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Queue;
use Spatie\QueueableAction\ActionJob;

it('creates an invitation and sends notification', function () {
    Notification::fake();

    $owner = User::factory()->create();
    $tenant = Tenant::factory()->create();
    $tenant->addMember($owner, TenantRole::Owner);

    $action = app(CreateTenantInvitation::class);
    $invitation = $action->execute($tenant, 'new@example.com', TenantRole::Member, $owner->id);

    expect($invitation->email)->toBe('new@example.com')
        ->and($invitation->intended_role)->toEqual(TenantRole::Member)
        ->and($invitation->invited_by)->toBe($owner->id)
        ->and($invitation->expires_at)->toBeInstanceOf(CarbonImmutable::class);

    $this->assertDatabaseHas('tenant_invitations', [
        'tenant_id' => $tenant->id,
        'email' => 'new@example.com',
    ]);

    Notification::assertSentTimes(TenantInvitation::class, 1);
});

it('can be dispatched on queue', function () {
    Notification::fake();
    Queue::fake();

    $owner = User::factory()->create();
    $tenant = Tenant::factory()->create();
    $tenant->addMember($owner, TenantRole::Owner);

    app(CreateTenantInvitation::class)->onQueue()->execute(
        $tenant,
        'queued@example.com',
        TenantRole::Admin,
        $owner->id,
    );

    Queue::assertPushed(ActionJob::class);
});
