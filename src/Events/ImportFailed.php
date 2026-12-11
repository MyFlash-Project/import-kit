<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Events;

use Illuminate\Foundation\Bus\Dispatchable;
use Throwable;

final class ImportFailed
{
    use Dispatchable;

    public function __construct(
        public readonly int|string $batchId,
        public readonly ?Throwable $exception = null,
    ) {}
}
