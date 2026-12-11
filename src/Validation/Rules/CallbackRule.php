<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Validation\Rules;

use Closure;
use MyFlash\ImportKit\Contracts\Rule;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ValidationError;

final class CallbackRule implements Rule
{
    /**
     * @param  Closure(mixed, array<string, mixed>, ImportContext): (ValidationError|string|null)  $callback
     */
    public function __construct(private readonly Closure $callback) {}

    public function validate(mixed $value, array $row, ImportContext $context): ?ValidationError
    {
        $result = ($this->callback)($value, $row, $context);

        if ($result === null) {
            return null;
        }

        if ($result instanceof ValidationError) {
            return $result;
        }

        return new ValidationError($result);
    }
}
