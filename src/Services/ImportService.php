<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Services;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use MyFlash\ImportKit\Contracts\ImportDefinition;
use MyFlash\ImportKit\Contracts\ImportRepository;
use MyFlash\ImportKit\Contracts\PayloadStore;
use MyFlash\ImportKit\Contracts\RowPersister;
use MyFlash\ImportKit\Contracts\RowValidator;
use MyFlash\ImportKit\DTO\ImportBatch;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ImportMeta;
use MyFlash\ImportKit\DTO\ParsedImport;
use MyFlash\ImportKit\DTO\PreviewResult;
use MyFlash\ImportKit\DTO\RowError;
use MyFlash\ImportKit\DTO\StartResult;
use MyFlash\ImportKit\DTO\ValidationError;
use MyFlash\ImportKit\DTO\ValidationResult;
use MyFlash\ImportKit\Events\ImportCompleted;
use MyFlash\ImportKit\Events\ImportFailed;
use MyFlash\ImportKit\Events\ImportStarted;
use MyFlash\ImportKit\Events\RowFailed;
use MyFlash\ImportKit\Exceptions\BatchNotFoundException;
use MyFlash\ImportKit\Exceptions\ImportException;
use MyFlash\ImportKit\Exceptions\InvalidImportException;
use MyFlash\ImportKit\Exceptions\NoValidRowsException;
use MyFlash\ImportKit\Jobs\ProcessImportJob;
use MyFlash\ImportKit\Parsers\ParserFactory;
use MyFlash\ImportKit\Reports\ErrorCsvWriter;
use MyFlash\ImportKit\Support\HeaderMapper;
use MyFlash\ImportKit\Validation\Validator;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

final class ImportService
{
    public function __construct(
        private readonly ParserFactory $parsers,
        private readonly HeaderMapper $mapper,
        private readonly PayloadStore $payloadStore,
        private readonly Container $container,
        private readonly Config $config,
        private readonly ErrorCsvWriter $errorWriter,
    ) {}

    public function parse(
        string|UploadedFile $file,
        ImportDefinition $definition,
        ImportContext $context,
    ): ParsedImport {
        $path = $this->path($file);
        $extension = $this->extension($file);
        $parser = $this->parsers->forExtension($extension);
        $result = $parser->parse($path, $extension);

        if ($result->headers === []) {
            throw new ImportException(__('import-kit::validation.empty_file'));
        }

        $mapping = $this->mapper->map($result->headers, $definition);
        $rows = [];
        $skipped = $result->skipped;

        foreach ($result->rows as $parsedRow) {
            if (count($parsedRow->values) !== count($mapping->keys)) {
                $skipped[] = new RowError(
                    rowNumber: $parsedRow->rowNumber,
                    message: __('import-kit::validation.column_mismatch', [
                        'row' => $parsedRow->rowNumber,
                        'expected' => count($mapping->keys),
                        'actual' => count($parsedRow->values),
                    ]),
                    raw: $parsedRow->values,
                );

                continue;
            }

            /** @var array<string, mixed> $row */
            $row = array_combine($mapping->keys, $parsedRow->values);
            $row = $definition->transform($row, $context);
            $row['_row_number'] = $parsedRow->rowNumber;
            $row = $this->normalizeDates($row, $definition, $result->format);

            if ($definition->shouldSkipRow($row, $parsedRow->rowNumber)) {
                continue;
            }

            $rows[] = $row;
        }

        return new ParsedImport(
            rows: $rows,
            skipped: $skipped,
            missingColumns: $mapping->missing,
            duplicateColumns: $mapping->duplicates,
            unknownColumns: $mapping->unknown,
            format: $result->format,
            delimiter: $result->delimiter,
            totalRows: count($rows) + count($skipped),
        );
    }

