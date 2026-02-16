<?php

namespace App\Exception;

class ValidationException extends \RuntimeException
{
    /** @param array<array{field: string, message: string}> $details */
    public function __construct(
        string $message,
        private readonly array $details = [],
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    /** @return array<array{field: string, message: string}> */
    public function getDetails(): array
    {
        return $this->details;
    }
}
