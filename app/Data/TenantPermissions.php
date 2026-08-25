<?php

namespace App\Data;

use Spatie\LaravelData\Data;

class TenantPermissions extends Data
{
    public function __construct(
        public bool $canUpdateTenant,
        public bool $canDeleteTenant,
        public bool $canAddMember,
        public bool $canUpdateMember,
        public bool $canRemoveMember,
        public bool $canCreateInvitation,
        public bool $canCancelInvitation,
    ) {
        //
    }
}
