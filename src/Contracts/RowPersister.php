<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Contracts;

use MyFlash\ImportKit\DTO\ImportContext;

interface RowPersister
{
    /**
     * Persist one validated row. The package wraps this call in a database
     * transaction by default; throw an exception to mark the row as failed.
     *
     * @param  array<string, mixed>  $row
     */
    public function persist(array $row, ImportContext $context): void;
}
