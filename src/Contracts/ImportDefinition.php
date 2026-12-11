<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Contracts;

use MyFlash\ImportKit\Definitions\Column;
use MyFlash\ImportKit\DTO\ImportContext;

interface ImportDefinition
{
    /**
     * Stable identifier used for logging and template names.
     */
    public function key(): string;

    /**
     * Human-readable name shown in templates and previews.
     */
    public function name(): string;

    /**
     * Ordered columns that make up the import file.
     *
     * @return array<int, Column>
     */
    public function columns(): array;

    /**
     * Values used to build dropdowns on the generated Excel template.
     *
     * @return array<string, array<int, string|int|float>>
     */
    public function templateLookups(): array;

    /**
     * Return true to silently skip a row, for example a template instruction
     * row or a blank separator row.
     *
     * @param  array<string, mixed>  $row
     */
    public function shouldSkipRow(array $row, int $rowNumber): bool;

    /**
     * Normalize a row before validation. The row already contains the
     * internal keys declared by columns().
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function transform(array $row, ImportContext $context): array;
}
