<?php

namespace App\Services;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class ReportEvidenceStorage
{
    private ?FilesystemAdapter $disk = null;

    private ?string $attemptDirectory = null;

    private array $attemptedPaths = [];

    public function store(int $userId, array $files): array
    {
        if ($files === []) {
            return [];
        }

        $disk = $this->disk = Storage::disk('local');
        $parent = 'disaster-reports/'.$userId;
        $directory = $parent.'/'.Str::uuid();
        if (!$disk->makeDirectory($parent) || !@mkdir($disk->path($directory), 0700)) {
            throw new RuntimeException('Cannot reserve report evidence directory.');
        }
        // The private local directory was created exclusively by this attempt.
        $this->attemptDirectory = $directory;
        $stored = [];
        foreach ($files as $file) {
            $name = $file->hashName();
            $path = $directory.'/'.$name;
            if ($disk->exists($path)) {
                throw new RuntimeException('Report evidence target already exists.');
            }

            // A failed write can still leave partial bytes at the intended path.
            $this->attemptedPaths[] = $path;
            if ($disk->putFileAs($directory, $file, $name) !== $path || !$disk->fileExists($path)) {
                throw new RuntimeException('Report evidence write did not complete.');
            }
            $stored[] = $path;
        }

        return $stored;
    }

    public function compensate(): void
    {
        if ($this->disk === null || $this->attemptDirectory === null) {
            return;
        }

        $failures = 0;
        foreach ($this->attemptedPaths as $path) {
            try {
                if ($this->disk->fileExists($path) && !$this->disk->delete($path)) {
                    $failures++;
                }
            } catch (Throwable) {
                $failures++;
            }
        }

        // Never remove a directory recursively, even inside the attempt namespace.
        @rmdir($this->disk->path($this->attemptDirectory));
        if ($failures > 0) {
            Log::warning('Pembersihan bukti laporan gagal', [
                'stage' => 'evidence_cleanup', 'reason' => 'compensation_failed', 'count' => $failures,
            ]);
        }
    }
}
