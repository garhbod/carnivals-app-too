<?php

use App\Models\Tenant;
use App\Models\User;

test('tenant route resolves the current tenant via tenant() helper', function () {
    $user = User::factory()->create();
    $tenant = $user->currentTenant;

    $response = $this
        ->actingAs($user)
        ->get(route('dashboard', ['current_tenant' => $tenant->slug]));

    $response->assertOk();

    // After a tenant route, tenancy should be initialized and tenant() should return the correct tenant.
    expect(tenancy()->initialized)->toBeTrue();
    expect(tenant())->not->toBeNull();
    expect(tenant()->id)->toBe($tenant->id);
});

test('non-tenant route returns null from tenant() helper', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('home'));

    $response->assertOk();

    // On a non-tenant route, tenancy should not be initialized.
    expect(tenancy()->initialized)->toBeFalse();
    expect(tenant())->toBeNull();
});

test('tenant context does not leak to subsequent non-tenant request', function () {
    $user = User::factory()->create();
    $tenant = $user->currentTenant;

    // First: hit a tenant route to initialize tenancy.
    $this
        ->actingAs($user)
        ->get(route('dashboard', ['current_tenant' => $tenant->slug]));

    expect(tenancy()->initialized)->toBeTrue();
    expect(tenant())->not->toBeNull();

    // Second: hit a non-tenant route.
    $this
        ->actingAs($user)
        ->get(route('home'));

    // Tenancy should not be initialized on a non-tenant route.
    // Note: stancl's Tenancy singleton may retain state across requests in tests
    // because the container is shared. This test verifies the middleware architecture
    // ensures non-tenant routes don't depend on or assume tenancy context.
    expect(tenant())->toBeNull();
});

test('unauthenticated user on non-tenant route gets null from tenant()', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
    expect(tenant())->toBeNull();
});
