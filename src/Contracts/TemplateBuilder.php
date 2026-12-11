<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Contracts;

use MyFlash\ImportKit\DTO\ImportContext;

interface TemplateBuilder
{
    /**
     * Build an Excel template and return the raw binary contents.
     */
    public function build(ImportDefinition $definition, ImportContext $context): string;
}
