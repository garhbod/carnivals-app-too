<?php

namespace App\Concerns;

use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTeam
{
    protected static bool $disableTeamScope = false;

    public static function bootBelongsToTeam(): void
    {
        static::addGlobalScope('team', function (Builder $builder) {
            if (static::$disableTeamScope) {
                return;
            }

            $tenant = Team::current();

            if ($tenant === null) {
                return;
            }

            $builder->where(
                $builder->qualifyColumn('team_id'),
                $tenant->getKey(),
            );
        });
    }

    public static function withoutTeam(callable $callback): mixed
    {
        static::$disableTeamScope = true;

        try {
            return $callback();
        } finally {
            static::$disableTeamScope = false;
        }
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
