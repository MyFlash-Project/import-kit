<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Validation\Rules;

use MyFlash\ImportKit\Contracts\Rule;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ValidationError;

final class MaxLength implements Rule
{
    public function __construct(
        private readonly int $max,
        private readonly string $messageKey = 'import-kit::validation.max_length',
    ) {}

    public function validate(mixed $value, array $row, ImportContext $context): ?ValidationError
    {
        if ($value === null) {
            return null;
        }

        if (mb_strlen((string) $value) > $this->max) {
            return new ValidationError($this->messageKey, ['max' => $this->max]);
        }

        return null;
    }
}
