<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\DTO;

use ArrayAccess;
use Illuminate\Contracts\Support\Arrayable;
use LogicException;

/**
 * @implements ArrayAccess<string, mixed>
 */
final class ImportContext implements Arrayable, ArrayAccess
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(private readonly array $attributes = []) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function make(array $attributes = []): self
    {
        return new self($attributes);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->attributes[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function with(array $attributes): self
    {
        return new self(array_merge($this->attributes, $attributes));
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->attributes;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->attributes;
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->attributes[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->attributes[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new LogicException('ImportContext is immutable.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new LogicException('ImportContext is immutable.');
    }
}
