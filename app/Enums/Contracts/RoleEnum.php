<?php

namespace App\Enums\Contracts;

/** @extends \BackedEnum<array-key> */
interface RoleEnum extends \BackedEnum
{
    public function label(): string;

    public function isSystem(): bool;

    /** @return array<PermissionEnum> */
    public function permissions(): array;
}
