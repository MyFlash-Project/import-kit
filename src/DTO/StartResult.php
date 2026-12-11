<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\DTO;

final class StartResult
{
    public function __construct(
        public readonly ImportBatch $batch,
        public readonly string $payloadPath,
        public readonly int $totalRows,
        public readonly int $validRows,
        public readonly int $invalidRows,
    ) {}
}
