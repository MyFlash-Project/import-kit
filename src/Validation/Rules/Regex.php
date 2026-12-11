<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Validation\Rules;

use MyFlash\ImportKit\Contracts\Rule;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ValidationError;

final class Regex implements Rule
{
    public function __construct(
        private readonly string $pattern,
        private readonly string $messageKey = 'import-kit::validation.regex',
    ) {}

    public function validate(mixed $value, array $row, ImportContext $context): ?ValidationError
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        if (preg_match($this->pattern, (string) $value) !== 1) {
            return new ValidationError($this->messageKey);
        }

        return null;
    }
}
