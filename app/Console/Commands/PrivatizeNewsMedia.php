<?php

namespace App\Console\Commands;

use App\Services\NewsMedia;
use Illuminate\Console\Command;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class PrivatizeNewsMedia extends Command
{
    protected $signature = 'news:privatize-media {--apply : Copy verified files and retire the public originals}';

    protected $description = 'Inventory or privatize legacy news images under the news storage directory';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        if (NewsMedia::hasSymlink($public, 'news') || NewsMedia::hasSymlink($private, 'news')) {
            $this->error('A news storage directory is a symbolic link.');

            return self::FAILURE;
        }
        $files = $public->allFiles('news');
        $invalid = array_filter($files, fn ($path) => ! NewsMedia::validPath($path)
            || NewsMedia::hasSymlink($public, $path) || NewsMedia::hasSymlink($private, $path));
        $this->line('News images found: '.count($files).'; unsupported paths: '.count($invalid).'.');
        if ($invalid !== [] || ! $this->option('apply')) {
            return $invalid === [] ? self::SUCCESS : self::FAILURE;
        }

        $moved = 0;
        foreach ($files as $path) {
            try {
                $this->relocate($public, $private, $path);
                $moved++;
            } catch (Throwable) {
                $this->error('Migration paused. Verified images moved: '.$moved.'. Inspect owned storage before retrying.');

                return self::FAILURE;
            }
        }
        $this->info('Verified images moved: '.$moved.'.');

        return self::SUCCESS;
    }

    private function relocate(FilesystemAdapter $public, FilesystemAdapter $private, string $path): void
    {
        $hash = hash_file('sha256', $public->path($path));
        if ($hash === false) {
            throw new RuntimeException('Public media cannot be read.');
        }
        if (! $private->fileExists($path)) {
            $this->copyExclusive($public, $private, $path, $hash);
        }
        if (hash_file('sha256', $private->path($path)) !== $hash
            || hash_file('sha256', $public->path($path)) !== $hash
            || ! $public->delete($path)
            || $public->fileExists($path)) {
            throw new RuntimeException('Legacy media cannot be retired safely.');
        }
    }

    private function copyExclusive(FilesystemAdapter $public, FilesystemAdapter $private, string $path, string $hash): void
    {
        if (! $private->makeDirectory(dirname($path))) {
            throw new RuntimeException('Private media directory cannot be created.');
        }
        $source = fopen($public->path($path), 'rb');
        if ($source === false) {
            throw new RuntimeException('Public media cannot be opened.');
        }
        try {
            $target = fopen($private->path($path), 'xb');
            if ($target === false) {
                throw new RuntimeException('Private media destination already exists or cannot be opened.');
            }
            try {
                $copied = stream_copy_to_stream($source, $target);
            } finally {
                fclose($target);
            }
            if ($copied === false || hash_file('sha256', $private->path($path)) !== $hash) {
                $private->delete($path);
                throw new RuntimeException('Private media copy did not verify.');
            }
        } finally {
            fclose($source);
        }
    }
}
