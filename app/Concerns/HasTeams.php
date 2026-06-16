<?php

namespace App\Concerns;

use App\Data\TeamPermissions;
use App\Data\UserTeam;
use App\Enums\TeamPermission;
use App\Enums\TeamRole;
use App\Models\Membership;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

trait HasTeams
{
    /**
     * Execute a callback with a temporary permission team context.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     *
     * @note This method mutates global/static state via spatie/laravel-permission's
     *       setPermissionsTeamId(). Under Laravel Octane, concurrent requests sharing
     *       the same worker may corrupt each other's team context. This is a known
     *       limitation of the spatie/laravel-permission package. Avoid using Octane
     *       in production when this trait is active, or ensure team-scoped queries
     *       are isolated to synchronous code paths.
     */
    public function withPermissionTeam(int|string $teamId, callable $callback): mixed
    {
        $previousTeamId = getPermissionsTeamId();

        setPermissionsTeamId($teamId);

        try {
            return $callback();
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }

    /**
     * Get all of the teams the user belongs to.
     *
     * @return BelongsToMany<Team, $this>
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'team_members', 'user_id', 'team_id')
            ->withTimestamps();
    }

    /**
     * Get all of the teams the user owns.
     *
     * @return HasManyThrough<Team, Membership, $this>
     */
    public function ownedTeams(): HasManyThrough
    {
        return $this->hasManyThrough(
            Team::class,
            Membership::class,
            'user_id',
            'id',
            'id',
            'team_id',
        )->whereIn('team_members.team_id', function ($query) {
            $query->select('model_has_roles.team_id')
                ->from('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->where('model_has_roles.model_id', $this->id)
                ->where('model_has_roles.model_type', User::class)
                ->whereNotNull('model_has_roles.team_id')
                ->where('roles.name', 'owner')
                ->whereNull('roles.team_id');
        });
    }

    /**
     * Get all of the memberships for the user.
     *
     * @return HasMany<Membership, $this>
     */
    public function teamMemberships(): HasMany
    {
        return $this->hasMany(Membership::class, 'user_id');
    }

    /**
     * Get the user's current team.
     *
     * @return BelongsTo<Team, $this>
     */
    public function currentTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'current_team_id');
    }

    /**
     * Get the user's personal team.
     */
    public function personalTeam(): ?Team
    {
        return $this->teams()
            ->where('is_personal', true)
            ->first();
    }

    /**
     * Switch to the given team.
     */
    public function switchTeam(Team $team): bool
    {
        if (! $this->belongsToTeam($team)) {
            return false;
        }

        $this->update(['current_team_id' => $team->id]);
        $this->setRelation('currentTeam', $team);

        URL::defaults(['current_team' => $team->slug]);

        return true;
    }

    /**
     * Determine if the user belongs to the given team.
     */
    public function belongsToTeam(Team $team): bool
    {
        return $this->teams()->where('teams.id', $team->id)->exists();
    }

    /**
     * Determine if the given team is the user's current team.
     */
    public function isCurrentTeam(Team $team): bool
    {
        return $this->current_team_id === $team->id;
    }

    /**
     * Determine if the user is the owner of the given team.
     */
    public function ownsTeam(Team $team): bool
    {
        return $this->teamRole($team) === TeamRole::Owner;
    }

    /**
     * Get the user's role on the given team via laravel-permission.
     */
    public function teamRole(Team $team): ?TeamRole
    {
        return $this->withPermissionTeam($team->id, function () {
            $roleName = $this->getRoleNames()->first();

            return $roleName ? TeamRole::tryFrom($roleName) : null;
        });
    }

    /**
     * Batch-load team roles for a set of members on a single team.
     *
     * Returns [user_id => TeamRole] for all given members.
     *
     * @param  Collection<int, User>  $members
     * @return array<int, TeamRole>
     */
    public function bulkTeamRoles(Team $team, Collection $members): array
    {
        $memberIds = $members->pluck('id');

        if ($memberIds->isEmpty()) {
            return [];
        }

        $roleRows = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.team_id', $team->id)
            ->where('model_has_roles.model_type', User::class)
            ->whereIn('model_has_roles.model_id', $memberIds)
            ->select('model_has_roles.model_id as user_id', 'roles.name as role_name')
            ->get();

        $roleMap = [];
        foreach ($roleRows as $row) {
            $role = TeamRole::tryFrom($row->role_name);
            if ($role !== null) {
                $roleMap[$row->user_id] = $role;
            }
        }

        return $roleMap;
    }

