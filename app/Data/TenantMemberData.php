<?php

namespace App\Data;

use App\Enums\TenantRole;
use Spatie\LaravelData\Data;

class TenantMemberData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?string $avatar,
        public ?TenantRole $role,
        public ?string $roleLabel,
    ) {}
}
