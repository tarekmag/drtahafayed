<?php

namespace App\Services\Desk;

use RuntimeException;

class DeskRuleException extends RuntimeException
{
    public function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }
}
