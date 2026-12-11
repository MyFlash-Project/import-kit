<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Exceptions;

final class MissingSpreadsheetDependencyException extends ImportException
{
    public static function make(): self
    {
        return new self(__('import-kit::validation.missing_spreadsheet_dependency'));
    }
}
