<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Support;

use MyFlash\ImportKit\Contracts\ImportDefinition;
use MyFlash\ImportKit\DTO\HeaderMapping;

final class HeaderMapper
{
    /**
     * Map the raw header row to the definition's internal keys.
     *
     * @param  array<int, mixed>  $headers
     */
    public function map(array $headers, ImportDefinition $definition): HeaderMapping
    {
        $lookup = [];

        foreach ($definition->columns() as $column) {
            $labels = array_merge([$column->header, $column->key], $column->aliases);

            foreach ($labels as $label) {
                $lookup[$this->normalize((string) $label)] = $column->key;
            }
        }

        $keys = [];
        $unknown = [];
        $duplicates = [];
        $seen = [];

        foreach ($headers as $header) {
            $normalized = $this->normalize((string) $header);

            if (isset($lookup[$normalized])) {
                $key = $lookup[$normalized];

                if (isset($seen[$key])) {
                    $duplicates[$key] = $key;
                }

                $seen[$key] = true;
                $keys[] = $key;

                continue;
            }

            $keys[] = $normalized !== '' ? $normalized : 'column_'.(count($keys) + 1);
            $unknown[] = (string) $header;
        }

        $missing = [];

        foreach ($definition->columns() as $column) {
            if ($column->required && ! in_array($column->key, $keys, true)) {
                $missing[] = $column->header;
            }
        }

        return new HeaderMapping(
            keys: $keys,
            unknown: $unknown,
            missing: $missing,
            duplicates: array_values($duplicates),
        );
    }

    public function normalize(string $value): string
    {
        $value = preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
        $value = trim($value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return mb_strtolower($value);
    }
}
