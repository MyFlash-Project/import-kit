<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\DTO;

use JsonSerializable;

final class ValidationError implements JsonSerializable
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function __construct(
        public readonly string $key,
        public readonly array $params = [],
        public readonly ?string $fallback = null,
    ) {}

    /**
     * Merge default parameters (for example the column label) without
     * overwriting parameters explicitly supplied by the rule.
     *
     * @param  array<string, mixed>  $defaults
     */
    public function withDefaults(array $defaults): self
    {
        return new self($this->key, array_merge($defaults, $this->params), $this->fallback);
    }

    public function message(): string
    {
        $message = __($this->key, $this->params);

        if ($message === $this->key && $this->fallback !== null) {
            return $this->fallback;
        }

        return $message;
    }

    /**
     * @return array{key: string, params: array<string, mixed>, message: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'key' => $this->key,
            'params' => $this->params,
            'message' => $this->message(),
        ];
    }
}
