<?php

use App\Models\User;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Stancl\Tenancy\Bootstrappers\QueueTenancyBootstrapper;

class CaptureTenantJob
{
    use Dispatchable, Queueable;

    public static ?string $capturedTenantId = null;

    public function handle(): void
    {
        self::$capturedTenantId = tenant()?->getTenantKey();
    }
}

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

test('dispatched job has tenant context when tenancy is initialized', function () {
    $user = User::factory()->create();
    $tenant = $user->currentTenant;

    // Initialize tenancy by hitting a tenant route
    $this->actingAs($user)
        ->get(route('dashboard', ['current_tenant' => $tenant->slug]));

    expect(tenancy()->initialized)->toBeTrue();

    CaptureTenantJob::$capturedTenantId = null;
    CaptureTenantJob::dispatchSync();

    expect(CaptureTenantJob::$capturedTenantId)->toBe((string) $tenant->getTenantKey());
});

test('dispatched job has no tenant context when tenancy is not initialized', function () {
    CaptureTenantJob::$capturedTenantId = 'not-null-sentinel';

    CaptureTenantJob::dispatchSync();

    expect(CaptureTenantJob::$capturedTenantId)->toBeNull();
});
