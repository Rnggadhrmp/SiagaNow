<?php

namespace Tests\Feature;

use App\Services\BmkgNowcastSnapshot;
use Illuminate\Cache\FileStore;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\Support\IsolatedTestStorage;
use Tests\Support\UsesIsolatedNowcastStorage;
use Tests\TestCase;

class RuntimeStorageIsolationTest extends TestCase
{
    use UsesIsolatedNowcastStorage;

    public function test_bootstrap_routes_snapshot_cache_and_locks_into_owned_storage(): void
    {
        $this->assertIsolatedTestStorage();
        $root = $this->app->storagePath();
        $cache = Cache::store('file');
        $this->assertSame(realpath(storage_path('framework/cache/data')), realpath($cache->getStore()->getDirectory()));
        $this->assertSame(realpath(storage_path('framework/views')), config('view.compiled'));
        $this->assertSame(':memory:', $this->app['db']->connection()->getDatabaseName());
        $this->assertNotSame(realpath(base_path('storage')), realpath($root));
        Log::channel('single')->warning('Synthetic storage fixture');
        $this->assertFileExists(storage_path('logs/laravel.log'));

        $lock = $cache->lock('isolation-fixture', 10);
        $this->assertTrue($lock->get());
        try {
            $this->assertCount(1, (new Filesystem)->allFiles(storage_path('framework/cache/locks')));
            $this->assertTrue($cache->put('isolation-fixture', 'synthetic forecast', 60));
            $this->assertCount(1, (new Filesystem)->allFiles(storage_path('framework/cache/data')));
            $this->publishNowcast(['fixture' => true]);
            $this->assertSame(['fixture' => true], app(BmkgNowcastSnapshot::class)->read());
            $this->assertFileExists(storage_path('app/private/bmkg-nowcast-refresh.lock'));
        } finally {
            $lock->release();
        }
    }

    public function test_legacy_late_rebinding_leaves_the_resolved_file_store_at_its_original_path(): void
    {
        $previous = $this->app->storagePath();
        $protected = IsolatedTestStorage::create(base_path());
        $other = IsolatedTestStorage::create(base_path());
        try {
            $this->app->useStoragePath($protected->path);
            $cachePath = storage_path('framework/cache/data');
            $legacy = new FileStore(new Filesystem, $cachePath);
            $this->app->useStoragePath($other->path);

            $this->assertTrue($legacy->put('legacy-fixture', 'synthetic', 60));
            $this->assertCount(1, (new Filesystem)->allFiles($cachePath));
            $this->assertSame([], (new Filesystem)->allFiles(storage_path('framework/cache/data')));
        } finally {
            $this->app->useStoragePath($previous);
            $protected->cleanup();
            $other->cleanup();
        }
    }

    public function test_missing_bootstrap_and_redirected_storage_fail_before_fixture_publication(): void
    {
        $previous = $this->app->storagePath();
        $protected = IsolatedTestStorage::create(base_path());
        $fresh = new class('probe') extends TestCase
        {
            use UsesIsolatedNowcastStorage;

            public function probe(): void
            {
                $this->publishNowcast(['fixture' => true]);
            }
        };
        try {
            $this->app->useStoragePath($protected->path);
            $this->assertBlocked($fresh->probe(...), 'Isolated Laravel test bootstrap has not run.');
            $this->assertBlocked(fn () => $this->publishNowcast(['fixture' => true]), 'Tests require isolated storage, Blade, cache and session paths.');
            $this->assertFileDoesNotExist(storage_path('app/private/bmkg-nowcast-v1.json'));
            $this->assertFileDoesNotExist(storage_path('app/private/bmkg-nowcast-refresh.lock'));
        } finally {
            $this->app->useStoragePath($previous);
            $protected->cleanup();
        }
    }

    public function test_invalid_lock_and_temp_paths_fail_closed_without_touching_a_disposable_sentinel(): void
    {
        $protected = IsolatedTestStorage::create(base_path());
        $previous = config('cache.stores.file.lock_path');
        $sentinel = $protected->path.'/protected.txt';
        file_put_contents($sentinel, 'protected fixture');
        try {
            $this->assertBlocked(
                fn () => IsolatedTestStorage::create($protected->path, $protected->path),
                'Tests require an existing temporary directory outside the project.',
            );
            config(['cache.stores.file.lock_path' => $protected->path]);
            $this->assertBlocked(fn () => $this->publishNowcast(['fixture' => true]), 'Tests require isolated storage, Blade, cache and session paths.');
            $this->assertSame('protected fixture', file_get_contents($sentinel));
            $this->assertFileDoesNotExist($protected->path.'/app/private/bmkg-nowcast-refresh.lock');
        } finally {
            config(['cache.stores.file.lock_path' => $previous]);
            $protected->cleanup();
        }
    }

