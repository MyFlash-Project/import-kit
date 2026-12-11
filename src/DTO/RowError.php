<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\DTO;

final class RowError
{
    /**
     * @param  array<string, mixed>|array<int, mixed>  $raw
     */
    public function __construct(
        public readonly int $rowNumber,
        public readonly string $message,
        public readonly array $raw = [],
        public readonly ?string $column = null,
    ) {}
}
