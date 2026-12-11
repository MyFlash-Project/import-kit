<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Events;

use Illuminate\Foundation\Bus\Dispatchable;

final class RowFailed
{
    use Dispatchable;

    public function __construct(
        public readonly int|string $batchId,
        public readonly int $rowNumber,
        public readonly string $message,
    ) {}
}
