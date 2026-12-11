<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Contracts;

use MyFlash\ImportKit\DTO\ParseResult;

interface Parser
{
    public function supports(string $extension): bool;

    public function parse(string $path, string $extension): ParseResult;
}
