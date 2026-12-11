<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Validation\Rules;

use MyFlash\ImportKit\Contracts\Rule;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ValidationError;

final class Required implements Rule
{
    public function __construct(
        private readonly string $messageKey = 'import-kit::validation.required',
    ) {}

    public function validate(mixed $value, array $row, ImportContext $context): ?ValidationError
    {
        if ($value === null) {
            return new ValidationError($this->messageKey);
        }

        if (is_string($value) && trim($value) === '') {
            return new ValidationError($this->messageKey);
        }

        if (is_array($value) && $value === []) {
            return new ValidationError($this->messageKey);
        }

        return null;
    }
}
