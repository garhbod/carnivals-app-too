<?php

namespace App\Concerns;

use App\Data\TenantPermissions;
use App\Data\UserTenant;
use App\Enums\TenantPermission;
use App\Enums\TenantRole;
use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\PermissionRegistrar;

trait HasTenants
{
    /** @return BelongsToMany<Tenant, $this> */
    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'tenant_members', 'user_id', 'tenant_id')
            ->withTimestamps();
    }

    /** @return HasManyThrough<Tenant, Membership, $this> */
    public function ownedTenants(): HasManyThrough
    {
        return $this->hasManyThrough(
            Tenant::class,
            Membership::class,
            'user_id',
            'id',
            'id',
            'tenant_id',
        )->whereExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('model_has_roles')
                ->join('roles', 'model_has_roles.role_id', '=', 'roles.id')
                ->whereColumn('model_has_roles.model_id', 'tenant_members.user_id')
                ->where('model_has_roles.model_type', User::class)
                ->whereColumn('model_has_roles.tenant_id', 'tenant_members.tenant_id')
                ->where('roles.name', TenantRole::Owner->value);
        });
    }

    /** @return HasMany<Membership, $this> */
    public function tenantMemberships(): HasMany
    {
        return $this->hasMany(Membership::class, 'user_id');
    }

    /** @return BelongsTo<Tenant, $this> */
    public function currentTenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'current_tenant_id');
    }

    public function personalTenant(): ?Tenant
    {
        return $this->tenants()
            ->where('is_personal', true)
            ->first();
    }

    public function switchTenant(Tenant $tenant): bool
    {
        if (! $this->belongsToTenant($tenant)) {
            return false;
        }

        $this->update(['current_tenant_id' => $tenant->id]);
        $this->setRelation('currentTenant', $tenant);

        URL::defaults(['current_tenant' => $tenant->slug]);

        setPermissionsTeamId($tenant->id);

        return true;
    }

    public function belongsToTenant(Tenant $tenant): bool
    {
        return $this->tenants()->where('tenants.id', $tenant->id)->exists();
    }

    public function isCurrentTenant(Tenant $tenant): bool
    {
        return $this->current_tenant_id === $tenant->id;
    }

    public function ownsTenant(Tenant $tenant): bool
    {
        return $this->tenantRole($tenant) === TenantRole::Owner;
    }

    public function tenantRole(Tenant $tenant): ?TenantRole
    {
        return $this->withTenantContext($tenant, function () {
            $role = $this->roles()->first();

            return $role ? TenantRole::tryFrom($role->name) : null;
        });
    }

    /**
     * Batch-load tenant roles for the current user across multiple tenants.
     * Returns [tenant_id => TenantRole] in a single query.
     *
     * @param  Collection<int, Tenant>  $tenants
     * @return array<int, TenantRole>
     */
    public function bulkTenantRolesForUser(Collection $tenants): array
    {
        $tenantIds = $tenants->pluck('id');

        if ($tenantIds->isEmpty()) {
            return [];
        }

        $roleRows = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_id', $this->id)
            ->where('model_has_roles.model_type', User::class)
            ->whereIn('model_has_roles.tenant_id', $tenantIds)
            ->whereNotNull('model_has_roles.tenant_id')
            ->select('model_has_roles.tenant_id', 'roles.name as role_name')
            ->get();

        $roleMap = [];
        foreach ($roleRows as $row) {
            $role = TenantRole::tryFrom($row->role_name);
            if ($role !== null) {
                $roleMap[$row->tenant_id] = $role;
            }
        }

        return $roleMap;
    }

    /**
     * Batch-load tenant roles for a set of members on a single tenant.
     * Returns [user_id => TenantRole] in a single query.
     *
     * @param  Collection<int, User>  $members
     * @return array<int, TenantRole>
     */
    public function bulkTenantRoles(Tenant $tenant, Collection $members): array
    {
        $memberIds = $members->pluck('id');

        if ($memberIds->isEmpty()) {
            return [];
        }

        $roleRows = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.tenant_id', $tenant->id)
            ->where('model_has_roles.model_type', User::class)
            ->whereIn('model_has_roles.model_id', $memberIds)
            ->select('model_has_roles.model_id as user_id', 'roles.name as role_name')
            ->get();

        $roleMap = [];
        foreach ($roleRows as $row) {
            $role = TenantRole::tryFrom($row->role_name);
            if ($role !== null) {
                $roleMap[$row->user_id] = $role;
            }
        }

        return $roleMap;
    }

    /** Get the user's tenant as a UserTenant using a pre-loaded role. */
    public function toUserTenantFromRole(Tenant $tenant, ?TenantRole $role): UserTenant
    {
        return new UserTenant(
            id: $tenant->id,
            name: $tenant->name,
            slug: $tenant->slug,
            isPersonal: $tenant->is_personal,
            role: $role?->value,
            roleLabel: $role?->label(),
            isCurrent: $this->isCurrentTenant($tenant),
        );
    }

    /** @return Collection<int, UserTenant> */
    public function toUserTenants(bool $includeCurrent = false): Collection
    {
        $tenants = collect($this->tenants()->get()->all());
        $roleMap = $this->bulkTenantRolesForUser($tenants);

        return $tenants
            ->map(fn (Tenant $tenant) => ! $includeCurrent && $this->isCurrentTenant($tenant) ? null : $this->toUserTenantFromRole($tenant, $roleMap[$tenant->id] ?? null))
            ->filter()
            ->values();
    }

    public function toUserTenant(Tenant $tenant): UserTenant
    {
        $role = $this->tenantRole($tenant);

        return $this->toUserTenantFromRole($tenant, $role);
    }

    public function toTenantPermissions(Tenant $tenant): TenantPermissions
    {
        return $this->withTenantContext($tenant, fn () => new TenantPermissions(
            canUpdateTenant: $this->hasPermissionTo(TenantPermission::UpdateTenant->value),
            canDeleteTenant: $this->hasPermissionTo(TenantPermission::DeleteTenant->value),
            canAddMember: $this->hasPermissionTo(TenantPermission::AddMember->value),
            canUpdateMember: $this->hasPermissionTo(TenantPermission::UpdateMember->value),
            canRemoveMember: $this->hasPermissionTo(TenantPermission::RemoveMember->value),
            canCreateInvitation: $this->hasPermissionTo(TenantPermission::CreateInvitation->value),
            canCancelInvitation: $this->hasPermissionTo(TenantPermission::CancelInvitation->value),
        ));
    }

    public function fallbackTenant(?Tenant $excluding = null): ?Tenant
    {
        return $this->tenants()
            ->when($excluding, fn ($query) => $query->where('tenants.id', '!=', $excluding->id))
            ->orderByRaw('LOWER(tenants.name)')
            ->first();
    }

    public function hasTenantPermission(Tenant $tenant, TenantPermission $permission): bool
    {
        return $this->withTenantContext($tenant, fn () => $this->hasPermissionTo($permission->value));
    }

    protected function withTenantContext(Tenant $tenant, Closure $callback): mixed
    {
        $registrar = app(PermissionRegistrar::class);
        $original = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($tenant->id);
        $this->unsetRelation('roles');

        try {
            return $callback();
        } finally {
            $registrar->setPermissionsTeamId($original);
            $this->unsetRelation('roles');
        }
    }
}
