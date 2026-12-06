<?php

namespace App\Exceptions;

use RuntimeException;

class QuotaExceededException extends RuntimeException
{
    public function __construct(
        public readonly int $requiredBytes,
        public readonly int $availableBytes,
        string $message = 'Sisa kuota penyimpanan Anda tidak mencukupi untuk file ini.',
    ) {
        parent::__construct($message);
    }
}
