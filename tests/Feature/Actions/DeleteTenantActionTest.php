<?php

use App\Actions\Tenants\DeleteTenant;
use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Spatie\QueueableAction\ActionJob;

it('deletes a tenant and cleans up related data', function () {
    $user = User::factory()->create();
    $tenant = Tenant::factory()->create();
    $tenant->addMember($user, TenantRole::Owner);
    $user->switchTenant($tenant);

    $action = app(DeleteTenant::class);
    $action->execute($user, $tenant);

    $this->assertSoftDeleted('tenants', ['id' => $tenant->id]);
    $this->assertDatabaseMissing('tenant_members', ['tenant_id' => $tenant->id]);
});

it('switches other affected users to their personal tenant', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $tenant = Tenant::factory()->create();
    $tenant->addMember($owner, TenantRole::Owner);
    $tenant->addMember($member, TenantRole::Member);
    $member->switchTenant($tenant);

    $action = app(DeleteTenant::class);
    $action->execute($owner, $tenant);

    expect($member->fresh()->current_tenant_id)->toBe($member->personalTenant()->id);
});

it('can be dispatched on queue', function () {
    Queue::fake();

    $user = User::factory()->create();
    $tenant = Tenant::factory()->create();
    $tenant->addMember($user, TenantRole::Owner);

    app(DeleteTenant::class)->onQueue()->execute($user, $tenant);

    Queue::assertPushed(ActionJob::class);
});