    public function validate(
        ParsedImport $parsed,
        ImportDefinition $definition,
        ImportContext $context,
        ?RowValidator $customValidator = null,
    ): ValidationResult {
        $result = (new Validator($definition, $customValidator))->validate($parsed->rows, $context);

        $globalErrors = [];

        if ($parsed->missingColumns !== []) {
            $globalErrors[] = new ValidationError('import-kit::validation.missing_columns', [
                'columns' => implode(', ', $parsed->missingColumns),
            ]);
        }

        if ($parsed->duplicateColumns !== []) {
            $globalErrors[] = new ValidationError('import-kit::validation.duplicate_columns', [
                'columns' => implode(', ', $parsed->duplicateColumns),
            ]);
        }

        return new ValidationResult(
            validData: $result->validData,
            validCount: $result->validCount,
            invalidCount: $result->invalidCount,
            errors: $result->errors,
            skipped: $parsed->skipped,
            globalErrors: $globalErrors,
        );
    }

    public function preview(
        string|UploadedFile $file,
        ImportDefinition $definition,
        ImportContext $context,
        ?RowValidator $customValidator = null,
        ?int $limit = null,
    ): PreviewResult {
        $parsed = $this->parse($file, $definition, $context);
        $validation = $this->validate($parsed, $definition, $context, $customValidator);
        $limit ??= (int) $this->config->get('import-kit.preview_limit', 10);

        $preview = array_map(
            static fn (array $row): array => Arr::except($row, ['_row_number']),
            array_slice($validation->validData, 0, $limit),
        );

        return new PreviewResult(
            preview: $preview,
            totalRows: $parsed->totalRows,
            validRows: $validation->validCount,
            invalidRows: $validation->invalidCount + count($parsed->skipped),
            errors: $validation->errorMessages(),
            skipped: $parsed->skipped,
        );
    }

    public function start(
        string|UploadedFile $file,
        ImportDefinition $definition,
        ImportContext $context,
        RowPersister $persister,
        ?RowValidator $customValidator = null,
        ?ImportMeta $meta = null,
    ): StartResult {
        $parsed = $this->parse($file, $definition, $context);
        $validation = $this->validate($parsed, $definition, $context, $customValidator);

        if ($validation->globalErrors !== []) {
            throw new InvalidImportException($validation, $validation->globalErrors[0]->message());
        }

        if ($validation->validCount === 0) {
            throw new NoValidRowsException($validation);
        }

        $meta = new ImportMeta(
            fileName: $meta?->fileName ?? $this->fileName($file),
            filePath: $meta?->filePath,
            totalRows: $meta?->totalRows ?? $parsed->totalRows,
            createdBy: $meta?->createdBy,
            options: $meta?->options ?? [],
        );

        $payloadPath = trim((string) $this->config->get('import-kit.payload_path', 'import-kit/payloads'), '/')
            .'/'.Str::uuid()->toString().'.json';

        $repository = $this->repository();
        $rawRows = $this->rawRows($parsed->rows);

        $this->payloadStore->put($payloadPath, $validation->validData);

        try {
            $batch = $repository->create($context, $meta);

            foreach ($validation->errors as $rowNumber => $errors) {
                foreach ($errors as $error) {
                    $repository->saveError($batch->id, new RowError(
                        rowNumber: (int) $rowNumber,
                        message: $error->message(),
                        raw: $rawRows[(int) $rowNumber] ?? [],
                        column: isset($error->params['attribute']) ? (string) $error->params['attribute'] : null,
                    ));
                }
            }

            foreach ($parsed->skipped as $skipped) {
                $repository->saveError($batch->id, $skipped);
            }

            foreach ($validation->globalErrors as $error) {
                $repository->saveError($batch->id, new RowError(
                    rowNumber: ValidationResult::GLOBAL_ROW,
                    message: $error->message(),
                ));
            }

            ProcessImportJob::dispatch(
                $batch->id,
                $payloadPath,
                $definition::class,
                $persister::class,
                $context,
            )->onQueue((string) $this->config->get('import-kit.queue', 'default'));
        } catch (Throwable $exception) {
            $this->payloadStore->delete($payloadPath);

            throw $exception;
        }

        return new StartResult(
            batch: $batch,
            payloadPath: $payloadPath,
            totalRows: $parsed->totalRows,
            validRows: $validation->validCount,
            invalidRows: $validation->invalidCount + count($parsed->skipped),
        );
    }

