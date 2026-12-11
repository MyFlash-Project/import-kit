<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Contracts;

use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ValidationError;

interface Rule
{
    /**
     * @param  array<string, mixed>  $row
     */
    public function validate(mixed $value, array $row, ImportContext $context): ?ValidationError;
}
