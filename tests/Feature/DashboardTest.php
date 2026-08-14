<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $user = User::factory()->create();
    $tenant = $user->currentTenant;

    $response = $this->get(route('dashboard', ['current_tenant' => $tenant->slug]));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $tenant = $user->currentTenant;

    $response = $this
        ->actingAs($user)
        ->get(route('dashboard', ['current_tenant' => $tenant->slug]));

    $response->assertOk();
});
