<?php

namespace App\Actions\Tenants;

use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\QueueableAction\QueueableAction;

class CreateTenant
{
    use QueueableAction;

    public function execute(User $user, string $name, bool $isPersonal = false): Tenant
    {
        return DB::transaction(function () use ($user, $name, $isPersonal) {
            $tenant = Tenant::create([
                'name' => $name,
                'is_personal' => $isPersonal,
            ]);

            $tenant->addMember($user, TenantRole::Owner);

            $user->switchTenant($tenant);

            return $tenant;
        });
    }
}
