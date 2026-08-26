<?php

use App\Actions\Tenants\UpdateTenantMemberRole;
use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Spatie\QueueableAction\ActionJob;

it('updates a member role', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $tenant = Tenant::factory()->create();
    $tenant->addMember($owner, TenantRole::Owner);
    $tenant->addMember($member, TenantRole::Member);

    $action = app(UpdateTenantMemberRole::class);
    $action->execute($tenant, $member, TenantRole::Admin);

    expect($member->fresh()->tenantRole($tenant))->toEqual(TenantRole::Admin);
});

it('can be dispatched on queue', function () {
    Queue::fake();

    $owner = User::factory()->create();
    $member = User::factory()->create();
    $tenant = Tenant::factory()->create();
    $tenant->addMember($owner, TenantRole::Owner);
    $tenant->addMember($member, TenantRole::Member);

    app(UpdateTenantMemberRole::class)->onQueue()->execute($tenant, $member, TenantRole::Admin);

    Queue::assertPushed(ActionJob::class);
});
