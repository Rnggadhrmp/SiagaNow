<?php

namespace App\Services;

use App\Models\NewsArticle;
use DateTimeImmutable;
use InvalidArgumentException;

final class OfficialNewsCatalog
{
    public const PUBLISHERS = [
        'bmkg' => ['name' => 'BMKG', 'hosts' => ['bmkg.go.id', 'www.bmkg.go.id'], 'path' => '/berita/(?:utama/)?'],
        'bnpb' => ['name' => 'BNPB', 'hosts' => ['bnpb.go.id', 'www.bnpb.go.id'], 'path' => '/berita/'],
        'bpbd_sumbar' => ['name' => 'BPBD Provinsi Sumatera Barat', 'hosts' => ['bpbd.sumbarprov.go.id'], 'path' => '/detail/berita/'],
    ];

    public function entries(): array
    {
        $entries = [];
        foreach (config('official_news.articles', []) as $entry) {
            $publisher = self::PUBLISHERS[$entry['publisher'] ?? ''] ?? null;
            $url = $entry['url'] ?? '';
            $date = $entry['date'] ?? '';
            $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if ($publisher === null || ! $this->isArticleUrl($url, $entry['publisher'])
                || $parsedDate === false || $parsedDate->format('Y-m-d') !== $date
                || blank($entry['title'] ?? null) || mb_strlen($entry['title']) > 180
                || blank($entry['summary'] ?? null) || mb_strlen($entry['summary']) > 2000
                || blank($entry['category'] ?? null) || mb_strlen($entry['category']) > 60
                || blank($entry['location'] ?? null)) {
                throw new InvalidArgumentException('Entri katalog berita resmi tidak valid.');
            }

            $path = parse_url($url, PHP_URL_PATH);
            $slug = 'kurasi-'.hash('sha256', $entry['publisher'].':'.$path);
            if (isset($entries[$slug])) {
                throw new InvalidArgumentException('Identitas artikel duplikat dalam katalog berita resmi.');
            }
            $entry['source_name'] = $publisher['name'];
            $entry['aliases'] = array_map(fn (string $host) => 'https://'.$host.$path, $publisher['hosts']);
            $entries[$slug] = $entry;
        }

        return $entries;
    }

    public function isArticleUrl(string $url, string $publisher): bool
    {
        $source = self::PUBLISHERS[$publisher] ?? null;
        $parts = self::safeLink($url) === null ? [] : parse_url($url);
        return $source !== null && ($parts['scheme'] ?? null) === 'https'
            && in_array($parts['host'] ?? '', $source['hosts'], true)
            && ! isset($parts['port']) && ! isset($parts['query']) && ! isset($parts['fragment'])
            && preg_match('~\A'.$source['path'].'[a-z0-9]+(?:-[a-z0-9]+)*\z~', $parts['path'] ?? '') === 1;
    }

    public function forArticle(NewsArticle $article): ?array
    {
        if ($article->is_simulation || ! str_starts_with((string) $article->slug, 'kurasi-')) {
            return null;
        }

        $entry = $this->entries()[$article->slug] ?? null;

        return $entry !== null && $article->source_url === $entry['url'] && $article->source_name === $entry['source_name']
            ? $entry
            : null;
    }

    public function matchesClaimedPublisher(string $name, string $url): bool
    {
        $publisher = match (mb_strtolower(trim($name))) {
            'bmkg', 'badan meteorologi, klimatologi, dan geofisika' => 'bmkg',
            'bnpb', 'badan nasional penanggulangan bencana' => 'bnpb',
            'bpbd sumbar', 'bpbd sumatera barat', 'bpbd provinsi sumatera barat' => 'bpbd_sumbar',
            default => null,
        };

        return $publisher === null || $this->isArticleUrl($url, $publisher);
    }

    public static function safeLink(?string $url): ?string
    {
        if ($url === null || str_contains($url, chr(92)) || preg_match('/[\x00-\x20\x7f]/', $url)
            || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($url);

        return in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            && ! empty($parts['host']) && ! isset($parts['user']) && ! isset($parts['pass']) ? $url : null;
    }
}
