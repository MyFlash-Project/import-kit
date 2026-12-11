<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Exceptions;

final class BatchNotFoundException extends ImportException
{
    public static function make(int|string $id): self
    {
        return new self(__('import-kit::validation.batch_not_found', ['id' => $id]));
    }
}
