<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\DTO;

final class ParseResult
{
    /**
     * @param  array<int, string>  $headers
     * @param  array<int, ParsedRow>  $rows
     * @param  array<int, RowError>  $skipped
     */
    public function __construct(
        public readonly array $headers,
        public readonly array $rows,
        public readonly array $skipped = [],
        public readonly string $delimiter = ',',
        public readonly string $format = 'csv',
    ) {}
}
