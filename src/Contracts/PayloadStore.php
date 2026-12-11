<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Contracts;

interface PayloadStore
{
    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function put(string $path, array $rows): void;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function get(string $path): array;

    public function delete(string $path): void;

    public function exists(string $path): bool;
}
