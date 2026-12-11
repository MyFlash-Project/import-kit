<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\DTO;

final class ParsedRow
{
    /**
     * @param  array<int, mixed>  $values
     */
    public function __construct(
        public readonly int $rowNumber,
        public readonly array $values,
    ) {}
}
