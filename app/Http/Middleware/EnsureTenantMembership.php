<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantMembership
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        [$user, $tenant] = [$request->user(), $this->tenant($request)];

        abort_if(! $user || ! $tenant || ! $user->belongsToTenant($tenant), 403);

        setPermissionsTeamId($tenant->id);

        if ($request->route('current_tenant') && ! $user->isCurrentTenant($tenant)) {
            $user->switchTenant($tenant);
        }

        return $next($request);
    }

    /**
     * Get the tenant associated with the request.
     */
    protected function tenant(Request $request): ?Tenant
    {
        // If tenancy is initialized, use the current tenant from the tenancy context.
        if (tenancy()->initialized) {
            return tenant();
        }

        // Fallback for non-tenant routes (e.g. settings/{tenant} routes without tenancy middleware).
        $tenant = $request->route('current_tenant') ?? $request->route('tenant');

        if (is_string($tenant)) {
            $tenant = Tenant::where('slug', $tenant)->first();
        }

        return $tenant;
    }
}
