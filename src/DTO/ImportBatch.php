<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\DTO;

use DateTimeInterface;

final class ImportBatch
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_COMPLETED_WITH_ERRORS = 'completed_with_errors';

    public const STATUS_FAILED = 'failed';

    public function __construct(
        public readonly int|string $id,
        public readonly string $status,
        public readonly int $totalRows,
        public readonly int $processedRows = 0,
        public readonly int $successfulRows = 0,
        public readonly int $failedRows = 0,
        public readonly ?DateTimeInterface $startedAt = null,
        public readonly ?DateTimeInterface $completedAt = null,
    ) {}

    public function isCompleted(): bool
    {
        return in_array($this->status, [
            self::STATUS_COMPLETED,
            self::STATUS_COMPLETED_WITH_ERRORS,
            self::STATUS_FAILED,
        ], true);
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_PROCESSING;
    }

    public function progressPercentage(): float
    {
        if ($this->totalRows === 0) {
            return 0.0;
        }

        return round(($this->processedRows / $this->totalRows) * 100, 1);
    }
}
