<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\DTO;

final class ParsedImport
{
    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, RowError>  $skipped
     * @param  array<int, string>  $missingColumns
     * @param  array<int, string>  $duplicateColumns
     * @param  array<int, string>  $unknownColumns
     */
    public function __construct(
        public readonly array $rows,
        public readonly array $skipped,
        public readonly array $missingColumns,
        public readonly array $duplicateColumns,
        public readonly array $unknownColumns,
        public readonly string $format,
        public readonly string $delimiter,
        public readonly int $totalRows,
    ) {}

    public function hasHeaderErrors(): bool
    {
        return $this->missingColumns !== [] || $this->duplicateColumns !== [];
    }
}
