<?php

use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

test('tenant list roles are loaded in one batch query', function () {
    $user = User::factory()->create();
    $tenants = Tenant::factory()->count(3)->create();

    $tenants->each(fn (Tenant $tenant) => $tenant->addMember($user, TenantRole::Member));
    DB::enableQueryLog();

    $user->toUserTenants(includeCurrent: true);

    expect(collect(DB::getQueryLog())
        ->filter(fn (array $query) => str_contains($query['query'], 'from "model_has_roles"'))
        ->count())->toBe(1);
});

test('tenant edit member roles are loaded in one batch query', function () {
    $owner = User::factory()->create();
    $tenant = Tenant::factory()->create();
    $tenant->addMember($owner, TenantRole::Owner);

    foreach (range(1, 3) as $unused) {
        $tenant->addMember(User::factory()->create(), TenantRole::Member);
    }
    DB::enableQueryLog();

    $this->actingAs($owner)->get(route('tenants.edit', $tenant));

    expect(collect(DB::getQueryLog())
        ->filter(fn (array $query) => str_contains($query['query'], 'as "user_id"'))
        ->count())->toBe(1);
});
