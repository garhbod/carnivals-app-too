<?php

namespace App\Http\Controllers\Tenants;

use App\Actions\Tenants\AcceptTenantInvitation;
use App\Actions\Tenants\CreateTenantInvitation;
use App\Enums\TenantRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenants\AcceptTenantInvitationRequest;
use App\Http\Requests\Tenants\CreateTenantInvitationRequest;
use App\Models\Tenant;
use App\Models\TenantInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class TenantInvitationController extends Controller
{
    /**
     * Store a newly created invitation.
     */
    public function store(
        CreateTenantInvitationRequest $request,
        Tenant $tenant,
        CreateTenantInvitation $createInvitation,
    ): RedirectResponse {
        Gate::authorize('inviteMember', $tenant);

        $createInvitation->execute(
            $tenant,
            $request->validated('email'),
            TenantRole::from($request->validated('role')),
            $request->user()->id,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation sent.')]);

        return to_route('tenants.edit', ['tenant' => $tenant->slug]);
    }

    /**
     * Cancel the specified invitation.
     */
    public function destroy(Tenant $tenant, TenantInvitation $invitation): RedirectResponse
    {
        abort_unless($invitation->tenant_id === $tenant->id, 404);

        Gate::authorize('cancelInvitation', $tenant);

        $invitation->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation cancelled.')]);

        return to_route('tenants.edit', ['tenant' => $tenant->slug]);
    }

    /**
     * Accept the invitation.
     */
    public function accept(
        AcceptTenantInvitationRequest $request,
        TenantInvitation $invitation,
        AcceptTenantInvitation $acceptInvitation,
    ): RedirectResponse {
        $acceptInvitation->execute($request->user(), $invitation);

        return to_route('dashboard');
    }
}
