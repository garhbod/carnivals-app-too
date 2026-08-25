<?php

namespace App\Data;

use App\Enums\TenantRole;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

class TenantInvitationData extends Data
{
    public function __construct(
        public string $code,
        public string $email,
        public TenantRole $role,
        public string $roleLabel,
        public ?CarbonImmutable $createdAt,
    ) {}
}
