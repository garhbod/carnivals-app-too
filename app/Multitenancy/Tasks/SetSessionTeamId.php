<?php

namespace App\Multitenancy\Tasks;

use Illuminate\Support\Facades\DB;
use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\Tasks\SwitchTenantTask;
use Spatie\Permission\PermissionRegistrar;

class SetSessionTeamId implements SwitchTenantTask
{
    public function __construct(
        protected PermissionRegistrar $permissionRegistrar,
    ) {}

    public function makeCurrent(IsTenant $tenant): void
    {
        DB::statement('SET SESSION app.current_team_id = '.((string) $tenant->getKey()));

        $this->permissionRegistrar->setPermissionsTeamId($tenant->getKey());
    }

    public function forgetCurrent(): void
    {
        DB::statement('RESET app.current_team_id');

        $this->permissionRegistrar->setPermissionsTeamId(null);
    }
}
