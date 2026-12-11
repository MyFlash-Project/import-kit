<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Definitions;

use Illuminate\Support\Str;
use MyFlash\ImportKit\Contracts\ImportDefinition;
use MyFlash\ImportKit\DTO\ImportContext;

abstract class AbstractImportDefinition implements ImportDefinition
{
    public function name(): string
    {
        return Str::headline($this->key());
    }

    /**
     * @return array<string, array<int, string|int|float>>
     */
    public function templateLookups(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public function shouldSkipRow(array $row, int $rowNumber): bool
    {
        return false;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function transform(array $row, ImportContext $context): array
    {
        return $row;
    }

    /**
     * @return array<int, string>
     */
    public function requiredHeaders(): array
    {
        $headers = [];

        foreach ($this->columns() as $column) {
            if ($column->required) {
                $headers[] = $column->header;
            }
        }

        return $headers;
    }

    /**
     * @return array<string, Column>
     */
    public function columnsByKey(): array
    {
        $columns = [];

        foreach ($this->columns() as $column) {
            $columns[$column->key] = $column;
        }

        return $columns;
    }
}
