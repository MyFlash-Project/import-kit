<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Validation\Rules;

use Closure;
use MyFlash\ImportKit\Contracts\Rule;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ValidationError;

final class InList implements Rule
{
    /**
     * @param  array<int, string|int|float>|Closure(ImportContext): array<int, string|int|float>  $values
     */
    public function __construct(
        private readonly array|Closure $values,
        private readonly string $messageKey = 'import-kit::validation.in_list',
    ) {}

    public function validate(mixed $value, array $row, ImportContext $context): ?ValidationError
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        $values = $this->values instanceof Closure
            ? ($this->values)($context)
            : $this->values;

        $values = array_map(static fn (mixed $item): string => trim((string) $item), $values);

        if (! in_array(trim((string) $value), $values, true)) {
            return new ValidationError($this->messageKey, [
                'values' => implode(', ', $values),
            ]);
        }

        return null;
    }
}
