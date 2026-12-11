<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Exceptions;

final class PayloadNotFoundException extends ImportException
{
    public static function forPath(string $path): self
    {
        return new self(__('import-kit::validation.payload_not_found', ['path' => $path]));
    }
}
