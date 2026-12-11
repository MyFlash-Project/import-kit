<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Validation\Rules;

use MyFlash\ImportKit\Contracts\ResettableRule;
use MyFlash\ImportKit\Contracts\Rule;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ValidationError;

final class UniqueInFile implements ResettableRule, Rule
{
    /**
     * @var array<string, int>
     */
    private array $seen = [];

    public function __construct(
        private readonly string $messageKey = 'import-kit::validation.unique_in_file',
    ) {}

    public function validate(mixed $value, array $row, ImportContext $context): ?ValidationError
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        $normalized = trim((string) $value);
        $rowNumber = (int) ($row['_row_number'] ?? 0);

        if (isset($this->seen[$normalized])) {
            return new ValidationError($this->messageKey, [
                'row' => $this->seen[$normalized],
            ]);
        }

        $this->seen[$normalized] = $rowNumber;

        return null;
    }

    public function reset(): void
    {
        $this->seen = [];
    }
}
