<?php

namespace App\Services;

use App\Models\NewsArticle;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

final class NewsMedia
{
    public const TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    public static function validPath(?string $path): bool
    {
        return $path !== null && preg_match('~\Anews/(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-]+\.(?:jpg|jpeg|png|webp)\z~', $path) === 1;
    }

    public static function hasSymlink(FilesystemAdapter $disk, string $path): bool
    {
        do {
            if (is_link($disk->path($path))) {
                return true;
            }
            $path = dirname($path);
        } while ($path !== '.');

        return false;
    }

    public static function source(string $path): ?FilesystemAdapter
    {
        if (! self::validPath($path)) {
            return null;
        }

        foreach (['local', 'public'] as $name) {
            $disk = Storage::disk($name);
            if (! self::hasSymlink($disk, $path) && $disk->fileExists($path)) {
                return $disk;
            }
        }

        return null;
    }

    public static function publicUrl(NewsArticle $article): ?string
    {
        return self::validPath($article->image_path) && self::source($article->image_path)
            ? route('news.media', $article)
            : null;
    }
}
