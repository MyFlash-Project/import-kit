<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\DTO;

final class ValidationResult
{
    public const GLOBAL_ROW = 0;

    /**
     * @param  array<int, array<string, mixed>>  $validData
     * @param  array<int, array<int, ValidationError>>  $errors
     * @param  array<int, RowError>  $skipped
     * @param  array<int, ValidationError>  $globalErrors
     */
    public function __construct(
        public readonly array $validData,
        public readonly int $validCount,
        public readonly int $invalidCount,
        public readonly array $errors,
        public readonly array $skipped = [],
        public readonly array $globalErrors = [],
    ) {}

    public function hasErrors(): bool
    {
        return $this->globalErrors !== [] || $this->errors !== [] || $this->skipped !== [];
    }

    /**
     * @return array<int, array<int, string>>
     */
    public function errorMessages(): array
    {
        $messages = [];

        foreach ($this->globalErrors as $error) {
            $messages[self::GLOBAL_ROW][] = $error->message();
        }

        foreach ($this->errors as $rowNumber => $errors) {
            foreach ($errors as $error) {
                $messages[$rowNumber][] = $error->message();
            }
        }

        foreach ($this->skipped as $skipped) {
            $messages[$skipped->rowNumber][] = $skipped->message;
        }

        ksort($messages);

        return $messages;
    }
}
