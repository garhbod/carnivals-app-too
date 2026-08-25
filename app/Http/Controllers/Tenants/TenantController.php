<?php

namespace App\Http\Controllers\Tenants;

use App\Actions\Tenants\CreateTenant;
use App\Data\TenantData;
use App\Data\TenantInvitationData;
use App\Data\TenantMemberData;
use App\Enums\TenantRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenants\DeleteTenantRequest;
use App\Http\Requests\Tenants\SaveTenantRequest;
use App\Models\Tenant;
use App\Models\TenantInvitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TenantController extends Controller
{
    /**
     * Display a listing of the user's tenants.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('tenants/Index', [
            'tenants' => $user->toUserTenants(includeCurrent: true),
        ]);
    }

    /**
     * Store a newly created tenant.
     */
    public function store(SaveTenantRequest $request, CreateTenant $createTenant): RedirectResponse
    {
        $tenant = $createTenant->handle($request->user(), $request->validated('name'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tenant created.')]);

        return to_route('tenants.edit', ['tenant' => $tenant->slug]);
    }

    /**
     * Show the tenant edit page.
     */
    public function edit(Request $request, Tenant $tenant): Response
    {
        $user = $request->user();
        $members = collect($tenant->members()->get()->all());
        $roleMap = $user->bulkTenantRoles($tenant, $members);

        return Inertia::render('tenants/Edit', [
            'tenant' => new TenantData(
                id: $tenant->id,
                name: $tenant->name,
                slug: $tenant->slug,
                isPersonal: $tenant->is_personal,
            ),
            'members' => $members->map(fn (User $member) => new TenantMemberData(
                id: $member->id,
                name: $member->name,
                email: $member->email,
                avatar: $member->avatar ?? null,
                role: $roleMap[$member->id] ?? null,
                roleLabel: ($roleMap[$member->id] ?? null)?->label(),
            ))->values(),
            'invitations' => $tenant->invitations()
                ->whereNull('accepted_at')
                ->get()
                ->map(fn (TenantInvitation $invitation) => new TenantInvitationData(
                    code: $invitation->code,
                    email: $invitation->email,
                    role: $invitation->intended_role,
                    roleLabel: $invitation->intended_role->label(),
                    createdAt: $invitation->created_at,
                ))->values(),
            'permissions' => $user->toTenantPermissions($tenant),
            'availableRoles' => TenantRole::assignable(),
        ]);
    }

    /**
     * Update the specified tenant.
     */
    public function update(SaveTenantRequest $request, Tenant $tenant): RedirectResponse
    {
        Gate::authorize('update', $tenant);

        $tenant = DB::transaction(function () use ($request, $tenant) {
            $tenant = Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();

            $tenant->update(['name' => $request->validated('name')]);

            return $tenant;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tenant updated.')]);

        return to_route('tenants.edit', ['tenant' => $tenant->slug]);
    }

    /**
     * Switch the user's current tenant.
     */
    public function switch(Request $request, Tenant $tenant): RedirectResponse
    {
        abort_unless($request->user()->belongsToTenant($tenant), 403);

        $request->user()->switchTenant($tenant);

        return back();
    }

    /**
     * Delete the specified tenant.
     */
    public function destroy(DeleteTenantRequest $request, Tenant $tenant): RedirectResponse
    {
        $user = $request->user();
        $fallbackTenant = $user->isCurrentTenant($tenant)
            ? $user->fallbackTenant($tenant)
            : null;

        DB::transaction(function () use ($user, $tenant) {
            User::where('current_tenant_id', $tenant->id)
                ->where('id', '!=', $user->id)
                ->each(fn (User $affectedUser) => $affectedUser->switchTenant($affectedUser->personalTenant()));

            $tenant->invitations()->delete();
            $tenant->memberships()->delete();
            DB::table('model_has_roles')
                ->where('tenant_id', $tenant->id)
                ->delete();
            $tenant->delete();
        });

        if ($fallbackTenant) {
            $user->switchTenant($fallbackTenant);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tenant deleted.')]);

        return to_route('tenants.index');
    }
}
