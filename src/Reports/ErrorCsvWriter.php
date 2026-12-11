<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Reports;

use MyFlash\ImportKit\DTO\RowError;

final class ErrorCsvWriter
{
    /**
     * @param  array<int, string>  $headers
     */
    public function __construct(
        private readonly array $headers = ['Row Number', 'Error Message', 'Raw Data'],
    ) {}

    /**
     * @param  iterable<int, RowError>  $errors
     */
    public function toString(iterable $errors): string
    {
        $stream = fopen('php://temp', 'rb+');

        if ($stream === false) {
            return '';
        }

        $this->writeToStream($errors, $stream);

        rewind($stream);
        $contents = stream_get_contents($stream);

        fclose($stream);

        return $contents === false ? '' : $contents;
    }

    /**
     * @param  iterable<int, RowError>  $errors
     * @param  resource  $stream
     */
    public function writeToStream(iterable $errors, $stream): void
    {
        fputcsv($stream, $this->headers, ',', '"', '');

        foreach ($errors as $error) {
            fputcsv($stream, [
                $error->rowNumber,
                $error->message,
                json_encode(
                    $error->raw,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE,
                ),
            ], ',', '"', '');
        }
    }
}
