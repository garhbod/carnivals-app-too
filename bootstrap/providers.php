<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\PermissionProtectionServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    PermissionProtectionServiceProvider::class,
];
