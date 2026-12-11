<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Exceptions;

final class UnsupportedFileTypeException extends ImportException
{
    public static function make(string $extension): self
    {
        return new self(__('import-kit::validation.unsupported_file_type', [
            'extension' => $extension,
        ]));
    }
}
