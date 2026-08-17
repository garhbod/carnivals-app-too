<?php

use App\Models\Tenant;
use App\Models\User;

test('SlugPathTenantResolver resolves tenant by slug', function () {
    $user = User::factory()->create();
    $tenant = $user->currentTenant;

    $response = $this
        ->actingAs($user)
        ->get(route('dashboard', ['current_tenant' => $tenant->slug]));

    $response->assertOk();
    expect(tenant())->not->toBeNull();
    expect(tenant()->id)->toBe($tenant->id);
});

test('SlugPathTenantResolver throws for invalid slug', function () {
    $user = User::factory()->create();

    // TenantCouldNotBeIdentifiedByPathException is thrown; Laravel renders as 500
    // unless a custom render/solution is registered.
    $this
        ->actingAs($user)
        ->get('/nonexistent-slug/dashboard')
        ->assertServerError();
});

test('EnsureTenantMembership blocks non-members with 403', function () {
    $user = User::factory()->create();
    $otherTenant = Tenant::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('dashboard', ['current_tenant' => $otherTenant->slug]));

    $response->assertForbidden();
});

test('EnsureTenantMembership allows members through', function () {
    $user = User::factory()->create();
    $tenant = $user->currentTenant;

    $response = $this
        ->actingAs($user)
        ->get(route('dashboard', ['current_tenant' => $tenant->slug]));

    $response->assertOk();
});

test('tenant middleware stack initializes tenancy before membership check', function () {
    $user = User::factory()->create();
    $tenant = $user->currentTenant;

    $this
        ->actingAs($user)
        ->get(route('dashboard', ['current_tenant' => $tenant->slug]))
        ->assertOk();

    expect(tenancy()->initialized)->toBeTrue();
    expect(tenant()->id)->toBe($tenant->id);
});
