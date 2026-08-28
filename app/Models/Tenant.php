<?php

namespace App\Models;

use App\Concerns\GeneratesUniqueTenantSlugs;
use App\Enums\TenantRole;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Stancl\Tenancy\Database\Models\Tenant as StanclTenant;

#[Fillable(['name', 'slug', 'is_personal'])]
class Tenant extends StanclTenant
{
    /** @use HasFactory<TenantFactory> */
    use GeneratesUniqueTenantSlugs, HasFactory, LogsActivity, SoftDeletes;

    protected $table = 'tenants';

    public static function getCustomColumns(): array
    {
        return ['id', 'name', 'slug', 'is_personal', 'created_at', 'updated_at', 'deleted_at'];
    }

    /**
     * Disable VirtualColumn's data column for single-DB mode.
     * We don't have a 'data' column on the tenants table.
     */
    protected function encodeAttributes(): void
    {
        // No-op: all attributes are real columns in single-DB mode.
    }

    protected function decodeVirtualColumn(): void
    {
        // No-op: no data column to decode from.
    }

    protected function getAfterListeners(): array
    {
        // Disable all VirtualColumn event listeners.
        return [];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Tenant $tenant) {
            if (empty($tenant->slug)) {
                $tenant->slug = static::generateUniqueTenantSlug($tenant->name);
            }
        });

        static::updating(function (Tenant $tenant) {
            if ($tenant->isDirty('name')) {
                $tenant->slug = static::generateUniqueTenantSlug($tenant->name, $tenant->id);
            }
        });
    }

    public function owner(): ?Model
    {
        return $this->members()
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('model_has_roles')
                    ->join('roles', 'model_has_roles.role_id', '=', 'roles.id')
                    ->whereColumn('model_has_roles.model_id', 'users.id')
                    ->where('model_has_roles.model_type', User::class)
                    ->where('model_has_roles.tenant_id', $this->id)
                    ->where('roles.name', TenantRole::Owner->value);
            })
            ->first();
    }

    /** @return BelongsToMany<Model, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tenant_members', 'tenant_id', 'user_id')
            ->using(Membership::class)
            ->withTimestamps();
    }

    public function addMember(User $user, TenantRole $role): void
    {
        $this->members()->attach($user);

        setPermissionsTeamId($this->id);
        $user->unsetRelation('roles');
        $user->assignRole($role->value);
    }

    /** @return HasMany<Membership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /** @return HasMany<TenantInvitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(TenantInvitation::class);
    }

    public static function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('tenants')
            ->logOnly(['name', 'slug', 'is_personal'])
            ->logOnlyDirty();
    }

    protected function casts(): array
    {
        return [
            'is_personal' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
