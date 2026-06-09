<?php

namespace App\Exceptions;

use Exception;

class TenantRequiredException extends Exception
{
    public function __construct(string $message = 'A team context is required to access this data.')
    {
        parent::__construct($message);
    }
}
