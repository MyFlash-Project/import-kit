<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\DTO;

final class PreviewResult
{
    /**
     * @param  array<int, array<string, mixed>>  $preview
     * @param  array<int, array<int, string>>  $errors
     * @param  array<int, RowError>  $skipped
     */
    public function __construct(
        public readonly array $preview,
        public readonly int $totalRows,
        public readonly int $validRows,
        public readonly int $invalidRows,
        public readonly array $errors,
        public readonly array $skipped = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'preview' => $this->preview,
            'total_rows' => $this->totalRows,
            'valid_rows' => $this->validRows,
            'invalid_rows' => $this->invalidRows,
            'errors' => $this->errors,
            'skipped_rows' => array_map(
                fn (RowError $error): array => [
                    'row' => $error->rowNumber,
                    'message' => $error->message,
                ],
                $this->skipped,
            ),
        ];
    }
}
