<?php

namespace App\Concerns;

use App\Models\Team;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTeam
{
    protected static ?Closure $teamScopeCallback = null;

    public static function bootBelongsToTeam(): void
    {
        $scopeCallback = function (Builder $builder) {
            $tenant = app('currentTenant');

            if ($tenant === null) {
                return;
            }

            $builder->where(
                $builder->qualifyColumn('team_id'),
                $tenant->getKey(),
            );
        };

        static::$teamScopeCallback = $scopeCallback;

        static::addGlobalScope('team', $scopeCallback);
    }

    public static function withoutTeam(callable $callback): mixed
    {
        static::withoutGlobalScope('team');

        try {
            return $callback();
        } finally {
            if (static::$teamScopeCallback !== null) {
                static::addGlobalScope('team', static::$teamScopeCallback);
            }
        }
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
