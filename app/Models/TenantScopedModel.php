<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

class TenantScopedModel extends Model
{
    use BelongsToTenant, HasUlids, LogsActivity;
}
