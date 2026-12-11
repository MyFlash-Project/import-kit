<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Contracts;

use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ValidationError;

/**
 * Optional hook for domain-specific validation that cannot be expressed
 * with the built-in rule objects, such as checking package names against
 * tenant-scoped database rows.
 */
interface RowValidator
{
    /**
     * Called once before the first row is validated. Use this to preload
     * lookup data and avoid N+1 queries.
     */
    public function preload(ImportContext $context): void;

    /**
     * @param  array<string, mixed>  $row
     * @return array<int, ValidationError|string>
     */
    public function validate(array $row, ImportContext $context): array;
}
