<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[Fillable(['tenant_id', 'user_id'])]
class Membership extends Pivot
{
    use LogsActivity;

    protected $table = 'tenant_members';

    public $incrementing = true;

    public static function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('memberships')
            ->logFillable()
            ->logOnlyDirty();
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<Model, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
