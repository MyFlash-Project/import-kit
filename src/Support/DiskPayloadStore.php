<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Support;

use Illuminate\Support\Facades\Storage;
use JsonException;
use MyFlash\ImportKit\Contracts\PayloadStore;
use MyFlash\ImportKit\Exceptions\ImportException;
use MyFlash\ImportKit\Exceptions\PayloadNotFoundException;

final class DiskPayloadStore implements PayloadStore
{
    public function __construct(private readonly string $disk = 'local') {}

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function put(string $path, array $rows): void
    {
        try {
            $encoded = json_encode($rows, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new ImportException('Unable to encode import payload.', 0, $exception);
        }

        if (! Storage::disk($this->disk)->put($path, $encoded)) {
            throw new ImportException("Unable to write import payload to [{$path}].");
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function get(string $path): array
    {
        if (! $this->exists($path)) {
            throw PayloadNotFoundException::forPath($path);
        }

        try {
            /** @var mixed $decoded */
            $decoded = json_decode(Storage::disk($this->disk)->get($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new ImportException("Unable to decode import payload [{$path}].", 0, $exception);
        }

        if (! is_array($decoded)) {
            throw new ImportException("Import payload [{$path}] is not a list of rows.");
        }

        /** @var array<int, array<string, mixed>> $decoded */
        return $decoded;
    }

    public function delete(string $path): void
    {
        Storage::disk($this->disk)->delete($path);
    }

    public function exists(string $path): bool
    {
        return Storage::disk($this->disk)->exists($path);
    }
}
