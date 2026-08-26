<?php

use App\Actions\Tenants\CreateTenant;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Spatie\QueueableAction\ActionJob;

it('creates a tenant and adds owner membership', function () {
    $user = User::factory()->create();
    $action = app(CreateTenant::class);

    $tenant = $action->execute($user, 'My New Tenant');

    expect($tenant)->toBeInstanceOf(Tenant::class)
        ->and($tenant->name)->toBe('My New Tenant')
        ->and($tenant->is_personal)->toBeFalse();

    $this->assertDatabaseHas('tenant_members', [
        'tenant_id' => $tenant->id,
        'user_id' => $user->id,
    ]);

    expect($user->fresh()->current_tenant_id)->toBe($tenant->id);
});

it('creates a personal tenant', function () {
    $user = User::factory()->create();
    $action = app(CreateTenant::class);

    $tenant = $action->execute($user, 'Personal', isPersonal: true);

    expect($tenant->is_personal)->toBeTrue();
});

it('can be dispatched on queue', function () {
    Queue::fake();

    $user = User::factory()->create();

    app(CreateTenant::class)->onQueue()->execute($user, 'Queued Tenant');

    Queue::assertPushed(ActionJob::class);
});
