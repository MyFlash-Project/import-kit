<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Tests\Fixtures;

use MyFlash\ImportKit\Contracts\RowPersister;
use MyFlash\ImportKit\DTO\ImportContext;
use RuntimeException;

final class TestPersister implements RowPersister
{
    /**
     * @var array<int, array<string, mixed>>
     */
    public array $rows = [];

    public ?string $failOnName = null;

    public function persist(array $row, ImportContext $context): void
    {
        if ($this->failOnName !== null && ($row['name'] ?? null) === $this->failOnName) {
            throw new RuntimeException('Persist failed for '.$this->failOnName);
        }

        $this->rows[] = $row;
    }
}
