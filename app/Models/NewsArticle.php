<?php

namespace App\Models;

use App\Services\NewsMedia;
use App\Services\OfficialNewsCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NewsArticle extends Model
{
    protected $fillable = [
        'title', 'slug', 'category', 'location', 'summary', 'body', 'image_path', 'image_alt',
        'source_name', 'source_url', 'is_simulation', 'publication_status', 'author_user_id', 'published_at',
    ];

    protected function casts(): array
    {
        return ['is_simulation' => 'boolean', 'published_at' => 'datetime'];
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if ($field === 'slug' && request()->routeIs('news.show') && str_starts_with($value, 'kabar-warga-latihan-')) {
            $example = app(\App\Services\ResidentTraining::class)->articles()->firstWhere('slug', $value);
            if ($example) {
                return $example;
            }
        }

        return parent::resolveRouteBinding($value, $field);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('publication_status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }

    public function officialSource(): ?array
    {
        return app(OfficialNewsCatalog::class)->forArticle($this);
    }

    public function publicSourceUrl(): ?string
    {
        return $this->is_simulation ? null : OfficialNewsCatalog::safeLink($this->source_url);
    }

    public function resolvedLocation(): ?string
    {
        $location = trim((string) ($this->location ?? ''));
        if ($location !== '') {
            return $location;
        }

        $official = $this->officialSource();
        $officialLocation = trim((string) ($official['location'] ?? ''));

        return $officialLocation !== '' ? $officialLocation : null;
    }

    public function categoryBucket(): string
    {
        $raw = mb_strtolower(trim((string) $this->category));
        if (str_contains($raw, 'longsor')) {
            return 'tanah-longsor';
        }
        if (str_contains($raw, 'banjir')) {
            return 'banjir';
        }

        return 'kesiapsiagaan';
    }

    public function fallbackImageUrl(): string
    {
        $pools = [
            'banjir' => [
                'images/news-fallback-banjir.jpg',
                'images/figma-dashboard-news.jpeg',
            ],
            'tanah-longsor' => [
                'images/news-fallback-longsor.jpg',
                'images/figma-dashboard-news.jpeg',
            ],
            'kesiapsiagaan' => [
                'images/figma-dashboard-news.jpeg',
                'images/news-fallback-banjir.jpg',
            ],
        ];

        $pool = $pools[$this->categoryBucket()] ?? $pools['kesiapsiagaan'];
        $index = abs((int) ($this->id ?? 0)) % count($pool);

        return asset($pool[$index]);
    }

    public function thumbnailUrl(): string
    {
        $path = (string) ($this->image_path ?? '');
        if ($path !== '' && ! str_starts_with($path, 'news/rss/fallback-')) {
            $mediaUrl = NewsMedia::publicUrl($this);
            if ($mediaUrl !== null) {
                return $mediaUrl;
            }
        }

        return $this->fallbackImageUrl();
    }
}
