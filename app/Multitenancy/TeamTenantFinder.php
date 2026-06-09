<?php

namespace App\Multitenancy;

use App\Models\Team;
use Illuminate\Http\Request;
use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\TenantFinder\TenantFinder;

class TeamTenantFinder extends TenantFinder
{
    public function findForRequest(Request $request): ?IsTenant
    {
        $slug = $request->route('current_team') ?? $request->route('team');

        if ($slug === null) {
            return null;
        }

        if (is_string($slug)) {
            return Team::where('slug', $slug)->first();
        }

        if ($slug instanceof Team) {
            return $slug;
        }

        return null;
    }
}
