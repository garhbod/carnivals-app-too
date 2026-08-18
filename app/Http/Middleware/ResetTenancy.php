<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResetTenancy
{
    /**
     * Reset tenancy state at the start of each request.
     *
     * Ensures tenant context from a previous request does not leak
     * into the current one. In production each request gets a fresh
     * container, but in tests (and long-running processes) the
     * Tenancy singleton persists.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }

        setPermissionsTeamId(null);

        return $next($request);
    }
}
