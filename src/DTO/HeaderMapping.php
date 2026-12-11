<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\DTO;

final class HeaderMapping
{
    /**
     * @param  array<int, string>  $keys
     * @param  array<int, string>  $unknown
     * @param  array<int, string>  $missing
     * @param  array<int, string>  $duplicates
     */
    public function __construct(
        public readonly array $keys,
        public readonly array $unknown = [],
        public readonly array $missing = [],
        public readonly array $duplicates = [],
    ) {}
}