    public function process(
        int|string $batchId,
        string $payloadPath,
        ImportDefinition $definition,
        RowPersister $persister,
        ImportContext $context,
    ): void {
        $repository = $this->repository();

        if ($repository->find($batchId) === null) {
            throw BatchNotFoundException::make($batchId);
        }

        $repository->markProcessing($batchId);
        event(new ImportStarted($batchId));

        try {
            $rows = $this->payloadStore->get($payloadPath);
            $batchSize = max(1, (int) $this->config->get('import-kit.batch_size', 100));
            $useTransactions = (bool) $this->config->get('import-kit.use_transactions', true);
            $processed = 0;
            $successful = 0;
            $failed = 0;

            foreach (array_chunk($rows, $batchSize) as $chunk) {
                foreach ($chunk as $row) {
                    $rowNumber = (int) ($row['_row_number'] ?? 0);

                    try {
                        $persist = fn () => $persister->persist($row, $context);

                        if ($useTransactions) {
                            DB::transaction($persist);
                        } else {
                            $persist();
                        }

                        $repository->incrementSuccessful($batchId);
                        $successful++;
                    } catch (Throwable $exception) {
                        $repository->saveError($batchId, new RowError(
                            rowNumber: $rowNumber,
                            message: $exception->getMessage(),
                            raw: $row,
                        ));
                        $repository->incrementFailed($batchId);
                        $failed++;
                        event(new RowFailed($batchId, $rowNumber, $exception->getMessage()));
                    }

                    $processed++;
                }

                $repository->updateProgress($batchId, $processed);
            }

            $this->payloadStore->delete($payloadPath);
            $repository->markCompleted($batchId, $failed > 0);

            event(new ImportCompleted($batchId, $successful, $failed));
        } catch (Throwable $exception) {
            $repository->markFailed($batchId, $exception->getMessage());
            event(new ImportFailed($batchId, $exception));

            throw $exception;
        }
    }

    public function status(int|string $batchId): ?ImportBatch
    {
        return $this->repository()->find($batchId);
    }

    /**
     * @return iterable<int, RowError>
     */
    public function errors(int|string $batchId): iterable
    {
        return $this->repository()->errors($batchId);
    }

    public function errorReportCsv(int|string $batchId): string
    {
        return $this->errorWriter->toString($this->repository()->errors($batchId));
    }

    private function repository(): ImportRepository
    {
        return $this->container->make(ImportRepository::class);
    }

    private function path(string|UploadedFile $file): string
    {
        $path = $file instanceof UploadedFile ? $file->getRealPath() : $file;

        if (! is_string($path) || $path === '' || ! is_readable($path)) {
            throw new ImportException(__('import-kit::validation.invalid_file'));
        }

        return $path;
    }

    private function extension(string|UploadedFile $file): string
    {
        $extension = $file instanceof UploadedFile
            ? $file->getClientOriginalExtension()
            : pathinfo($file, PATHINFO_EXTENSION);

        return strtolower((string) $extension);
    }

    private function fileName(string|UploadedFile $file): string
    {
        return $file instanceof UploadedFile
            ? $file->getClientOriginalName()
            : basename($file);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalizeDates(array $row, ImportDefinition $definition, string $format): array
    {
        if ($format !== 'spreadsheet' || ! class_exists(ExcelDate::class)) {
            return $row;
        }

        foreach ($definition->columns() as $column) {
            if (! $column->date) {
                continue;
            }

            $value = $row[$column->key] ?? null;

            if (! is_numeric($value) || (float) $value <= 0) {
                continue;
            }

            try {
                $row[$column->key] = ExcelDate::excelToDateTimeObject((float) $value)
                    ->format($column->dateFormat ?? 'Y-m-d');
            } catch (Throwable) {
                // Leave the raw value in place; the date rule will report it.
            }
        }

        return $row;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function rawRows(array $rows): array
    {
        $indexed = [];

        foreach ($rows as $row) {
            $indexed[(int) ($row['_row_number'] ?? 0)] = $row;
        }

        return $indexed;
    }
}
