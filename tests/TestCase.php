<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Log\LogManager;
use Illuminate\Log\Logger;
use Monolog\Logger as Monolog;
use RuntimeException;
use Tests\Support\IsolatedTestStorage;
use Throwable;

abstract class TestCase extends BaseTestCase
{
    private ?IsolatedTestStorage $testStorage = null;
    private ?LogManager $testLogs = null;

    final public function createApplication(): Application
    {
        $basePath = Application::inferBasePath();
        $this->testStorage ??= IsolatedTestStorage::create($basePath);
        try {
            $app = require $basePath.'/bootstrap/app.php';
            $app->useStoragePath($this->testStorage->path);
            if ($app->configurationIsCached() || is_file($app->getCachedRoutesPath())) {
                throw new RuntimeException('Test bootstrap requires uncached Laravel configuration and routes.');
            }

            $app->afterBootstrapping(LoadConfiguration::class, $this->testStorage->assertConfiguration(...));
            $this->traitsUsedByTest = class_uses_recursive(static::class);
            $app->make(Kernel::class)->bootstrap();
            $this->testStorage->assertConfiguration($app);
            $this->testLogs = $app->make('log');

            return $app;
        } catch (Throwable $exception) {
            $this->closeLogStreams(isset($app) && $app->resolved('log') ? $app->make('log') : null);
            $this->releaseTestStorage();
            throw $exception;
        }
    }

    final protected function assertIsolatedTestStorage(): void
    {
        if ($this->testStorage === null || $this->app === null) {
            throw new RuntimeException('Isolated Laravel test bootstrap has not run.');
        }
        $this->testStorage->assertConfiguration($this->app);
    }

    protected function tearDown(): void
    {
        try {
            parent::tearDown();
        } finally {
            try {
                $this->closeLogStreams($this->testLogs);
                $this->testLogs = null;
            } finally {
                $this->releaseTestStorage();
            }
        }
    }

    private function closeLogStreams(mixed $logs): void
    {
        if ($logs instanceof LogManager) {
            foreach ($logs->getChannels() as $channel) {
                if ($channel instanceof Logger && $channel->getLogger() instanceof Monolog) {
                    $channel->getLogger()->close();
                }
            }
        }
    }

    final protected function releaseTestStorage(): void
    {
        $this->testStorage?->cleanup();
        $this->testStorage = null;
    }
}
