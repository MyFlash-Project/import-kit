<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Parsers;

use MyFlash\ImportKit\Contracts\Parser;
use MyFlash\ImportKit\DTO\ParsedRow;
use MyFlash\ImportKit\DTO\ParseResult;
use MyFlash\ImportKit\Exceptions\ImportException;
use MyFlash\ImportKit\Exceptions\MissingSpreadsheetDependencyException;
use PhpOffice\PhpSpreadsheet\IOFactory;

final class SpreadsheetParser implements Parser
{
    public function supports(string $extension): bool
    {
        return in_array(strtolower($extension), ['xlsx', 'xls', 'ods'], true);
    }

    public function parse(string $path, string $extension): ParseResult
    {
        if (! class_exists(IOFactory::class)) {
            throw MissingSpreadsheetDependencyException::make();
        }

        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($path);
        } catch (\Throwable $exception) {
            throw new ImportException('Unable to read spreadsheet file.', 0, $exception);
        }

        $sheet = $spreadsheet->getActiveSheet();
        $rawRows = $sheet->toArray('', true, true, false);

        if ($rawRows === [] || $rawRows[0] === []) {
            return new ParseResult([], [], [], ',', 'spreadsheet');
        }

        $header = array_shift($rawRows);
        $headers = array_map(
            static fn (mixed $value): string => trim((string) $value, "\xEF\xBB\xBF \t\n\r\0\x0B"),
            $header,
        );

        $expectedColumns = count($headers);
        $rows = [];

        foreach ($rawRows as $index => $values) {
            if ($this->isEmptyRow($values)) {
                continue;
            }

            $values = array_slice(
                array_pad($values, $expectedColumns, ''),
                0,
                $expectedColumns,
            );

            $rows[] = new ParsedRow($index + 2, array_values($values));
        }

        return new ParseResult($headers, $rows, [], ',', 'spreadsheet');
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
