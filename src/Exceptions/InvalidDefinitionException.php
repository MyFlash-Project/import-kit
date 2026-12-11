<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Exceptions;

final class InvalidDefinitionException extends ImportException
{
    public static function make(string $class, string $contract): self
    {
        return new self(__('import-kit::validation.definition_invalid', [
            'class' => $class,
            'contract' => $contract,
        ]));
    }
}
