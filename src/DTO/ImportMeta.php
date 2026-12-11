<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\DTO;

final class ImportMeta
{
    /**
     * @param  array<string, mixed>  $options
     */
    public function __construct(
        public readonly string $fileName,
        public readonly ?string $filePath = null,
        public readonly ?int $totalRows = null,
        public readonly int|string|null $createdBy = null,
        public readonly array $options = [],
    ) {}
}
