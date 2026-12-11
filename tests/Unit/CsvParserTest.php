<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Tests\Unit;

use MyFlash\ImportKit\Exceptions\UnsupportedFileTypeException;
use MyFlash\ImportKit\Parsers\CsvParser;
use MyFlash\ImportKit\Parsers\ParserFactory;
use MyFlash\ImportKit\Tests\TestCase;

final class CsvParserTest extends TestCase
{
    public function test_it_parses_csv_with_bom_quotes_and_auto_detected_delimiter(): void
    {
        $path = $this->tempFile("\xEF\xBB\xBFName;Email\n\"Doe, John\";john@example.com\n\nJane;jane@example.com\n");

        $result = (new CsvParser)->parse($path, 'csv');

        $this->assertSame(';', $result->delimiter);
        $this->assertSame(['Name', 'Email'], $result->headers);
        $this->assertCount(2, $result->rows);
        $this->assertSame(2, $result->rows[0]->rowNumber);
        $this->assertSame('Doe, John', $result->rows[0]->values[0]);
        $this->assertSame(4, $result->rows[1]->rowNumber);

        @unlink($path);
    }

    public function test_it_reports_rows_with_a_mismatched_column_count(): void
    {
        $path = $this->tempFile("Name,Email\nBob\nAlice,alice@example.com\n");

        $result = (new CsvParser)->parse($path, 'csv');

        $this->assertCount(1, $result->rows);
        $this->assertCount(1, $result->skipped);
        $this->assertSame(2, $result->skipped[0]->rowNumber);
        $this->assertStringContainsString('expected 2', $result->skipped[0]->message);

        @unlink($path);
    }

    public function test_it_rejects_unsupported_extensions(): void
    {
        $this->expectException(UnsupportedFileTypeException::class);

        ParserFactory::fromConfig([])->forExtension('pdf');
    }
}
