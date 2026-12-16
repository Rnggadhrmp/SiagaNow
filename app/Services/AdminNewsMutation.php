<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\NewsArticle;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class AdminNewsMutation
{
    private const DIRECTORY = 'news/managed';

    /**
     * The mutation receives the staged path and returns the superseded path, if any.
     */
    public function commit(NewsArticle $article, ?UploadedFile $image, Closure $mutation): void
    {
        $connection = $article->getConnection();
        if ($connection !== (new AdminAuditLog)->getConnection()) {
            $this->diagnostic('audit_connection_mismatch');
            abort(500, 'Perubahan berita tidak dapat disimpan.');
        }

        $initialLevel = $connection->transactionLevel();
        $replacement = $image === null ? null : $this->stageImage($image);
        $previous = null;
        $committed = false;
        $observeCommit = true;
        $rolledBack = false;
        $mutationStarted = false;
        $mutationFailure = null;
        try {
            $connection->transaction(function () use (
                $article, $connection, $mutation, $replacement, &$previous, &$committed,
                &$observeCommit, &$rolledBack, &$mutationStarted, &$mutationFailure,
            ): void {
                $connection->afterRollBack(static function () use (&$rolledBack): void {
                    $rolledBack = true;
                });
                $connection->afterCommit(function () use ($article, $connection, &$previous, &$committed, &$observeCommit): void {
                    if (! $observeCommit) {
                        return;
                    }
                    $outermost = $connection->transactionLevel() === 0;
                    if ($outermost && $connection->getPdo()->inTransaction()) {
                        return;
                    }

                    $committed = true;
                    if ($outermost) {
                        $this->cleanupUnreferenced($article, $previous, 'committed_cleanup_failed');
                    }
                });

                $mutationStarted = true;
                try {
                    $previous = $mutation($replacement);
                } catch (Throwable $exception) {
                    $mutationFailure = $exception;

                    throw $exception;
                }
            });
        } catch (Throwable $exception) {
            if ($committed) {
                $this->diagnostic('committed_observer_failed');

                return;
            }

            $observeCommit = false;
            if (! $mutationStarted || ($rolledBack && $exception === $mutationFailure)) {
                $this->cleanupUnreferenced($article, $replacement, 'rollback_cleanup_failed');
                if ($exception instanceof ModelNotFoundException || $exception instanceof HttpExceptionInterface
                    || $exception instanceof ValidationException) {
                    throw $exception;
                }

                $this->diagnostic('mutation_rolled_back');
                abort(500, 'Perubahan berita tidak dapat disimpan.');
            }
        }

        if (! $committed) {
            // A failed commit can leave its callback registered. Never clean after a later commit.
            $observeCommit = false;
            if ($initialLevel === 0 && $connection->transactionLevel() === 0) {
                try {
                    $pdo = $connection->getPdo();
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                } catch (Throwable) {
                    $this->diagnostic('unconfirmed_connection_rollback_failed');
                }
            }
            $this->diagnostic('commit_unconfirmed');
            abort(503, 'Hasil perubahan berita belum dapat dipastikan. Periksa daftar berita sebelum mencoba lagi.');
        }
    }

    private function stageImage(UploadedFile $image): string
    {
        $directory = self::DIRECTORY.'/'.Str::uuid();
        $path = null;
        try {
            $disk = Storage::disk('local');
            $extension = $image->extension();
            if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                throw new RuntimeException('Unexpected news image extension.');
            }
            $filename = 'image.'.($extension === 'jpeg' ? 'jpg' : $extension);

            if ($this->hasSymlink($disk, self::DIRECTORY)
                || ! $disk->makeDirectory(self::DIRECTORY)
                || ! @mkdir($disk->path($directory), 0755)) {
                throw new RuntimeException('News image directory could not be reserved.');
            }

            // Only this operation owns the freshly reserved directory, including any partial write.
            $path = $directory.'/'.$filename;
            if ($disk->putFileAs($directory, $image, $filename) !== $path || ! $disk->fileExists($path)) {
                throw new RuntimeException('News image write did not complete.');
            }

            return $path;
        } catch (Throwable) {
            if ($path !== null) {
                try {
                    $this->removeManagedFile($disk, $path);
                } catch (Throwable) {
                    $this->diagnostic('storage_cleanup_failed');
                }
            }

            $this->diagnostic('storage_failed');
            abort(500, 'Gambar berita tidak dapat disimpan.');
        }
    }

    private function cleanupUnreferenced(NewsArticle $article, ?string $path, string $reason): void
    {
        if ($path === null || ! preg_match(
            '~\Anews/managed/([a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12})/image\.(jpg|png|webp)\z~',
            $path,
            $matches,
        )) {
            return;
        }

        try {
            // Also preserve noncanonical references containing the allocation UUID.
            if (! $article->newQuery()->useWritePdo()->whereLike('image_path', '%'.$matches[1].'%')->exists()) {
                $this->removeManagedFile(Storage::disk('local'), $path);
            }
        } catch (Throwable) {
            $this->diagnostic($reason);
        }
    }

    private function removeManagedFile(FilesystemAdapter $disk, string $path): void
    {
        if ($this->hasSymlink($disk, $path)) {
            throw new RuntimeException('News image path contains a symbolic link.');
        }
        if ($disk->fileExists($path) && ! $disk->delete($path)) {
            throw new RuntimeException('News image cleanup failed.');
        }

        // Do not recursively remove anything in the allocation directory.
        @rmdir($disk->path(dirname($path)));
    }

    private function hasSymlink(FilesystemAdapter $disk, string $path): bool
    {
        do {
            if (is_link($disk->path($path))) {
                return true;
            }
            $path = dirname($path);
        } while ($path !== '.');

        return false;
    }

    private function diagnostic(string $reason): void
    {
        Log::warning('Admin news mutation diagnostic', ['reason' => $reason]);
    }
}
