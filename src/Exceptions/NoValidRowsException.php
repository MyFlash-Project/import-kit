<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Exceptions;

use MyFlash\ImportKit\DTO\ValidationResult;

final class NoValidRowsException extends ImportException
{
    public function __construct(public readonly ValidationResult $validation)
    {
        parent::__construct(__('import-kit::validation.no_valid_rows'));
    }
}
