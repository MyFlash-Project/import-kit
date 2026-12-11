<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Validation\Rules;

use MyFlash\ImportKit\Contracts\Rule;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ValidationError;

final class NumericRange implements Rule
{
    public function __construct(
        private readonly int|float|null $min = null,
        private readonly int|float|null $max = null,
        private readonly string $messageKey = 'import-kit::validation.numeric_range',
    ) {}

    public function validate(mixed $value, array $row, ImportContext $context): ?ValidationError
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        if (! is_numeric($value)) {
            return $this->error();
        }

        $number = (float) $value;

        if ($this->min !== null && $number < $this->min) {
            return $this->error();
        }

        if ($this->max !== null && $number > $this->max) {
            return $this->error();
        }

        return null;
    }

    private function error(): ValidationError
    {
        return new ValidationError($this->messageKey, [
            'min' => $this->min ?? '-',
            'max' => $this->max ?? '-',
        ]);
    }
}
