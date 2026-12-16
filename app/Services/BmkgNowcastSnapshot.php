<?php

namespace App\Services;

use JsonException;
use RuntimeException;
use UnexpectedValueException;

class BmkgNowcastSnapshot
{
    private const VERSION = 1;

    public function read(): ?array
    {
        $path = storage_path('app/private/bmkg-nowcast-v1.json');
        if (!is_file($path)) {
            return null;
        }

        $contents = @file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Cannot read BMKG snapshot.');
        }
        try {
            $envelope = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new UnexpectedValueException('Invalid BMKG snapshot JSON.', previous: $exception);
        }
        if (!is_array($envelope) || ($envelope['version'] ?? null) !== self::VERSION
            || !is_array($envelope['snapshot'] ?? null)) {
            throw new UnexpectedValueException('Unsupported BMKG snapshot envelope.');
        }

        return $envelope['snapshot'];
    }

    public function withRefreshLock(callable $refresh): string
    {
        $directory = storage_path('app/private');
        if (!is_dir($directory) && !@mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new RuntimeException('Cannot create BMKG snapshot directory.');
        }
        $lock = @fopen($directory.'/bmkg-nowcast-refresh.lock', 'c');
        if ($lock === false) {
            throw new RuntimeException('Cannot open BMKG refresh lock.');
        }

        try {
            if (!flock($lock, LOCK_EX | LOCK_NB, $wouldBlock)) {
                if ($wouldBlock) {
                    return 'overlapping';
                }

                throw new RuntimeException('Cannot acquire BMKG refresh lock.');
            }

            return $refresh();
        } finally {
            fclose($lock);
        }
    }

    public function publish(array $snapshot): void
    {
        $path = storage_path('app/private/bmkg-nowcast-v1.json');
        $contents = json_encode(['version' => self::VERSION, 'snapshot' => $snapshot], JSON_THROW_ON_ERROR);
        $temporary = @tempnam(dirname($path), '.bmkg-nowcast-');
        if ($temporary === false) {
            throw new RuntimeException('Cannot stage BMKG snapshot.');
        }

        try {
            if (realpath(dirname($temporary)) !== realpath(dirname($path))
                || @file_put_contents($temporary, $contents) !== strlen($contents)) {
                throw new RuntimeException('Cannot publish BMKG snapshot.');
            }
            // Windows can deny replacement while a reader briefly holds the old file.
            $deadline = hrtime(true) + 750_000_000;
            while (!@rename($temporary, $path)) {
                if (hrtime(true) >= $deadline) {
                    throw new RuntimeException('Cannot replace BMKG snapshot.');
                }
                usleep(10_000);
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }
}

