<?php

declare(strict_types=1);

namespace App\Exception;

class ValidationException extends \RuntimeException
{
    /**
     * @param array<string> $errors
     */
    public function __construct(
        private readonly array $errors,
        string $message = 'Validation failed',
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    /**
     * @return array<string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
