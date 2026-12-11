<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Parsers;

use MyFlash\ImportKit\Contracts\Parser;
use MyFlash\ImportKit\DTO\ParsedRow;
use MyFlash\ImportKit\DTO\ParseResult;
use MyFlash\ImportKit\DTO\RowError;
use MyFlash\ImportKit\Exceptions\ImportException;

final class CsvParser implements Parser
{
    /**
     * @param  array<int, string>  $delimiters
     */
    public function __construct(
        private readonly array $delimiters = [',', ';', '|', "\t"],
        private readonly int $sampleBytes = 4096,
    ) {}

    public function supports(string $extension): bool
    {
        return in_array(strtolower($extension), ['csv', 'txt'], true);
    }

    public function parse(string $path, string $extension): ParseResult
    {
        $delimiter = $this->detectDelimiter($path);
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new ImportException("Unable to open CSV file [{$path}].");
        }

        $header = fgetcsv($handle, 0, $delimiter, '"', '');

        if ($header === false) {
            fclose($handle);

            return new ParseResult([], [], [], $delimiter, 'csv');
        }

        $headers = array_map(
            static fn (mixed $value): string => trim((string) $value, "\xEF\xBB\xBF \t\n\r\0\x0B"),
            $header,
        );

        $expectedColumns = count($headers);
        $rows = [];
        $skipped = [];
        $rowNumber = 1;

        while (($values = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $rowNumber++;

            if ($this->isEmptyRow($values)) {
                continue;
            }

            if (count($values) !== $expectedColumns) {
                $skipped[] = new RowError(
                    rowNumber: $rowNumber,
                    message: __('import-kit::validation.column_mismatch', [
                        'row' => $rowNumber,
                        'expected' => $expectedColumns,
                        'actual' => count($values),
                    ]),
                    raw: $values,
                );

                continue;
            }

            $rows[] = new ParsedRow($rowNumber, $values);
        }

        fclose($handle);

        return new ParseResult($headers, $rows, $skipped, $delimiter, 'csv');
    }

    private function detectDelimiter(string $path): string
    {
        $sample = file_get_contents($path, false, null, 0, $this->sampleBytes) ?: '';
        $bestDelimiter = $this->delimiters[0] ?? ',';
        $bestCount = -1;

        foreach ($this->delimiters as $delimiter) {
            $count = substr_count($sample, $delimiter);

            if ($count > $bestCount) {
                $bestCount = $count;
                $bestDelimiter = $delimiter;
            }
        }

        return $bestDelimiter;
    }

    /**
     * @param  array<int, mixed>  $values
     */
    private function isEmptyRow(array $values): bool
    {
        foreach ($values as $value) {
            if ($value !== null && trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }
}
