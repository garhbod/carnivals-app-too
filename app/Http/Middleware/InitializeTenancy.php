<?php

namespace App\Http\Middleware;

use App\Models\Team;
use App\Multitenancy\TeamTenantFinder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InitializeTenancy
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenantFinder = app(TeamTenantFinder::class);
        $tenant = $tenantFinder->findForRequest($request);

        if ($tenant !== null) {
            $tenant->makeCurrent();
        } else {
            Team::forgetCurrent();
        }

        return $next($request);
    }
}