    public function test_cleanup_requires_ownership_and_preserves_unrelated_storage(): void
    {
        $owned = IsolatedTestStorage::create(base_path());
        $other = IsolatedTestStorage::create(base_path());
        $marker = $owned->path.'/.siaganow-test-owner';
        $owner = file_get_contents($marker);
        $sentinel = $other->path.'/protected.txt';
        file_put_contents($sentinel, 'protected fixture');
        file_put_contents($owned->path.'/fixture.txt', 'owned fixture');
        try {
            file_put_contents($marker, 'different owner');
            $this->assertBlocked($owned->cleanup(...), 'Test storage is missing or no longer owned by this test.');
            $this->assertFileExists($owned->path.'/fixture.txt');
            file_put_contents($marker, $owner);
            $owned->cleanup();
            $this->assertDirectoryDoesNotExist($owned->path);
            $this->assertSame('protected fixture', file_get_contents($sentinel));
        } finally {
            if (is_dir($owned->path)) {
                file_put_contents($marker, $owner);
                $owned->cleanup();
            }
            $other->cleanup();
        }
    }

    public function test_wrong_database_is_rejected_during_bootstrap_before_sentinel_changes(): void
    {
        $protected = IsolatedTestStorage::create(base_path());
        $sentinel = $protected->path.'/protected.sqlite';
        file_put_contents($sentinel, 'disposable database sentinel');
        try {
            $input = new InputStream;
            $input->close();
            $process = $this->bootstrapProbe(['DB_DATABASE' => $sentinel], $input);
            $process->mustRun();
            $this->assertSame('BLOCKED', trim($process->getOutput()));
            $this->assertSame('disposable database sentinel', file_get_contents($sentinel));
            $this->assertFileDoesNotExist($protected->path.'/app/private/bmkg-nowcast-v1.json');
        } finally {
            $protected->cleanup();
        }
    }

    public function test_concurrent_processes_use_distinct_roots_and_clean_up_only_their_own(): void
    {
        $firstInput = new InputStream;
        $secondInput = new InputStream;
        $first = $this->bootstrapProbe([], $firstInput);
        $second = $this->bootstrapProbe([], $secondInput);
        try {
            $first->start();
            $second->start();
            $readiness = static fn ($type, $data) => $type === Process::OUT && str_contains($data, PHP_EOL);
            $this->assertTrue($first->waitUntil($readiness));
            $this->assertTrue($second->waitUntil($readiness));
            $firstPath = trim($first->getOutput());
            $secondPath = trim($second->getOutput());
            $this->assertNotSame($firstPath, $secondPath);
            $this->assertDirectoryExists($firstPath);
            $this->assertDirectoryExists($secondPath);

            $firstInput->close();
            $this->assertSame(0, $first->wait(), $first->getErrorOutput());
            $this->assertDirectoryDoesNotExist($firstPath);
            $this->assertDirectoryExists($secondPath);
            $secondInput->close();
            $this->assertSame(0, $second->wait(), $second->getErrorOutput());
            $this->assertDirectoryDoesNotExist($secondPath);
        } finally {
            $firstInput->close();
            $secondInput->close();
            foreach ([$first, $second] as $process) {
                if ($process->isRunning()) {
                    $process->wait();
                }
            }
        }
    }

    private function bootstrapProbe(array $overrides, InputStream $input): Process
    {
        $code = <<<'PHP'
            require 'vendor/autoload.php';
            $test = new class('probe') extends Tests\TestCase {
                public function finish(): void { $this->releaseTestStorage(); }
            };
            try {
                $app = $test->createApplication();
                echo $app->storagePath(), PHP_EOL;
                fgets(STDIN);
            } catch (RuntimeException $error) {
                if ($error->getMessage() !== 'Tests require the testing environment and an isolated SQLite in-memory connection.') {
                    throw $error;
                }
                echo 'BLOCKED', PHP_EOL;
            } finally {
                $test->finish();
            }
            PHP;

        return new Process([PHP_BINARY, '-r', $code], base_path(), $overrides + [
            'APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '',
            'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array',
        ], $input, 30);
    }

    private function assertBlocked(callable $operation, string $message): void
    {
        try {
            $operation();
            $this->fail('The operation did not fail closed.');
        } catch (RuntimeException $error) {
            $this->assertSame($message, $error->getMessage());
        }
    }
}
