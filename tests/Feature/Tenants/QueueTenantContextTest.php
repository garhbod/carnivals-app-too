<?php

use App\Models\User;
use Stancl\Tenancy\Bootstrappers\QueueTenancyBootstrapper;

test('QueueTenancyBootstrapper is configured in tenancy bootstrappers', function () {
    $bootstrappers = config('tenancy.bootstrappers');

    expect($bootstrappers)->toContain(QueueTenancyBootstrapper::class);
});

test('QueueTenancyBootstrapper getPayload returns tenant_id when tenancy initialized', function () {
    $user = User::factory()->create();
    $tenant = $user->currentTenant;

    // Initialize tenancy by hitting a tenant route
    $this
        ->actingAs($user)
        ->get(route('dashboard', ['current_tenant' => $tenant->slug]));

    expect(tenancy()->initialized)->toBeTrue();

    // Resolve bootstrapper from container and call getPayload directly
    $bootstrapper = app(QueueTenancyBootstrapper::class);
    $payload = $bootstrapper->getPayload(config('queue.default'));

    expect($payload)->toHaveKey('tenant_id');
    expect($payload['tenant_id'])->toBe($tenant->getTenantKey());
});

test('QueueTenancyBootstrapper getPayload returns empty when tenancy not initialized', function () {
    $bootstrapper = app(QueueTenancyBootstrapper::class);
    $payload = $bootstrapper->getPayload(config('queue.default'));

    expect($payload)->toBe([]);
});
