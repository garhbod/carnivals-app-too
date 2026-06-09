<?php

namespace App\Multitenancy\Tasks;

use Illuminate\Support\Facades\DB;
use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\Tasks\SwitchTenantTask;

class SetSessionTeamId implements SwitchTenantTask
{
    public function makeCurrent(IsTenant $tenant): void
    {
        DB::statement('SET SESSION app.current_team_id = '.((string) $tenant->getKey()));
    }

    public function forgetCurrent(): void
    {
        DB::statement('RESET app.current_team_id');
    }
}
