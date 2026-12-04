<?php

namespace App\Services;

use RuntimeException;

class EssayAiGradingException extends RuntimeException
{
    public function __construct(string $message, public readonly int $httpStatus = 502)
    {
        parent::__construct($message);
    }
}
