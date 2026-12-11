<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Contracts;

interface ResettableRule
{
    public function reset(): void;
}
