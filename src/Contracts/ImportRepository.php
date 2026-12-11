<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Contracts;

use MyFlash\ImportKit\DTO\ImportBatch;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ImportMeta;
use MyFlash\ImportKit\DTO\RowError;

/**
 * Storage adapter for import batches and row errors.
 *
 * The package deliberately does not own a database schema. Bind this
 * interface to an implementation that wraps your application's existing
 * tables (for example the current bulk_imports / bulk_import_errors tables).
 */
interface ImportRepository
{
    public function create(ImportContext $context, ImportMeta $meta): ImportBatch;

    public function find(int|string $batchId): ?ImportBatch;

    public function markProcessing(int|string $batchId): void;

    public function updateProgress(int|string $batchId, int $processed): void;

    public function incrementSuccessful(int|string $batchId): void;

    public function incrementFailed(int|string $batchId): void;

    public function saveError(int|string $batchId, RowError $error): void;

    /**
     * @return iterable<int, RowError>
     */
    public function errors(int|string $batchId): iterable;

    public function markCompleted(int|string $batchId, bool $withErrors): void;

    public function markFailed(int|string $batchId, ?string $message = null): void;
}
