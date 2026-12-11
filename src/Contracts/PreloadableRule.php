<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Contracts;

use MyFlash\ImportKit\DTO\ImportContext;

interface PreloadableRule
{
    public function preload(ImportContext $context): void;
}
