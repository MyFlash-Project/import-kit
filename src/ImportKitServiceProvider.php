<?php

declare(strict_types=1);

namespace MyFlash\ImportKit;

use Illuminate\Support\ServiceProvider;
use MyFlash\ImportKit\Contracts\PayloadStore;
use MyFlash\ImportKit\Contracts\TemplateBuilder;
use MyFlash\ImportKit\Parsers\ParserFactory;
use MyFlash\ImportKit\Reports\ErrorCsvWriter;
use MyFlash\ImportKit\Services\ImportService;
use MyFlash\ImportKit\Support\DiskPayloadStore;
use MyFlash\ImportKit\Support\HeaderMapper;
use MyFlash\ImportKit\Template\ExcelTemplateBuilder;

final class ImportKitServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/import-kit.php', 'import-kit');

        $this->app->singleton(HeaderMapper::class);
        $this->app->singleton(ParserFactory::class, static fn (): ParserFactory => ParserFactory::fromConfig(
            (array) config('import-kit', []),
        ));
        $this->app->singleton(PayloadStore::class, static fn (): PayloadStore => new DiskPayloadStore(
            (string) config('import-kit.disk', 'local'),
        ));
        $this->app->singleton(ErrorCsvWriter::class, static fn (): ErrorCsvWriter => new ErrorCsvWriter(
            (array) config('import-kit.error_report.headers', ['Row Number', 'Error Message', 'Raw Data']),
        ));
        $this->app->singleton(TemplateBuilder::class, ExcelTemplateBuilder::class);

        $this->app->scoped(ImportService::class, static fn ($app): ImportService => new ImportService(
            parsers: $app->make(ParserFactory::class),
            mapper: $app->make(HeaderMapper::class),
            payloadStore: $app->make(PayloadStore::class),
            container: $app,
            config: $app->make('config'),
            errorWriter: $app->make(ErrorCsvWriter::class),
        ));
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'import-kit');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/import-kit.php' => config_path('import-kit.php'),
            ], 'import-kit-config');

            $this->publishes([
                __DIR__.'/../lang' => lang_path('vendor/import-kit'),
            ], 'import-kit-lang');
        }
    }
}
