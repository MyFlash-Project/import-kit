<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Validation\Rules;

use Closure;
use MyFlash\ImportKit\Contracts\PreloadableRule;
use MyFlash\ImportKit\Contracts\ResettableRule;
use MyFlash\ImportKit\Contracts\Rule;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ValidationError;

final class UniqueInDatabase implements PreloadableRule, ResettableRule, Rule
{
    /**
     * @var array<string, true>
     */
    private array $existing = [];

    /**
     * @param  Closure(ImportContext): iterable<int, string|int|float>  $existingValues
     */
    public function __construct(
        private readonly Closure $existingValues,
        private readonly string $messageKey = 'import-kit::validation.unique_in_database',
    ) {}

    public function preload(ImportContext $context): void
    {
        $this->existing = [];

        foreach (($this->existingValues)($context) as $value) {
            $this->existing[trim((string) $value)] = true;
        }
    }

    public function validate(mixed $value, array $row, ImportContext $context): ?ValidationError
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        if (isset($this->existing[trim((string) $value)])) {
            return new ValidationError($this->messageKey);
        }

        return null;
    }

    public function reset(): void
    {
        $this->existing = [];
    }
}
