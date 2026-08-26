<?php

use App\Actions\Tenants\RemoveTenantMember;
use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Spatie\QueueableAction\ActionJob;

it('removes a member and their roles', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $tenant = Tenant::factory()->create();
    $tenant->addMember($owner, TenantRole::Owner);
    $tenant->addMember($member, TenantRole::Member);

    $action = app(RemoveTenantMember::class);
    $action->execute($tenant, $member);

    $this->assertDatabaseMissing('tenant_members', [
        'tenant_id' => $tenant->id,
        'user_id' => $member->id,
    ]);
});

it('switches removed member to personal tenant when it was current', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $tenant = Tenant::factory()->create();
    $tenant->addMember($owner, TenantRole::Owner);
    $tenant->addMember($member, TenantRole::Member);
    $member->switchTenant($tenant);

    $action = app(RemoveTenantMember::class);
    $action->execute($tenant, $member);

    expect($member->fresh()->current_tenant_id)->toBe($member->personalTenant()->id);
});

it('can be dispatched on queue', function () {
    Queue::fake();

    $owner = User::factory()->create();
    $member = User::factory()->create();
    $tenant = Tenant::factory()->create();
    $tenant->addMember($owner, TenantRole::Owner);
    $tenant->addMember($member, TenantRole::Member);

    app(RemoveTenantMember::class)->onQueue()->execute($tenant, $member);

    Queue::assertPushed(ActionJob::class);
});
