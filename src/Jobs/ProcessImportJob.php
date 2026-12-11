<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use MyFlash\ImportKit\Contracts\ImportDefinition;
use MyFlash\ImportKit\Contracts\ImportRepository;
use MyFlash\ImportKit\Contracts\RowPersister;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\Events\ImportFailed;
use MyFlash\ImportKit\Exceptions\InvalidDefinitionException;
use MyFlash\ImportKit\Services\ImportService;
use Throwable;

final class ProcessImportJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 3600;

    public function __construct(
        public readonly int|string $batchId,
        public readonly string $payloadPath,
        public readonly string $definitionClass,
        public readonly string $persisterClass,
        public readonly ImportContext $context,
    ) {}

    public function handle(ImportService $service): void
    {
        $definition = app($this->definitionClass);
        $persister = app($this->persisterClass);

        if (! $definition instanceof ImportDefinition) {
            throw InvalidDefinitionException::make($this->definitionClass, ImportDefinition::class);
        }

        if (! $persister instanceof RowPersister) {
            throw InvalidDefinitionException::make($this->persisterClass, RowPersister::class);
        }

        $service->process(
            batchId: $this->batchId,
            payloadPath: $this->payloadPath,
            definition: $definition,
            persister: $persister,
            context: $this->context,
        );
    }

    public function failed(?Throwable $exception = null): void
    {
        app(ImportRepository::class)->markFailed($this->batchId, $exception?->getMessage());

        event(new ImportFailed($this->batchId, $exception));
    }
}
