<?php

namespace Tests\Support;

use FilesystemIterator;
use Illuminate\Foundation\Application;
use RuntimeException;
use Throwable;

final class IsolatedTestStorage
{
    private const MARKER = '.siaganow-test-owner';

    private function __construct(public readonly string $path, private readonly string $owner) {}

    public static function create(string $projectRoot, ?string $tempParent = null): self
    {
        $parent = realpath($tempParent ?? sys_get_temp_dir());
        $project = realpath($projectRoot);
        if ($parent === false || $project === false || !is_dir($parent) || self::within($parent, $project)) {
            throw new RuntimeException('Tests require an existing temporary directory outside the project.');
        }

        $path = $parent.DIRECTORY_SEPARATOR.'siaganow-test-'.bin2hex(random_bytes(16));
        if (!@mkdir($path, 0700)) {
            throw new RuntimeException('Unable to create isolated test storage.');
        }
        $storage = new self($path, bin2hex(random_bytes(16)));
        $marker = $path.DIRECTORY_SEPARATOR.self::MARKER;
        if (@file_put_contents($marker, $storage->owner) !== strlen($storage->owner)) {
            @unlink($marker);
            @rmdir($path);
            throw new RuntimeException('Unable to claim isolated test storage.');
        }

        try {
            foreach (['framework/views', 'framework/cache/data', 'framework/cache/locks'] as $directory) {
                if (!@mkdir($path.DIRECTORY_SEPARATOR.$directory, 0700, true)) {
                    throw new RuntimeException('Unable to initialize isolated test storage.');
                }
            }
        } catch (Throwable $exception) {
            $storage->cleanup();
            throw $exception;
        }

        return $storage;
    }

    public function assertConfiguration(Application $app): void
    {
        $this->assertOwned();
        $config = $app['config'];
        $sqlite = $config->get('database.connections.sqlite', []);
        if (!$app->environment('testing') || $config->get('database.default') !== 'sqlite'
            || ($sqlite['driver'] ?? null) !== 'sqlite' || ($sqlite['database'] ?? null) !== ':memory:'
            || !in_array($sqlite['url'] ?? null, [null, ''], true)
            || isset($sqlite['read']) || isset($sqlite['write'])) {
            throw new RuntimeException('Tests require the testing environment and an isolated SQLite in-memory connection.');
        }

        if ($config->get('cache.default') !== 'array' || $config->get('session.driver') !== 'array'
            || $config->get('cache.stores.file.driver') !== 'file'
            || !$this->isPath($app->storagePath(), '')
            || !$this->isPath($config->get('view.compiled'), 'framework/views')
            || !$this->isPath($config->get('cache.stores.file.path'), 'framework/cache/data')
            || !$this->isPath($config->get('cache.stores.file.lock_path'), 'framework/cache/locks')) {
            throw new RuntimeException('Tests require isolated storage, Blade, cache and session paths.');
        }
    }

    public function cleanup(): void
    {
        clearstatcache(true, $this->path);
        if (!file_exists($this->path) && !is_link($this->path)) {
            return;
        }
        $this->assertOwned();
        $this->removeDirectory($this->path);
    }

    private function assertOwned(): void
    {
        clearstatcache(true, $this->path);
        $marker = $this->path.DIRECTORY_SEPARATOR.self::MARKER;
        if (is_link($this->path) || realpath($this->path) !== $this->path
            || is_link($marker) || @file_get_contents($marker) !== $this->owner) {
            throw new RuntimeException('Test storage is missing or no longer owned by this test.');
        }
    }

    private function isPath(mixed $value, string $relative): bool
    {
        if (!is_string($value)) {
            return false;
        }
        $expected = $this->path.($relative === '' ? '' : DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative));

        return realpath($value) === $expected;
    }

    private function removeDirectory(string $directory): void
    {
        $items = new FilesystemIterator($directory);
        foreach ($items as $item) {
            $path = $item->getPathname();
            if ($directory === $this->path && $item->getFilename() === self::MARKER) {
                continue;
            }
            if (!$item->isLink() && $item->isDir()) {
                clearstatcache(true, $path);
                if (realpath($path) !== $path) {
                    throw new RuntimeException('Refusing to follow a redirected test directory.');
                }
                $this->removeDirectory($path);
            } elseif (!@unlink($path)) {
                throw new RuntimeException('Unable to remove an isolated test file.');
            }
        }
        unset($items);

        if ($directory === $this->path && !@unlink($directory.DIRECTORY_SEPARATOR.self::MARKER)) {
            throw new RuntimeException('Unable to release isolated test storage ownership.');
        }
        if (!@rmdir($directory)) {
            throw new RuntimeException('Unable to remove an isolated test directory.');
        }
    }

    private static function within(string $path, string $root): bool
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            $path = strtolower($path);
            $root = strtolower($root);
        }

        return $path === $root || str_starts_with($path, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR);
    }
}
