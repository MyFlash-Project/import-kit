<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Tests\Feature;

use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\Template\ExcelTemplateBuilder;
use MyFlash\ImportKit\Tests\Fixtures\TestDefinition;
use MyFlash\ImportKit\Tests\TestCase;
use PhpOffice\PhpSpreadsheet\IOFactory;

final class TemplateBuilderTest extends TestCase
{
    public function test_it_builds_an_excel_template_with_reference_and_instructions(): void
    {
        $contents = (new ExcelTemplateBuilder)->build(new TestDefinition, ImportContext::make());

        $this->assertStringStartsWith('PK', $contents);

        $path = $this->tempFile($contents, 'xlsx');
        $spreadsheet = IOFactory::load($path);

        $sheet = $spreadsheet->getSheet(0);

        $this->assertSame(
            ['Name', 'Email', 'Age', 'Code', 'Status', 'Date'],
            $sheet->rangeToArray('A1:F1')[0],
        );

        $this->assertSame('Full name', $sheet->getCell('A2')->getValue());
        $this->assertSame('Choose a value from the Reference sheet.', $sheet->getCell('E3')->getDataValidation()->getError());
        $this->assertStringContainsString("'Reference'!", $sheet->getCell('E3')->getDataValidation()->getFormula1());

        $reference = $spreadsheet->getSheetByName('Reference');

        $this->assertNotNull($reference);
        $this->assertSame('statuses', $reference->getCell('A1')->getValue());
        $this->assertSame('active', $reference->getCell('A2')->getValue());
        $this->assertSame('inactive', $reference->getCell('A3')->getValue());

        $instructions = $spreadsheet->getSheetByName('Instructions');

        $this->assertNotNull($instructions);
        $this->assertSame('Column', $instructions->getCell('A1')->getValue());

        $spreadsheet->disconnectWorksheets();
        @unlink($path);
    }
}
