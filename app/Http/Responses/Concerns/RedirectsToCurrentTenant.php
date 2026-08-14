<?php

namespace App\Http\Responses\Concerns;

use Illuminate\Support\Facades\URL;

trait RedirectsToCurrentTenant
{
    protected function redirectPathForCurrentTenant($request, string $redirect): string
    {
        $tenant = $this->currentTenant($request);

        URL::defaults(['current_tenant' => $tenant->slug]);

        return "/{$tenant->slug}{$redirect}";
    }

    protected function currentTenant($request)
    {
        $user = $request->user();
        $tenant = $user?->currentTenant ?? $user?->personalTenant();

        if (! $tenant) {
            abort(403);
        }

        return $tenant;
    }
}