    /**
     * Batch-load team roles for the current user across multiple teams.
     *
     * Returns [team_id => TeamRole].
     *
     * @param  Collection<int, Team>  $teams
     * @return array<int, TeamRole>
     */
    public function bulkTeamRolesForUser(Collection $teams): array
    {
        $teamIds = $teams->pluck('id');

        if ($teamIds->isEmpty()) {
            return [];
        }

        $roleRows = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_id', $this->id)
            ->where('model_has_roles.model_type', User::class)
            ->whereIn('model_has_roles.team_id', $teamIds)
            ->select('model_has_roles.team_id', 'roles.name as role_name')
            ->get();

        $roleMap = [];
        foreach ($roleRows as $row) {
            $role = TeamRole::tryFrom($row->role_name);
            if ($role !== null) {
                $roleMap[$row->team_id] = $role;
            }
        }

        return $roleMap;
    }

    /**
     * Get the user's teams as a collection of UserTeam objects.
     *
     * @return Collection<int, UserTeam>
     */
    public function toUserTeams(bool $includeCurrent = false): Collection
    {
        $teams = $this->teams()->get();
        $roleMap = $this->bulkTeamRolesForUser($teams);

        return $teams
            ->map(fn (Team $team) => ! $includeCurrent && $this->isCurrentTeam($team) ? null : $this->toUserTeamFromRole($team, $roleMap[$team->id] ?? null))
            ->filter()
            ->values();
    }

    /**
     * Get the user's team as a UserTeam object.
     */
    public function toUserTeam(Team $team): UserTeam
    {
        $role = $this->teamRole($team);

        return new UserTeam(
            id: $team->id,
            name: $team->name,
            slug: $team->slug,
            isPersonal: $team->is_personal,
            role: $role?->value,
            roleLabel: $role?->label(),
            isCurrent: $this->isCurrentTeam($team),
        );
    }

    /**
     * Get the user's team as a UserTeam object using a pre-loaded role.
     */
    public function toUserTeamFromRole(Team $team, ?TeamRole $role): UserTeam
    {
        return new UserTeam(
            id: $team->id,
            name: $team->name,
            slug: $team->slug,
            isPersonal: $team->is_personal,
            role: $role?->value,
            roleLabel: $role?->label(),
            isCurrent: $this->isCurrentTeam($team),
        );
    }

    /**
     * Get the standard permissions for a team as a TeamPermissions object.
     */
    public function toTeamPermissions(Team $team): TeamPermissions
    {
        return $this->withPermissionTeam($team->id, function () {
            return new TeamPermissions(
                canUpdateTeam: $this->hasPermissionTo(TeamPermission::UpdateTeam->value),
                canDeleteTeam: $this->hasPermissionTo(TeamPermission::DeleteTeam->value),
                canAddMember: $this->hasPermissionTo(TeamPermission::AddMember->value),
                canUpdateMember: $this->hasPermissionTo(TeamPermission::UpdateMember->value),
                canRemoveMember: $this->hasPermissionTo(TeamPermission::RemoveMember->value),
                canCreateInvitation: $this->hasPermissionTo(TeamPermission::CreateInvitation->value),
                canCancelInvitation: $this->hasPermissionTo(TeamPermission::CancelInvitation->value),
            );
        });
    }

    public function fallbackTeam(?Team $excluding = null): ?Team
    {
        return $this->teams()
            ->when($excluding, fn ($query) => $query->where('teams.id', '!=', $excluding->id))
            ->orderByRaw('LOWER(teams.name)')
            ->first();
    }

    /**
     * Determine if the user has the given permission on the team via laravel-permission.
     */
    public function hasTeamPermission(Team $team, TeamPermission $permission): bool
    {
        return $this->withPermissionTeam($team->id, function () use ($permission) {
            return $this->hasPermissionTo($permission->value);
        });
    }
}
