<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Definitions;

use MyFlash\ImportKit\Contracts\Rule;

final class Column
{
    /**
     * @param  array<int, string>  $aliases  Alternative header labels accepted for this column.
     * @param  array<int, Rule>  $rules
     */
    public function __construct(
        public string $header,
        public string $key,
        public ?string $instruction = null,
        public bool $required = false,
        public array $aliases = [],
        public array $rules = [],
        public bool $date = false,
        public ?string $dateFormat = null,
        public ?string $lookup = null,
    ) {}
}
