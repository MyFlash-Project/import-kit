<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Exceptions;

use MyFlash\ImportKit\DTO\ValidationResult;

final class InvalidImportException extends ImportException
{
    public function __construct(public readonly ValidationResult $validation, string $message = '')
    {
        parent::__construct($message !== '' ? $message : __('import-kit::validation.invalid_file'));
    }
}
