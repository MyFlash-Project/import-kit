<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Template;

use Illuminate\Support\Str;
use MyFlash\ImportKit\Contracts\ImportDefinition;
use MyFlash\ImportKit\Contracts\TemplateBuilder;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\Exceptions\MissingSpreadsheetDependencyException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class ExcelTemplateBuilder implements TemplateBuilder
{
    public function build(ImportDefinition $definition, ImportContext $context): string
    {
        if (! class_exists(Spreadsheet::class)) {
            throw MissingSpreadsheetDependencyException::make();
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(Str::limit($definition->name(), 31, ''));

        $columns = $definition->columns();
        $lastColumn = Coordinate::stringFromColumnIndex(max(1, count($columns)));

        foreach ($columns as $index => $column) {
            $letter = Coordinate::stringFromColumnIndex($index + 1);

            $sheet->setCellValue($letter.'1', $column->header);
            $sheet->setCellValue($letter.'2', $column->instruction ?? '');

            if ($column->required) {
                $sheet->getStyle($letter.'1:'.$letter.'2')->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FEF3C7'],
                    ],
                ]);
            }

            if ($column->date) {
                $sheet->getStyle($letter.':'.$letter)
                    ->getNumberFormat()
                    ->setFormatCode($column->dateFormat ?? 'yyyy-mm-dd');
            }
        }

        $sheet->freezePane('A3');
        $sheet->setAutoFilter('A1:'.$lastColumn.'1');
        $sheet->getSheetView()->setZoomScale(110);

        $sheet->getStyle('A1:'.$lastColumn.'1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $sheet->getStyle('A2:'.$lastColumn.'2')->applyFromArray([
            'font' => ['italic' => true, 'color' => ['rgb' => '6B7280']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F3F4F6']],
            'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $sheet->getStyle('A3:'.$lastColumn.'1000')->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        foreach (range('A', $lastColumn) as $letter) {
            $sheet->getColumnDimension($letter)->setAutoSize(true);
        }

        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getRowDimension(2)->setRowHeight(36);

        $lookupColumns = $this->addReferenceSheet($spreadsheet, $definition);
        $this->addInstructionSheet($spreadsheet, $definition);

        foreach ($columns as $index => $column) {
            if ($column->lookup === null || ! isset($lookupColumns[$column->lookup])) {
                continue;
            }

            $letter = Coordinate::stringFromColumnIndex($index + 1);
            $lookup = $lookupColumns[$column->lookup];

            $this->applyLookupValidation(
                sheet: $sheet,
                column: $letter,
                referenceColumn: $lookup['column'],
                lastRow: $lookup['last_row'],
                required: $column->required,
            );
        }

        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        $tempPath = tempnam(sys_get_temp_dir(), 'import-kit-');

        if ($tempPath === false) {
            throw new \RuntimeException('Unable to create a temporary template file.');
        }

        $writer->save($tempPath);
        $contents = file_get_contents($tempPath);
        @unlink($tempPath);
        $spreadsheet->disconnectWorksheets();

        if ($contents === false) {
            throw new \RuntimeException('Unable to read the generated template.');
        }

        return $contents;
    }

    /**
     * @return array<string, array{column: string, last_row: int}>
     */
    private function addReferenceSheet(Spreadsheet $spreadsheet, ImportDefinition $definition): array
    {
        $lookups = $definition->templateLookups();

        if ($lookups === []) {
            return [];
        }

        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Reference');
        $columns = [];

        $index = 0;

        foreach ($lookups as $name => $values) {
            $letter = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValue($letter.'1', (string) $name);

            $row = 2;

            foreach ($values as $value) {
                $sheet->setCellValue($letter.$row, $value);
                $row++;
            }

            $columns[(string) $name] = [
                'column' => $letter,
                'last_row' => max(2, $row - 1),
            ];

            $sheet->getColumnDimension($letter)->setAutoSize(true);
            $index++;
        }

        $sheet->getStyle('A1:'.Coordinate::stringFromColumnIndex(max(1, $index)).'1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
        ]);

        return $columns;
    }

    private function addInstructionSheet(Spreadsheet $spreadsheet, ImportDefinition $definition): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Instructions');

        $sheet->setCellValue('A1', 'Column');
        $sheet->setCellValue('B1', 'Description');
        $sheet->setCellValue('C1', 'Required');

        $row = 2;

        foreach ($definition->columns() as $column) {
            $sheet->setCellValue('A'.$row, $column->header);
            $sheet->setCellValue('B'.$row, $column->instruction ?? '');
            $sheet->setCellValue('C'.$row, $column->required ? 'Yes' : 'No');
            $row++;
        }

        $sheet->getStyle('A1:C1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
        ]);

        $sheet->getStyle('A2:C'.max(2, $row - 1))->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_TOP],
        ]);

        foreach (['A', 'B', 'C'] as $letter) {
            $sheet->getColumnDimension($letter)->setAutoSize(true);
        }
    }

    private function applyLookupValidation(
        Worksheet $sheet,
        string $column,
        string $referenceColumn,
        int $lastRow,
        bool $required,
    ): void {
        $formula = "'Reference'!\$".$referenceColumn.'$2:$'.$referenceColumn.'$'.$lastRow;

        for ($row = 3; $row <= 1000; $row++) {
            $validation = $sheet->getCell($column.$row)->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setErrorStyle(DataValidation::STYLE_STOP);
            $validation->setAllowBlank(! $required);
            $validation->setShowDropDown(true);
            $validation->setShowErrorMessage(true);
            $validation->setErrorTitle('Invalid value');
            $validation->setError('Choose a value from the Reference sheet.');
            $validation->setFormula1($formula);
        }
    }
}
