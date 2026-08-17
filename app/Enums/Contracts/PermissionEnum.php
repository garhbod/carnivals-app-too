<?php

namespace App\Enums\Contracts;

/** @extends \BackedEnum<array-key> */
interface PermissionEnum extends \BackedEnum
{
    public function label(): string;

    public function isSystem(): bool;
}
