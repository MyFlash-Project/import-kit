<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Validation\Rules;

use MyFlash\ImportKit\Contracts\Rule;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ValidationError;

final class MinLength implements Rule
{
    public function __construct(
        private readonly int $min,
        private readonly string $messageKey = 'import-kit::validation.min_length',
    ) {}

    public function validate(mixed $value, array $row, ImportContext $context): ?ValidationError
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        if (mb_strlen((string) $value) < $this->min) {
            return new ValidationError($this->messageKey, ['min' => $this->min]);
        }

        return null;
    }
}
