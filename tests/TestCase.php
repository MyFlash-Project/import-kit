<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Tests;

use MyFlash\ImportKit\ImportKitServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [ImportKitServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('import-kit.disk', 'local');
        $app['config']->set('import-kit.queue', 'default');
        $app['config']->set('import-kit.batch_size', 2);
        $app['config']->set('import-kit.use_transactions', false);
    }

    protected function tempFile(string $contents, string $extension = 'csv'): string
    {
        $path = tempnam(sys_get_temp_dir(), 'import-kit-test-').'.'.$extension;
        file_put_contents($path, $contents);

        return $path;
    }
}
