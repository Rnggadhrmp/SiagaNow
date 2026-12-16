<?php

namespace App\Http\Controllers;

use App\Models\NewsArticle;
use App\Services\ResidentTraining;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsPublicController extends Controller
{
    private const VALID_CATEGORIES = ['semua', 'banjir', 'tanah-longsor', 'kesiapsiagaan'];

    public function index(Request $request): View
    {
        $requested = mb_strtolower(trim((string) $request->query('kategori', 'semua')));
        $material = app(ResidentTraining::class);
        $community = $material->articles();
        $activeCategory = $requested === 'kabar-warga' && $community->isNotEmpty()
            ? $requested : (in_array($requested, self::VALID_CATEGORIES, true) ? $requested : 'semua');

        $query = NewsArticle::published()->latest('published_at');
        $this->applyCategoryFilter($query, $activeCategory);

        $articles = ($community->isEmpty() ? $query->paginate(8)
            : $material->newsPage($query->latest('id'), 8, $activeCategory))->withQueryString();
        $latestArticles = NewsArticle::published()->latest('published_at')->limit(4)->get();

        $allPublishedCategories = NewsArticle::published()->get(['id', 'category']);
        $categoryCounts = [
            'semua' => $allPublishedCategories->count() + $community->count(),
            'kabar-warga' => $community->count(),
            'banjir' => $allPublishedCategories->filter(fn (NewsArticle $item) => $item->categoryBucket() === 'banjir')->count(),
            'tanah-longsor' => $allPublishedCategories->filter(fn (NewsArticle $item) => $item->categoryBucket() === 'tanah-longsor')->count(),
            'kesiapsiagaan' => $allPublishedCategories->filter(fn (NewsArticle $item) => $item->categoryBucket() === 'kesiapsiagaan')->count(),
        ];

        return view('berita-kebencanaan', [
            'articles' => $articles,
            'latestArticles' => $latestArticles,
            'activeCategory' => $activeCategory,
            'categoryCounts' => $categoryCounts,
        ]);
    }

    public function show(NewsArticle $article): View
    {
        if (! $article->exists && $article->is_simulation) {
            $others = app(ResidentTraining::class)->articles()->reject(fn ($item) => $item->slug === $article->slug);

            return view('news.show', [
                'article' => $article,
                'latestArticles' => NewsArticle::published()->latest('published_at')->limit(4)->get(),
                'relatedArticles' => $others->take(3), 'otherArticles' => $others->skip(3),
            ]);
        }

        abort_unless($article->publication_status === 'published' && $article->published_at?->lte(now()), 404);

        $bucket = $article->categoryBucket();

        $latestArticles = NewsArticle::published()
            ->whereKeyNot($article->getKey())
            ->latest('published_at')
            ->limit(4)
            ->get();

        $relatedQuery = NewsArticle::published()
            ->whereKeyNot($article->getKey())
            ->latest('published_at');
        $this->applyCategoryFilter($relatedQuery, $bucket);
        $relatedArticles = $relatedQuery->limit(3)->get();

        $excludeForOthers = $relatedArticles->pluck('id')->push($article->getKey())->all();
        $otherArticles = NewsArticle::published()
            ->whereNotIn('id', $excludeForOthers)
            ->latest('published_at')
            ->limit(4)
            ->get();

        return view('news.show', [
            'article' => $article,
            'latestArticles' => $latestArticles,
            'relatedArticles' => $relatedArticles,
            'otherArticles' => $otherArticles,
        ]);
    }

    private function applyCategoryFilter(Builder $query, string $bucket): void
    {
        if ($bucket === 'banjir') {
            $query->whereRaw('LOWER(category) LIKE ?', ['%banjir%'])
                ->whereRaw('LOWER(category) NOT LIKE ?', ['%longsor%']);
        } elseif ($bucket === 'tanah-longsor') {
            $query->whereRaw('LOWER(category) LIKE ?', ['%longsor%']);
        } elseif ($bucket === 'kesiapsiagaan') {
            $query->whereRaw('LOWER(category) NOT LIKE ?', ['%banjir%'])
                ->whereRaw('LOWER(category) NOT LIKE ?', ['%longsor%']);
        }
    }
}
