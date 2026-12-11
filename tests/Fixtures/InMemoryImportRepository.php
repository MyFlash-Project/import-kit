<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Tests\Fixtures;

use MyFlash\ImportKit\Contracts\ImportRepository;
use MyFlash\ImportKit\DTO\ImportBatch;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ImportMeta;
use MyFlash\ImportKit\DTO\RowError;
use RuntimeException;

final class InMemoryImportRepository implements ImportRepository
{
    private int $nextId = 1;

    /**
     * @var array<int, ImportBatch>
     */
    private array $batches = [];

    /**
     * @var array<int, array<int, RowError>>
     */
    private array $errors = [];

    public function create(ImportContext $context, ImportMeta $meta): ImportBatch
    {
        $id = $this->nextId++;
        $batch = new ImportBatch(
            id: $id,
            status: ImportBatch::STATUS_PENDING,
            totalRows: $meta->totalRows ?? 0,
        );

        $this->batches[$id] = $batch;

        return $batch;
    }

    public function find(int|string $batchId): ?ImportBatch
    {
        return $this->batches[(int) $batchId] ?? null;
    }

    public function markProcessing(int|string $batchId): void
    {
        $this->update($batchId, [
            'status' => ImportBatch::STATUS_PROCESSING,
            'startedAt' => new \DateTimeImmutable,
        ]);
    }

    public function updateProgress(int|string $batchId, int $processed): void
    {
        $this->update($batchId, ['processedRows' => $processed]);
    }

    public function incrementSuccessful(int|string $batchId): void
    {
        $batch = $this->batch($batchId);
        $this->update($batchId, ['successfulRows' => $batch->successfulRows + 1]);
    }

    public function incrementFailed(int|string $batchId): void
    {
        $batch = $this->batch($batchId);
        $this->update($batchId, ['failedRows' => $batch->failedRows + 1]);
    }

    public function saveError(int|string $batchId, RowError $error): void
    {
        $this->errors[(int) $batchId][] = $error;
    }

    /**
     * @return array<int, RowError>
     */
    public function errors(int|string $batchId): iterable
    {
        return $this->errors[(int) $batchId] ?? [];
    }

    public function markCompleted(int|string $batchId, bool $withErrors): void
    {
        $this->update($batchId, [
            'status' => $withErrors
                ? ImportBatch::STATUS_COMPLETED_WITH_ERRORS
                : ImportBatch::STATUS_COMPLETED,
            'completedAt' => new \DateTimeImmutable,
        ]);
    }

    public function markFailed(int|string $batchId, ?string $message = null): void
    {
        $this->update($batchId, [
            'status' => ImportBatch::STATUS_FAILED,
            'completedAt' => new \DateTimeImmutable,
        ]);
    }

    private function batch(int|string $batchId): ImportBatch
    {
        return $this->batches[(int) $batchId]
            ?? throw new RuntimeException('Batch not found: '.$batchId);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function update(int|string $batchId, array $changes): void
    {
        $batch = $this->batch($batchId);

        $this->batches[(int) $batchId] = new ImportBatch(
            id: $batch->id,
            status: $changes['status'] ?? $batch->status,
            totalRows: $batch->totalRows,
            processedRows: $changes['processedRows'] ?? $batch->processedRows,
            successfulRows: $changes['successfulRows'] ?? $batch->successfulRows,
            failedRows: $changes['failedRows'] ?? $batch->failedRows,
            startedAt: $changes['startedAt'] ?? $batch->startedAt,
            completedAt: $changes['completedAt'] ?? $batch->completedAt,
        );
    }
}
