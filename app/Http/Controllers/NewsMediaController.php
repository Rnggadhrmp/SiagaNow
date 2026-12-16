<?php

namespace App\Http\Controllers;

use App\Models\NewsArticle;
use App\Services\NewsMedia;
use Symfony\Component\HttpFoundation\Response;

final class NewsMediaController extends Controller
{
    private const HEADERS = [
        'Cache-Control' => 'private, no-store, max-age=0',
        'X-Content-Type-Options' => 'nosniff',
    ];

    public function published(string $article): Response
    {
        return $this->image(NewsArticle::published()->useWritePdo()->find($article));
    }

    public function preview(string $article): Response
    {
        return $this->image(NewsArticle::query()->useWritePdo()->find($article));
    }

    private function image(?NewsArticle $article): Response
    {
        $path = $article?->image_path;
        $disk = $path === null ? null : NewsMedia::source($path);
        if ($disk === null) {
            return response('', 404, self::HEADERS);
        }

        $type = NewsMedia::TYPES[pathinfo($path, PATHINFO_EXTENSION)];
        if ($disk->mimeType($path) !== $type) {
            return response('', 404, self::HEADERS);
        }

        return $disk->response($path, null, self::HEADERS + ['Content-Type' => $type]);
    }
}
