<?php

use App\Actions\Tenants\CreateTenant;
use App\Actions\Tenants\DeleteTenant;
use App\Actions\Tenants\RemoveTenantMember;
use App\Actions\Tenants\UpdateTenantMemberRole;
use App\Enums\TenantPermission;
use App\Enums\TenantRole;
use App\Models\Membership;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Activitylog\Models\Activity;

use function Pest\Laravel\seed;

it('logs tenant creation with causer and attribute changes', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $action = app(CreateTenant::class);
    $tenant = $action->execute($user, 'Audited Tenant');

    $activity = Activity::query()
        ->where('subject_type', Tenant::class)
        ->where('subject_id', $tenant->id)
        ->where('event', 'created')
        ->first();

    expect($activity)->not->toBeNull()
        ->and($activity->description)->toBe('created')
        ->and($activity->causer_id)->toBe((string) $user->id)
        ->and($activity->attribute_changes)->not->toBeNull()
        ->and($activity->attribute_changes['attributes']['name'])->toBe('Audited Tenant');
});

it('logs membership creation when tenant is created', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $action = app(CreateTenant::class);
    $tenant = $action->execute($user, 'Membership Audit Tenant');

    $membership = $tenant->memberships()->where('user_id', $user->id)->first();

    $activity = Activity::query()
        ->where('subject_type', Membership::class)
        ->where('subject_id', $membership->id)
        ->where('event', 'created')
        ->first();

    expect($activity)->not->toBeNull()
        ->and((int) $activity->attribute_changes['attributes']['tenant_id'])->toBe((int) $tenant->id)
        ->and((int) $activity->attribute_changes['attributes']['user_id'])->toBe((int) $user->id);
});

it('logs member role change with old and new role', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $tenant = Tenant::factory()->create();
    $tenant->addMember($owner, TenantRole::Owner);
    $tenant->addMember($member, TenantRole::Member);

    $this->actingAs($owner);

    $action = app(UpdateTenantMemberRole::class);
    $action->execute($tenant, $member, TenantRole::Admin);

    $activity = Activity::query()
        ->where('log_name', 'membership')
        ->where('event', 'role_changed')
        ->first();

    expect($activity)->not->toBeNull()
        ->and($activity->description)->toBe('Updated member role')
        ->and($activity->properties['target_user_id'])->toBe($member->id)
        ->and($activity->properties['old']['role'])->toBe('member')
        ->and($activity->properties['attributes']['role'])->toBe('admin');
});

it('logs member removal with removed roles', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $tenant = Tenant::factory()->create();
    $tenant->addMember($owner, TenantRole::Owner);
    $tenant->addMember($member, TenantRole::Member);

    $this->actingAs($owner);

    $action = app(RemoveTenantMember::class);
    $action->execute($tenant, $member);

    $activity = Activity::query()
        ->where('log_name', 'membership')
        ->where('event', 'member_removed')
        ->first();

    expect($activity)->not->toBeNull()
        ->and($activity->description)->toBe('Removed member from tenant')
        ->and($activity->properties['target_user_id'])->toBe($member->id)
        ->and($activity->properties['roles'])->toContain('member');
});

it('logs tenant deletion with cascade info', function () {
    $user = User::factory()->create();
    $member = User::factory()->create();
    $tenant = Tenant::factory()->create();
    $tenant->addMember($user, TenantRole::Owner);
    $tenant->addMember($member, TenantRole::Member);

    $action = app(DeleteTenant::class);
    $action->execute($user, $tenant);

    $activity = Activity::query()
        ->where('log_name', 'tenants')
        ->where('event', 'tenant_deleted')
        ->first();

    expect($activity)->not->toBeNull()
        ->and($activity->description)->toBe('Deleted tenant and removed all members')
        ->and($activity->properties['member_count'])->toBe(2)
        ->and($activity->properties['invitation_count'])->toBe(0);
});

it('logs blocked deletion attempt for system role', function () {
    seed(RolesAndPermissionsSeeder::class);

    $this->actingAs(User::factory()->create());

    $owner = Role::where('name', TenantRole::Owner->value)->first();

    expect(fn () => $owner->delete())->toThrow(RuntimeException::class, 'System role');

    $activity = Activity::query()
        ->where('log_name', 'permissions')
        ->where('event', 'deletion_blocked')
        ->where('subject_type', Role::class)
        ->first();

    expect($activity)->not->toBeNull()
        ->and($activity->description)->toContain('system role')
        ->and($activity->description)->toContain(TenantRole::Owner->value);
});

it('logs blocked deletion attempt for system permission', function () {
    seed(RolesAndPermissionsSeeder::class);

    $this->actingAs(User::factory()->create());

    $permission = Permission::where('name', TenantPermission::UpdateTenant->value)->first();

    expect(fn () => $permission->delete())->toThrow(RuntimeException::class, 'System permission');

    $activity = Activity::query()
        ->where('log_name', 'permissions')
        ->where('event', 'deletion_blocked')
        ->where('subject_type', Permission::class)
        ->first();

    expect($activity)->not->toBeNull()
        ->and($activity->description)->toContain('system permission');
});

it('does not log sensitive user attributes', function () {
    $user = User::factory()->create(['name' => 'Original Name']);

    $user->update([
        'name' => 'Updated Name',
        'password' => 'newpassword123',
    ]);

    $activity = Activity::query()
        ->where('log_name', 'users')
        ->where('event', 'updated')
        ->first();

    expect($activity)->not->toBeNull()
        ->and($activity->attribute_changes['attributes']['name'])->toBe('Updated Name')
        ->and($activity->attribute_changes)->not->toHaveKey('password');

    $oldPassword = $activity->attribute_changes['old']['password'] ?? null;
    expect($oldPassword)->toBeNull();
});

it('suppresses activity log when only current_tenant_id changes', function () {
    $user = User::factory()->create();
    $tenant = Tenant::factory()->create();
    $tenant->addMember($user, TenantRole::Member);

    Activity::query()->where('log_name', 'users')->delete();

    $user->switchTenant($tenant);

    $activityCount = Activity::query()
        ->where('log_name', 'users')
        ->where('event', 'updated')
        ->count();

    expect($activityCount)->toBe(0);
});

it('can disable activity logging via config', function () {
    config()->set('activitylog.enabled', false);

    $user = User::factory()->create();
    $action = app(CreateTenant::class);

    Activity::query()->delete();

    $action->execute($user, 'Should Not Log');

    $activityCount = Activity::query()->count();

    expect($activityCount)->toBe(0);
});
