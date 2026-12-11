<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Tests\Unit;

use MyFlash\ImportKit\DTO\RowError;
use MyFlash\ImportKit\Reports\ErrorCsvWriter;
use MyFlash\ImportKit\Tests\TestCase;

final class ErrorCsvWriterTest extends TestCase
{
    public function test_it_writes_errors_as_csv(): void
    {
        $writer = new ErrorCsvWriter;
        $csv = $writer->toString([
            new RowError(3, 'Name is required.', ['name' => '', 'email' => 'a@b.test']),
            new RowError(4, 'Email already exists.', ['name' => 'Bob']),
        ]);

        $this->assertStringContainsString('"Row Number","Error Message","Raw Data"', $csv);
        $this->assertStringContainsString('3,"Name is required."', $csv);
        $this->assertStringContainsString('4,"Email already exists."', $csv);

        $lines = array_values(array_filter(explode("\n", trim($csv))));
        $firstRow = str_getcsv($lines[1], ',', '"', '');

        $this->assertSame([
            'name' => '',
            'email' => 'a@b.test',
        ], json_decode($firstRow[2], true));
    }
}
