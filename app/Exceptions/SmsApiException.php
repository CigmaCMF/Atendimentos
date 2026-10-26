<?php

namespace App\Exceptions;

use RuntimeException;

class SmsApiException extends RuntimeException
{
    public function __construct(string $message, public readonly bool $ambiguous = false)
    {
        parent::__construct($message);
    }
}
