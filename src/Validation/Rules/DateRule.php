<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Validation\Rules;

use DateTimeImmutable;
use DateTimeInterface;
use MyFlash\ImportKit\Contracts\Rule;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ValidationError;

final class DateRule implements Rule
{
    /**
     * @param  array<int, string>  $formats
     */
    public function __construct(
        private readonly array $formats = ['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d', 'Y-m-d H:i:s'],
        private readonly string $messageKey = 'import-kit::validation.date',
    ) {}

    public function validate(mixed $value, array $row, ImportContext $context): ?ValidationError
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return null;
        }

        $value = (string) $value;

        if ($this->formats === []) {
            return strtotime($value) === false
                ? new ValidationError($this->messageKey)
                : null;
        }

        foreach ($this->formats as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $value);
            $errors = DateTimeImmutable::getLastErrors();

            if ($date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return null;
            }
        }

        return new ValidationError($this->messageKey);
    }
}
