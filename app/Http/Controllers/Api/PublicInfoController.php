<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BmkgForecastService;
use App\Models\NewsArticle;
use App\Services\OfficialNewsCatalog;
use App\Services\ResidentTraining;
use Illuminate\Http\JsonResponse;

class PublicInfoController extends Controller
{
    public function home(BmkgForecastService $forecastService): JsonResponse
    {
        $demoMode = (bool) config('siaganow.demo_mode');
        $forecast = request()->boolean('local_weather') ? $forecastService->awaitingRegion() : $forecastService->getForecast();
        $training = app(ResidentTraining::class)->read();
        $statistics = $demoMode
            ? array_merge($training['statistics'] ?? config('siaganow.demo_statistics'), ['data_type' => 'simulation'])
            : ['data_type' => 'unavailable', 'message' => 'Statistik kejadian terverifikasi belum tersedia.'];

        return response()->json([
            'data_type' => $forecast['data_type'],
            'updated_at' => now()->toIso8601String(),
            'weather' => array_merge($forecast['current'] ?? [], [
                'data_type' => $forecast['data_type'],
                'source' => $forecast['source'],
                'location' => $forecast['location'],
                'updated_at' => $forecast['updated_at'],
                'message' => $forecast['message'],
            ]),
            'weather_forecast' => $forecast,
            'statistics' => $statistics,
            ...($training ? ['training' => \Illuminate\Support\Arr::except($training, ['statistics', 'articles'])] : []),
            'warning' => [
                'status' => 'unknown',
                'active' => false,
                'title' => null,
                'message' => 'Periksa peringatan di lokasi Anda atau ikuti informasi resmi BMKG dan BPBD.',
                'source' => null,
            ],
            'demo_mode' => $demoMode,
        ]);
    }

    public function weather(BmkgForecastService $forecastService): JsonResponse
    {
        $forecast = $forecastService->getForecast();

        return response()->json($forecast, $forecast['status'] === 'unavailable' ? 503 : 200);
    }

    public function news(\Illuminate\Http\Request $request): JsonResponse
    {
        $request->validate(['page' => 'sometimes|integer|min:1|max:100000']);
        $query = NewsArticle::published()->latest('published_at')->latest('id');
        $training = app(ResidentTraining::class);
        $page = $training->read() ? $training->newsPage($query, 50) : $query->simplePaginate(50);
        $articles = $page->getCollection();
        if ($articles->isNotEmpty() || $page->currentPage() > 1) {
            return response()->json([
                'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null,
                'data' => $articles->map(function (NewsArticle $article): array {
                    $official = $article->officialSource();
                    $base = [
                        'id' => $article->exists ? $article->id : $article->slug,
                        'title' => $article->title,
                        'summary' => $article->summary,
                        'published_at' => $article->published_at?->toIso8601String(),
                        'location' => $article->resolvedLocation(),
                        'source' => ! $article->exists ? $article->source_name : ($article->is_simulation ? 'Contoh Data SiagaNow' : $article->source_name),
                        'source_url' => $article->publicSourceUrl(),
                        'image_url' => $article->exists ? \App\Services\NewsMedia::publicUrl($article) : $article->fallbackImageUrl(),
                        'image_caption' => $article->image_alt,
                        'is_simulated' => $article->is_simulation,
                        'url' => route('news.show', $article->slug),
                    ];

                    if ($official !== null) {
                        return $base + [
                            'official_source' => [
                                'publisher' => $official['publisher'],
                                'published_on' => $official['date'],
                                'url' => $official['url'],
                                'classification' => $official['category'],
                                'is_archive' => true,
                            ],
                        ];
                    }

                    return $base + [
                        'excerpt' => $article->summary,
                        'content' => $article->body,
                        'body' => $article->body,
                        'category' => $article->category,
                    ];
                })->values(),
                'data_type' => 'database',
                'source' => 'SiagaNow',
                'message' => 'Artikel ini dikelola SiagaNow; periksa sumber per artikel.',
            ]);
        }

        if (! config('siaganow.demo_mode') || app(ResidentTraining::class)->read() !== null
            || NewsArticle::whereIn('slug', array_keys(app(OfficialNewsCatalog::class)->entries()))->exists()) {
            return response()->json([
                'data' => [],
                'data_type' => 'unavailable',
                'message' => 'Berita terverifikasi belum tersedia.',
            ]);
        }

        return response()->json([
            'data' => config('siaganow.demo_news'),
            'data_type' => 'simulation',
            'source' => 'Contoh Data SiagaNow',
            'message' => 'Semua item adalah contoh, bukan laporan kejadian aktual.',
        ]);
    }

}
