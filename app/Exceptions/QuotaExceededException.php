<?php

namespace App\Exceptions;

use RuntimeException;

class QuotaExceededException extends RuntimeException
{
    public function __construct(
        public readonly string $metric,
        public readonly int $used,
        public readonly int $limit,
        string $message = '',
    ) {
        parent::__construct($message !== '' ? $message : "Plan quota exceeded for {$metric} ({$used}/{$limit}).");
    }
}
