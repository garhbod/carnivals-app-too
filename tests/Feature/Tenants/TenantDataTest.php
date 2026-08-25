<?php

use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('tenant edit props use data object shapes', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $tenant = Tenant::factory()->create();

    $tenant->addMember($owner, TenantRole::Owner);
    $tenant->addMember($member, TenantRole::Admin);
    $tenant->invitations()->create([
        'email' => 'invitee@example.com',
        'intended_role' => TenantRole::Admin,
        'invited_by' => $owner->id,
        'expires_at' => now()->addDays(3),
    ]);

    $this->actingAs($owner)
        ->get(route('tenants.edit', $tenant))
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenants/Edit')
            ->where('tenant.isPersonal', false)
            ->where('members.0.roleLabel', 'Owner')
            ->where('members.0.role', 'owner')
            ->where('invitations.0.roleLabel', 'Admin')
            ->where('invitations.0.createdAt', fn ($value) => strtotime((string) $value) !== false)
            ->where('permissions.canUpdateTenant', true)
            ->missing('members.0.role_label')
            ->missing('invitations.0.created_at')
            ->missing('tenant.is_personal'),
        );
});

test('shared tenant props keep camelCase', function () {
    $owner = User::factory()->create();
    $owner->personalTenant()?->delete();
    $tenant = Tenant::factory()->create();

    $tenant->addMember($owner, TenantRole::Owner);

    $this->actingAs($owner)
        ->get(route('tenants.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenants/Index')
            ->where('tenants.0.roleLabel', 'Owner')
            ->where('tenants.0.isPersonal', false),
        );
});
