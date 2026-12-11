<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use MyFlash\ImportKit\Contracts\ImportRepository;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ImportMeta;
use MyFlash\ImportKit\Events\ImportCompleted;
use MyFlash\ImportKit\Events\ImportFailed;
use MyFlash\ImportKit\Events\ImportStarted;
use MyFlash\ImportKit\Events\RowFailed;
use MyFlash\ImportKit\Exceptions\PayloadNotFoundException;
use MyFlash\ImportKit\Jobs\ProcessImportJob;
use MyFlash\ImportKit\Services\ImportService;
use MyFlash\ImportKit\Tests\Fixtures\InMemoryImportRepository;
use MyFlash\ImportKit\Tests\Fixtures\TestDefinition;
use MyFlash\ImportKit\Tests\Fixtures\TestPersister;
use MyFlash\ImportKit\Tests\TestCase;

final class ImportServiceTest extends TestCase
{
    private function csv(): string
    {
        return "Name,Email,Age,Code,Status,Date\n"
            ."[Wajib],,,,, \n"
            ."Alice,alice@example.com,30,A,active,2026-05-23\n"
            .",not-an-email,200,A,unknown,not-a-date\n";
    }

    public function test_it_parses_and_maps_rows_and_skips_instruction_rows(): void
    {
        $path = $this->tempFile($this->csv());
        $parsed = $this->service()->parse($path, new TestDefinition, ImportContext::make());

        $this->assertCount(2, $parsed->rows);
        $this->assertSame(2, $parsed->totalRows);
        $this->assertSame('Alice', $parsed->rows[0]['name']);
        $this->assertSame(3, $parsed->rows[0]['_row_number']);
        $this->assertSame([], $parsed->missingColumns);

        @unlink($path);
    }

    public function test_it_previews_valid_and_invalid_rows(): void
    {
        $path = $this->tempFile($this->csv());
        $preview = $this->service()->preview($path, new TestDefinition, ImportContext::make());

        $this->assertSame(2, $preview->totalRows);
        $this->assertSame(1, $preview->validRows);
        $this->assertSame(1, $preview->invalidRows);
        $this->assertCount(1, $preview->preview);
        $this->assertArrayHasKey(4, $preview->errors);
        $this->assertArrayNotHasKey('_row_number', $preview->preview[0]);

        @unlink($path);
    }

    public function test_it_starts_an_import_and_dispatches_the_job(): void
    {
        Storage::fake('local');
        Queue::fake();

        $repository = new InMemoryImportRepository;
        $this->app->instance(ImportRepository::class, $repository);

        $path = $this->tempFile($this->csv());
        $result = $this->service()->start(
            file: $path,
            definition: new TestDefinition,
            context: ImportContext::make(['tenant_id' => 1]),
            persister: new TestPersister,
            meta: new ImportMeta('customers.csv'),
        );

        $this->assertSame(1, $result->batch->id);
        $this->assertSame(2, $result->totalRows);
        $this->assertSame(1, $result->validRows);
        $this->assertSame(1, $result->invalidRows);
        $this->assertSame('pending', $result->batch->status);
        Storage::disk('local')->assertExists($result->payloadPath);

        $errors = iterator_to_array($repository->errors(1));

        $this->assertNotEmpty($errors);
        $this->assertSame(4, $errors[0]->rowNumber);

        Queue::assertPushed(ProcessImportJob::class, function (ProcessImportJob $job): bool {
            return $job->batchId === 1
                && $job->definitionClass === TestDefinition::class
                && $job->persisterClass === TestPersister::class
                && $job->context->get('tenant_id') === 1;
        });

        @unlink($path);
    }

    public function test_it_processes_rows_and_marks_rows_as_failed(): void
    {
        Storage::fake('local');
        Event::fake([ImportStarted::class, ImportCompleted::class, RowFailed::class]);

        $repository = new InMemoryImportRepository;
        $this->app->instance(ImportRepository::class, $repository);
        $batch = $repository->create(ImportContext::make(), new ImportMeta('customers.csv', totalRows: 2));

        $payload = [
            [
                '_row_number' => 2,
                'name' => 'Alice',
                'email' => 'alice@example.com',
                'age' => '30',
                'code' => 'A',
                'status' => 'active',
                'date' => '2026-05-23',
            ],
            [
                '_row_number' => 3,
                'name' => 'Bob',
                'email' => 'bob@example.com',
                'age' => '31',
                'code' => 'B',
                'status' => 'active',
                'date' => '2026-05-24',
            ],
        ];

        Storage::disk('local')->put('payloads/test.json', json_encode($payload));

        $persister = new TestPersister;
        $persister->failOnName = 'Bob';

        $this->service()->process(
            batchId: $batch->id,
            payloadPath: 'payloads/test.json',
            definition: new TestDefinition,
            persister: $persister,
            context: ImportContext::make(),
        );

        $this->assertCount(1, $persister->rows);
        $this->assertSame('Alice', $persister->rows[0]['name']);

        $completed = $repository->find($batch->id);

        $this->assertNotNull($completed);
        $this->assertSame('completed_with_errors', $completed->status);
        $this->assertSame(2, $completed->processedRows);
        $this->assertSame(1, $completed->successfulRows);
        $this->assertSame(1, $completed->failedRows);
        $this->assertCount(1, iterator_to_array($repository->errors($batch->id)));
        Storage::disk('local')->assertMissing('payloads/test.json');

        Event::assertDispatched(ImportStarted::class);
        Event::assertDispatched(ImportCompleted::class, function (ImportCompleted $event) use ($batch): bool {
            return $event->batchId === $batch->id
                && $event->successfulRows === 1
                && $event->failedRows === 1;
        });
        Event::assertDispatched(RowFailed::class);
    }

    public function test_it_marks_the_batch_as_failed_when_the_payload_is_missing(): void
    {
        Storage::fake('local');
        Event::fake([ImportFailed::class]);

        $repository = new InMemoryImportRepository;
        $this->app->instance(ImportRepository::class, $repository);
        $batch = $repository->create(ImportContext::make(), new ImportMeta('customers.csv', totalRows: 1));

        try {
            $this->service()->process(
                batchId: $batch->id,
                payloadPath: 'payloads/missing.json',
                definition: new TestDefinition,
                persister: new TestPersister,
                context: ImportContext::make(),
            );

            $this->fail('Expected a PayloadNotFoundException.');
        } catch (PayloadNotFoundException) {
            // Expected.
        }

        $failed = $repository->find($batch->id);

        $this->assertNotNull($failed);
        $this->assertSame('failed', $failed->status);
        Event::assertDispatched(ImportFailed::class);
    }

    public function test_it_generates_an_error_report_csv(): void
    {
        Storage::fake('local');
        Queue::fake();

        $repository = new InMemoryImportRepository;
        $this->app->instance(ImportRepository::class, $repository);

        $path = $this->tempFile($this->csv());
        $result = $this->service()->start(
            file: $path,
            definition: new TestDefinition,
            context: ImportContext::make(),
            persister: new TestPersister,
        );

        $csv = $this->service()->errorReportCsv($result->batch->id);

        $this->assertStringContainsString('Row Number', $csv);
        $this->assertStringContainsString('Name is required', $csv);

        @unlink($path);
    }

    private function service(): ImportService
    {
        return $this->app->make(ImportService::class);
    }
}
