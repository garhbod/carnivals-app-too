<?php

namespace App\Multitenancy;

use App\Models\Tenant;
use Illuminate\Routing\Route;
use Stancl\Tenancy\Contracts\Tenant as TenantContract;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedByPathException;
use Stancl\Tenancy\Resolvers\PathTenantResolver;

class SlugPathTenantResolver extends PathTenantResolver
{
    public function resolveWithoutCache(...$args): TenantContract
    {
        /** @var Route $route */
        $route = $args[0];

        if ($slug = $route->parameter(static::$tenantParameterName)) {
            $route->forgetParameter(static::$tenantParameterName);

            if ($tenant = Tenant::where('slug', $slug)->first()) {
                return $tenant;
            }
        }

        throw new TenantCouldNotBeIdentifiedByPathException($slug);
    }
}
