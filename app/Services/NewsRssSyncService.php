<?php

namespace App\Services;

use App\Models\NewsArticle;
use Carbon\Carbon;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimpleXMLElement;
use Throwable;

final class NewsRssSyncService
{
    private const MAX_IMAGE_BYTES = 4_194_304;

    private const MAX_OG_HTML_BYTES = 524_288;

    private const MAX_ARTICLE_HTML_BYTES = 1_572_864;

    private const MIN_PARAGRAPH_LENGTH = 40;

    private const MIN_EXTRACTED_PARAGRAPHS = 2;

    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const BROWSER_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    /**
     * Keywords that confirm an article is genuinely about floods, landslides,
     * or hydro-meteorological disaster preparedness in Indonesia.
     */
    private const RELEVANCE_PATTERN = '/\b(banjir|banjir bandang|galodo|genangan|luapan sungai|sungai meluap|air bah|tanah longsor|longsor|pergerakan tanah|tebing longsor|cuaca ekstrem|hujan deras rendam|bmkg|bnpb|bpbd|kesiapsiagaan bencana|mitigasi bencana|peringatan dini cuaca|peringatan dini banjir|posko pengungsian|evakuasi banjir|evakuasi longsor|bencana hidrometeorologi)\b/iu';

    private const EXCLUDE_PATTERN = '/\b(helikopter jatuh|helikopter tni|kecelakaan pesawat|korupsi|pilkada|sepak bola|liga|konser|selebriti|konflik bersenjata|konflik papua|kkb|saham|kripto|tilik pjl|angkutan nataru|nataru)\b/iu';

    /**
     * Ordered region patterns (Sumatera Barat cities/regencies first, then provinces).
     */
    private const LOCATION_MAP = [
        'padang panjang' => 'Kota Padang Panjang, Sumatera Barat',
        'padang pariaman' => 'Kabupaten Padang Pariaman, Sumatera Barat',
        'pesisir selatan' => 'Kabupaten Pesisir Selatan, Sumatera Barat',
        'tanah datar' => 'Kabupaten Tanah Datar, Sumatera Barat',
        'lima puluh kota' => 'Kabupaten Lima Puluh Kota, Sumatera Barat',
        'pasaman barat' => 'Kabupaten Pasaman Barat, Sumatera Barat',
        'solok selatan' => 'Kabupaten Solok Selatan, Sumatera Barat',
        'padang' => 'Kota Padang, Sumatera Barat',
        'agam' => 'Kabupaten Agam, Sumatera Barat',
        'bukittinggi' => 'Kota Bukittinggi, Sumatera Barat',
        'payakumbuh' => 'Kota Payakumbuh, Sumatera Barat',
        'pariaman' => 'Kota Pariaman, Sumatera Barat',
        'solok' => 'Solok, Sumatera Barat',
        'pasaman' => 'Kabupaten Pasaman, Sumatera Barat',
        'sijunjung' => 'Kabupaten Sijunjung, Sumatera Barat',
        'dharmasraya' => 'Kabupaten Dharmasraya, Sumatera Barat',
        'mentawai' => 'Kepulauan Mentawai, Sumatera Barat',
        'sumatera barat' => 'Sumatera Barat',
        'sumatra barat' => 'Sumatera Barat',
        'sumbar' => 'Sumatera Barat',
        'jakarta' => 'DKI Jakarta',
        'bandung' => 'Jawa Barat',
        'jawa barat' => 'Jawa Barat',
        'bogor' => 'Bogor, Jawa Barat',
        'bekasi' => 'Bekasi, Jawa Barat',
        'sukabumi' => 'Sukabumi, Jawa Barat',
        'jawa tengah' => 'Jawa Tengah',
        'semarang' => 'Semarang, Jawa Tengah',
        'jawa timur' => 'Jawa Timur',
        'aceh' => 'Aceh',
        'sumatera utara' => 'Sumatera Utara',
        'sumatra utara' => 'Sumatera Utara',
        'medan' => 'Medan, Sumatera Utara',
        'riau' => 'Riau',
        'jambi' => 'Jambi',
        'bengkulu' => 'Bengkulu',
        'lampung' => 'Lampung',
        'sumatera' => 'Sumatera',
        'sumatra' => 'Sumatera',
        'kalimantan' => 'Kalimantan',
        'sulawesi' => 'Sulawesi',
        'bali' => 'Bali',
        'ntt' => 'Nusa Tenggara Timur',
        'ntb' => 'Nusa Tenggara Barat',
        'papua' => 'Papua',
    ];

    /**
     * @return array{fetched:int, created:int, updated:int, skipped:int, failed_feeds:array<int, string>, synced_slugs:array<int, string>}
     */
    public function sync(?int $limit = null, bool $dryRun = false): array
    {
        $feeds = config('news_sync.feeds', []);
        $maxPerFeed = max(1, (int) config('news_sync.max_per_feed', 8));
        $maxTotal = max(1, (int) ($limit ?? config('news_sync.max_total', 24)));
        $timeout = max(3, (int) config('news_sync.timeout_seconds', 10));

        $stats = [
            'fetched' => 0,
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'failed_feeds' => [],
            'synced_slugs' => [],
        ];

        $seenUrls = [];
        $seenSlugs = [];
        $totalProcessed = 0;

        foreach ($feeds as $feed) {
            if ($totalProcessed >= $maxTotal) {
                break;
            }

            $feedId = (string) ($feed['id'] ?? 'rss');
            $feedUrl = (string) ($feed['url'] ?? '');
            if ($feedUrl === '' || OfficialNewsCatalog::safeLink($feedUrl) === null) {
                $stats['failed_feeds'][] = $feedId;
                continue;
            }

            $xml = $this->fetchFeedXml($feedUrl, $timeout);
            if ($xml === null) {
                $stats['failed_feeds'][] = $feedId;
                continue;
            }

            $items = $this->extractItems($xml);
            $feedAccepted = 0;

            foreach ($items as $item) {
                if ($feedAccepted >= $maxPerFeed || $totalProcessed >= $maxTotal) {
                    break;
                }

                $parsed = $this->parseItem($item, $feed);
                if ($parsed === null) {
                    $stats['skipped']++;
                    continue;
                }

                $stats['fetched']++;

                if (isset($seenUrls[$parsed['source_url']]) || isset($seenSlugs[$parsed['slug']])) {
                    $stats['skipped']++;
                    continue;
                }

                // Never overwrite official curated catalog entries.
                $existingByUrl = NewsArticle::query()->where('source_url', $parsed['source_url'])->first();
                if ($existingByUrl !== null && str_starts_with((string) $existingByUrl->slug, 'kurasi-')) {
                    $stats['skipped']++;
                    continue;
                }

                $seenUrls[$parsed['source_url']] = true;
                $seenSlugs[$parsed['slug']] = true;

                if ($dryRun) {
                    $stats['created']++;
                    $stats['synced_slugs'][] = $parsed['slug'];
                    $feedAccepted++;
                    $totalProcessed++;
                    continue;
                }

                $existing = $existingByUrl
                    ?? NewsArticle::query()->where('slug', $parsed['slug'])->first();

                $isGoogleNews = (bool) ($feed['is_google_news'] ?? false);
                $articleHtml = null;
                $shouldFetchArticle = ! $isGoogleNews && (
                    (bool) config('news_sync.fetch_full_article', true)
                    || ($parsed['remote_image_url'] === null && (bool) config('news_sync.fetch_og_image', true))
                );

                if ($shouldFetchArticle) {
                    $articleHtml = $this->fetchArticleHtml($parsed['source_url']);
                }

                $body = $parsed['body'];
                $summary = $parsed['summary'];

                if ((bool) config('news_sync.fetch_full_article', true) && $articleHtml !== null) {
                    $extractedBody = $this->extractArticleBodyFromHtml($articleHtml);
                    if ($extractedBody !== null) {
                        $body = $extractedBody;
                        if ($parsed['summary_is_fallback']) {
                            $firstParagraph = explode("\n\n", $extractedBody)[0] ?? '';
                            if (mb_strlen($firstParagraph) >= self::MIN_PARAGRAPH_LENGTH) {
                                $summary = Str::limit($firstParagraph, 280, '…');
                            }
                        }
                    } elseif ($existing !== null && $this->hasRichStoredBody((string) $existing->body)) {
                        $body = (string) $existing->body;
                    }
                } elseif ($existing !== null && $this->hasRichStoredBody((string) $existing->body)) {
                    $body = (string) $existing->body;
                }

                $imagePath = $this->resolveAndStoreImage(
                    $parsed['remote_image_url'],
                    $parsed['source_url'],
                    $parsed['category'],
                    $isGoogleNews,
                    $existing?->image_path,
                    $articleHtml,
                );

                $attributes = [
                    'title' => $parsed['title'],
                    'category' => $parsed['category'],
                    'location' => $parsed['location'],
                    'summary' => Str::limit($summary, 600, '…'),
                    'body' => $body,
                    'image_path' => $imagePath,
                    'image_alt' => $parsed['image_alt'],
                    'source_name' => $parsed['source_name'],
                    'source_url' => $parsed['source_url'],
                    'is_simulation' => false,
                    'publication_status' => 'published',
                    'published_at' => $parsed['published_at'],
                ];

                if ($existing !== null) {
                    $article = NewsArticle::query()->updateOrCreate(
                        ['id' => $existing->id],
                        $attributes,
                    );
                    $stats['updated']++;
                } else {
                    $article = NewsArticle::query()->updateOrCreate(
                        ['source_url' => $parsed['source_url']],
                        array_merge(['slug' => $this->ensureUniqueSlug($parsed['slug'])], $attributes),
                    );
                    if ($article->wasRecentlyCreated) {
                        $stats['created']++;
                    } else {
                        $stats['updated']++;
                    }
                }

                $stats['synced_slugs'][] = $article->slug;
                $feedAccepted++;
                $totalProcessed++;
            }
        }

        return $stats;
    }

    private function httpClient(int $timeout, array $headers = []): \Illuminate\Http\Client\PendingRequest
    {
        $client = Http::timeout($timeout)->withHeaders(array_merge([
            'User-Agent' => self::BROWSER_USER_AGENT,
            'Accept-Language' => 'id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7',
        ], $headers));

        $caBundle = getenv('CURL_CA_BUNDLE') ?: getenv('SSL_CERT_FILE') ?: '';
        if (is_string($caBundle) && $caBundle !== '' && is_file($caBundle)) {
            $client = $client->withOptions(['verify' => $caBundle]);
        }

        return $client;
    }

    private function fetchFeedXml(string $url, int $timeout): ?SimpleXMLElement
    {
        try {
            $response = $this->httpClient($timeout, [
                'Accept' => 'application/rss+xml, application/xml, text/xml;q=0.9, */*;q=0.5',
            ])->get($url);

            if (! $response->successful()) {
                return null;
            }

            $body = trim($response->body());
            if ($body === '') {
                return null;
            }

            $previous = libxml_use_internal_errors(true);
            try {
                $xml = simplexml_load_string($body, SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
                if ($xml === false) {
                    libxml_clear_errors();
                    return null;
                }

                return $xml;
            } finally {
                libxml_use_internal_errors($previous);
            }
        } catch (Throwable $exception) {
            Log::warning('News RSS feed fetch failed', ['url_host' => parse_url($url, PHP_URL_HOST)]);
            return null;
        }
    }

    /**
     * @return array<int, SimpleXMLElement>
     */
    private function extractItems(SimpleXMLElement $xml): array
    {
        $items = [];
        if (isset($xml->channel->item)) {
            foreach ($xml->channel->item as $item) {
                $items[] = $item;
            }
        } elseif (isset($xml->entry)) {
            foreach ($xml->entry as $entry) {
                $items[] = $entry;
            }
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $feed
     * @return array<string, mixed>|null
     */
    private function parseItem(SimpleXMLElement $item, array $feed): ?array
    {
        $rawTitle = $this->cleanPlainText((string) $item->title);
        $rawLink = trim((string) $item->link);
        if ($rawLink === '' && isset($item->link['href'])) {
            $rawLink = trim((string) $item->link['href']);
        }

        $sourceUrl = OfficialNewsCatalog::safeLink($rawLink);
        if ($rawTitle === '' || $sourceUrl === null) {
            return null;
        }

        $isGoogleNews = (bool) ($feed['is_google_news'] ?? false);
        $sourceName = $this->extractSourceName($item, $rawTitle, (string) ($feed['name'] ?? 'Sumber Berita'), $isGoogleNews);
        $title = $this->cleanTitle($rawTitle, $sourceName, $isGoogleNews);

        if ($title === '' || mb_strlen($title) < 12) {
            return null;
        }

        $rawDescription = (string) ($item->description ?? $item->summary ?? '');
        $contentNs = $item->children('content', true);
        $rawContentEncoded = isset($contentNs->encoded) ? (string) $contentNs->encoded : '';

        $plainDesc = $this->cleanPlainText($rawDescription);
        $plainContent = $this->cleanPlainText($rawContentEncoded);

        // Relevance gate: require real flood/landslide/preparedness disaster topic and exclude off-topic news.
        $relevanceHaystack = $title.' '.$plainDesc;
        if (preg_match(self::EXCLUDE_PATTERN, $relevanceHaystack) === 1) {
            return null;
        }
        if (preg_match(self::RELEVANCE_PATTERN, $relevanceHaystack) !== 1) {
            return null;
        }

        $category = $this->detectCategory($title, $plainDesc);
        $location = $this->detectLocation($title.' '.$plainDesc, (string) ($feed['default_location'] ?? 'Indonesia'));
        $publishedAt = $this->parseDate((string) ($item->pubDate ?? $item->published ?? $item->updated ?? ''));

        [$summary, $summaryIsFallback] = $this->buildSummary($title, $plainDesc, $category, $location, $sourceName, $isGoogleNews);
        $body = $this->buildFallbackBody($summary, $plainDesc, $rawContentEncoded, $plainContent, $isGoogleNews);

        $slugBase = Str::slug(Str::limit($title, 120, ''));
        if ($slugBase === '' || str_starts_with($slugBase, 'kurasi-')) {
            $slugBase = 'berita-'.substr(hash('sha256', $sourceUrl), 0, 12);
        } else {
            $slugBase = Str::limit($slugBase, 150, '').'-'.substr(hash('sha256', $sourceUrl), 0, 6);
        }

        $remoteImageUrl = $this->extractImageUrl($item, $rawDescription, $rawContentEncoded);

        return [
            'title' => Str::limit($title, 180, ''),
            'slug' => Str::limit($slugBase, 190, ''),
            'category' => $category,
            'location' => Str::limit($location, 120, ''),
            'summary' => Str::limit($summary, 600, '…'),
            'summary_is_fallback' => $summaryIsFallback,
            'body' => $body,
            'source_name' => Str::limit($sourceName, 120, ''),
            'source_url' => $sourceUrl,
            'published_at' => $publishedAt,
            'remote_image_url' => $remoteImageUrl,
            'image_alt' => Str::limit('Ilustrasi berita '.$category.': '.$title, 180, ''),
        ];
    }

    private function extractSourceName(SimpleXMLElement $item, string $rawTitle, string $fallback, bool $isGoogleNews): string
    {
        $sourceTag = $this->cleanPlainText((string) ($item->source ?? ''));
        if ($sourceTag !== '') {
            return $sourceTag;
        }

        if ($isGoogleNews && preg_match('/\s[-–—|]\s([^-–—|]{2,60})\z/u', $rawTitle, $matches) === 1) {
            return trim($matches[1]);
        }

        return $fallback;
    }

    private function cleanTitle(string $rawTitle, string $sourceName, bool $isGoogleNews): string
    {
        $title = $rawTitle;
        if ($isGoogleNews && $sourceName !== '') {
            $quoted = preg_quote($sourceName, '/');
            $title = (string) preg_replace('/\s*[-–—|]\s*'.$quoted.'\s*\z/iu', '', $title);
        }

        return trim($title);
    }

    private function detectCategory(string $title, string $description): string
    {
        $titleLower = mb_strtolower($title);
        $fullLower = mb_strtolower($title.' '.$description);

        $hasLandslideTitle = preg_match('/\b(tanah longsor|longsor|pergerakan tanah|tebing longsor)\b/u', $titleLower) === 1;
        $hasFloodTitle = preg_match('/\b(banjir|banjir bandang|galodo|genangan|luapan sungai|sungai meluap|hujan deras rendam|rendam|air bah)\b/u', $titleLower) === 1;

        if ($hasLandslideTitle) {
            return 'Tanah Longsor';
        }
        if ($hasFloodTitle) {
            return 'Banjir';
        }
        if (preg_match('/\b(tanah longsor|longsor|pergerakan tanah)\b/u', $fullLower) === 1) {
            return 'Tanah Longsor';
        }
        if (preg_match('/\b(banjir|banjir bandang|galodo|genangan|sungai meluap)\b/u', $fullLower) === 1) {
            return 'Banjir';
        }

        return 'Kesiapsiagaan';
    }

    private function detectLocation(string $text, string $defaultLocation): string
    {
        $lower = mb_strtolower($text);
        foreach (self::LOCATION_MAP as $needle => $label) {
            if (preg_match('/\b'.preg_quote($needle, '/').'\b/u', $lower) === 1) {
                return $label;
            }
        }

        return $defaultLocation !== '' ? $defaultLocation : 'Indonesia';
    }

    private function parseDate(string $raw): Carbon
    {
        if (trim($raw) !== '') {
            try {
                $parsed = Carbon::parse($raw)->timezone(config('app.timezone', 'UTC'));
                // Clamp slightly future timestamps caused by upstream clock skew so published scope includes them.
                if ($parsed->isFuture()) {
                    return now();
                }

                return $parsed;
            } catch (Throwable) {
                // Fall through to current timestamp.
            }
        }

        return now();
    }

    /**
     * @return array{0: string, 1: bool} [summaryText, isGenericFallback]
     */
    private function buildSummary(
        string $title,
        string $plainDesc,
        string $category,
        string $location,
        string $sourceName,
        bool $isGoogleNews,
    ): array {
        $cleaned = $plainDesc;
        // Strip duplicate headline prefixes often included in Google News RSS descriptions.
        if ($isGoogleNews || mb_strlen($cleaned) < 45 || str_starts_with(mb_strtolower($cleaned), mb_strtolower(mb_substr($title, 0, 30)))) {
            $trimmedRemainder = trim(str_ireplace([$title, $sourceName], '', $cleaned), " \t\n\r\0\x0B-–—·|");
            if (mb_strlen($trimmedRemainder) >= 60) {
                $cleaned = $trimmedRemainder;
            } else {
                return [
                    sprintf(
                        'Laporan terkait %s di wilayah %s yang dipublikasikan oleh %s. Buka tautan sumber publikasi untuk membaca laporan lengkap dari redaksi asal.',
                        mb_strtolower($category),
                        $location,
                        $sourceName,
                    ),
                    true,
                ];
            }
        }

        return [Str::limit($cleaned, 280, '…'), false];
    }

    private function buildFallbackBody(
        string $summary,
        string $plainDesc,
        string $rawContentEncoded,
        string $plainContent,
        bool $isGoogleNews,
    ): string {
        if ($rawContentEncoded !== '') {
            $encodedParagraphs = $this->extractParagraphsFromFragment($rawContentEncoded);
            if (count($encodedParagraphs) >= self::MIN_EXTRACTED_PARAGRAPHS) {
                return implode("\n\n", $encodedParagraphs);
            }
        }

        if ($plainContent !== '' && mb_strlen($plainContent) >= self::MIN_PARAGRAPH_LENGTH) {
            return Str::limit($plainContent, 4000, '…');
        }

        if (! $isGoogleNews && $plainDesc !== '' && mb_strlen($plainDesc) >= self::MIN_PARAGRAPH_LENGTH) {
            return $plainDesc;
        }

        return $summary;
    }

    private function fetchArticleHtml(string $articleUrl): ?string
    {
        if (OfficialNewsCatalog::safeLink($articleUrl) === null) {
            return null;
        }

        try {
            $timeout = max(3, (int) config('news_sync.article_timeout_seconds', 12));
            $response = $this->httpClient($timeout, [
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            ])->get($articleUrl);

            if (! $response->successful()) {
                return null;
            }

            $html = $response->body();
            if ($html === '') {
                return null;
            }

            return substr($html, 0, self::MAX_ARTICLE_HTML_BYTES);
        } catch (Throwable $exception) {
            Log::info('News article HTML fetch skipped; falling back to RSS summary', [
                'url_host' => parse_url($articleUrl, PHP_URL_HOST),
            ]);

            return null;
        }
    }

    public function extractArticleBodyFromHtml(string $html): ?string
    {
        if (trim($html) === '') {
            return null;
        }

        $maxParagraphs = max(self::MIN_EXTRACTED_PARAGRAPHS, (int) config('news_sync.max_paragraphs', 10));
        $previous = libxml_use_internal_errors(true);

        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $normalizedHtml = preg_replace('/^\s*<\?xml[^>]*\?>/i', '', $html) ?? $html;
            $loaded = $dom->loadHTML(
                '<?xml encoding="utf-8" ?>'.$normalizedHtml,
                LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING,
            );

            if (! $loaded) {
                libxml_clear_errors();

                return null;
            }

            $xpath = new DOMXPath($dom);
            $this->stripNoiseNodes($xpath);

            // Priority-ordered selectors covering major Indonesian news portals.
            $paragraphSelectors = [
                "//div[contains(@class, 'detail-text')]//p",
                "//div[contains(@class, 'detail__body-text')]//p",
                "//div[contains(@class, 'post-content')]//p",
                "//div[contains(@class, 'article-content')]//p",
                "//div[contains(@class, 'read__content')]//p",
                "//div[contains(@class, 'c-detail')]//p",
                "//div[contains(@class, 'detail-in')]//p",
                "//div[contains(@class, 'detail-desc')]//p",
            ];

            foreach ($paragraphSelectors as $selector) {
                $paragraphs = $this->extractParagraphsByXPath($xpath, $selector, $maxParagraphs);
                if (count($paragraphs) >= self::MIN_EXTRACTED_PARAGRAPHS) {
                    return implode("\n\n", $paragraphs);
                }
            }

            // Some Indonesian portals (e.g., SINDOnews detail-desc) separate body paragraphs using <br><br> inside a single div.
            $brContainers = $xpath->query("//div[contains(@class, 'detail-desc')] | //div[contains(@class, 'detail-text')]");
            if ($brContainers !== false) {
                foreach ($brContainers as $container) {
                    if (! $container instanceof DOMElement) {
                        continue;
                    }
                    $innerHtml = $dom->saveHTML($container);
                    if (! is_string($innerHtml) || $innerHtml === '') {
                        continue;
                    }
                    $paragraphs = $this->extractParagraphsFromFragment($innerHtml, $maxParagraphs);
                    if (count($paragraphs) >= self::MIN_EXTRACTED_PARAGRAPHS) {
                        return implode("\n\n", $paragraphs);
                    }
                }
            }

            foreach (['//article//p', '//main//p'] as $fallbackSelector) {
                $paragraphs = $this->extractParagraphsByXPath($xpath, $fallbackSelector, $maxParagraphs);
                if (count($paragraphs) >= self::MIN_EXTRACTED_PARAGRAPHS) {
                    return implode("\n\n", $paragraphs);
                }
            }

            return null;
        } catch (Throwable) {
            return null;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function stripNoiseNodes(DOMXPath $xpath): void
    {
        $lower = "translate(%s, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz')";
        $classAttr = sprintf($lower, '@class');
        $idAttr = sprintf($lower, '@id');
        $paddedClass = "concat(' ', {$classAttr}, ' ')";

        $noiseSubstrings = [
            'baca-juga',
            'bacajuga',
            'baca_juga',
            'lihat-juga',
            'related',
            'linksisip',
            'sisip',
            'advert',
            'ad-slot',
            'ad-container',
            'ads-',
            '-ads',
            'promo',
            'banner',
            'share-',
            'social-',
            'comment',
            'komentar',
            'breadcrumb',
            'newsletter',
            'parallax',
            'video-embed',
            'pilihan-redaksi',
            'author-box',
            'tag-list',
            'copyright',
        ];

        $predicates = [
            "contains({$paddedClass}, ' ads ')",
            "contains({$paddedClass}, ' ad ')",
        ];
        foreach ($noiseSubstrings as $token) {
            $predicates[] = "contains({$classAttr}, '{$token}')";
            $predicates[] = "contains({$idAttr}, '{$token}')";
        }

        $noiseQuery = '//script | //style | //noscript | //nav | //header | //footer | //aside'
            .' | //figure | //figcaption | //iframe | //form | //button | //svg | //template'
            .' | //*[ '.implode(' or ', $predicates).' ]';

        $nodes = $xpath->query($noiseQuery);
        if ($nodes === false) {
            return;
        }

        $toRemove = [];
        foreach ($nodes as $node) {
            $toRemove[] = $node;
        }

        foreach ($toRemove as $node) {
            if ($node instanceof DOMNode && $node->parentNode !== null) {
                $node->parentNode->removeChild($node);
            }
        }
    }

    /**
     * @return array<int, string>
     */
    private function extractParagraphsByXPath(DOMXPath $xpath, string $selector, int $maxParagraphs): array
    {
        $nodes = $xpath->query($selector);
        if ($nodes === false || $nodes->length === 0) {
            return [];
        }

        $raw = [];
        foreach ($nodes as $node) {
            $raw[] = $node->textContent;
        }

        return $this->cleanAndFilterParagraphs($raw, $maxParagraphs);
    }

    /**
     * @return array<int, string>
     */
    private function extractParagraphsFromFragment(string $htmlFragment, ?int $maxParagraphs = null): array
    {
        $limit = $maxParagraphs ?? max(self::MIN_EXTRACTED_PARAGRAPHS, (int) config('news_sync.max_paragraphs', 10));

        // Prefer <p> chunks if present; otherwise split on double <br> tags.
        if (preg_match_all('/<p\b[^>]*>(.*?)<\/p>/is', $htmlFragment, $matches) && count($matches[1]) >= self::MIN_EXTRACTED_PARAGRAPHS) {
            $raw = array_map(static fn (string $chunk): string => strip_tags($chunk), $matches[1]);
            $clean = $this->cleanAndFilterParagraphs($raw, $limit);
            if (count($clean) >= self::MIN_EXTRACTED_PARAGRAPHS) {
                return $clean;
            }
        }

        $chunks = preg_split('/<br\s*\/?>\s*<br\s*\/?>/i', $htmlFragment) ?: [];
        if (count($chunks) < self::MIN_EXTRACTED_PARAGRAPHS) {
            $chunks = preg_split('/<br\s*\/?>/i', $htmlFragment) ?: [];
        }

        $raw = array_map(static fn (string $chunk): string => strip_tags($chunk), $chunks);

        return $this->cleanAndFilterParagraphs($raw, $limit);
    }

    /**
     * @param array<int, string> $rawParagraphs
     * @return array<int, string>
     */
    private function cleanAndFilterParagraphs(array $rawParagraphs, int $maxParagraphs): array
    {
        $clean = [];
        $seen = [];

        foreach ($rawParagraphs as $raw) {
            $decoded = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $decoded = str_replace("\u{00A0}", ' ', $decoded);
            $text = trim((string) preg_replace('/\s+/u', ' ', $decoded));

            if (mb_strlen($text) < self::MIN_PARAGRAPH_LENGTH) {
                continue;
            }

            if ($this->isBoilerplateParagraph($text)) {
                continue;
            }

            $key = mb_strtolower($text);
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $clean[] = $text;

            if (count($clean) >= $maxParagraphs) {
                break;
            }
        }

        return $clean;
    }

    private function isBoilerplateParagraph(string $text): bool
    {
        $prefixPattern = '/^(baca\s+juga|lihat\s+juga|simak\s+juga|simak\s+video|tonton\s+juga|pilihan\s+redaksi|berita\s+terkait|artikel\s+terkait|selengkapnya\s+di\s+sini|halaman\s+selanjutnya|follow\s+whatsapp|ikuti\s+saluran|gabung\s+channel|pewarta\s*:|editor\s*:|reporter\s*:|penulis\s*:|kontributor\s*:|fotografer\s*:|advertisement\b|advertorial\b)/iu';
        if (preg_match($prefixPattern, $text) === 1) {
            return true;
        }

        $inlineJunkPattern = '/(scroll\s+to\s+continue|scroll\s+ke\s+bawah|gulir\s+ke\s+bawah|adsbygoogle|\[gambas:|all\s+rights\s+reserved|copyright\s*©|©\s*\d{4}|dilarang\s+keras\s+mengambil\s+konten|melakukan\s+crawling)/iu';

        return preg_match($inlineJunkPattern, $text) === 1;
    }

    private function hasRichStoredBody(string $storedBody): bool
    {
        if (str_contains($storedBody, 'Informasi ini terhimpun otomatis')
            || str_contains($storedBody, 'SiagaNow menampilkan ringkasan berita')) {
            return false;
        }

        $paragraphs = array_filter(
            array_map('trim', explode("\n\n", $storedBody)),
            static fn (string $p): bool => mb_strlen($p) >= self::MIN_PARAGRAPH_LENGTH,
        );

        return count($paragraphs) >= self::MIN_EXTRACTED_PARAGRAPHS;
    }

    private function extractImageUrl(SimpleXMLElement $item, string $rawDescription, string $rawContentEncoded): ?string
    {
        // 1. <media:content url="..."> or <media:thumbnail url="...">
        $media = $item->children('media', true);
        foreach (['content', 'thumbnail'] as $tag) {
            if (isset($media->{$tag})) {
                foreach ($media->{$tag} as $node) {
                    $url = OfficialNewsCatalog::safeLink((string) ($node->attributes()->url ?? ''));
                    if ($url !== null) {
                        return $url;
                    }
                }
            }
        }

        // 2. <enclosure url="..." type="image/...">
        if (isset($item->enclosure)) {
            $encUrl = OfficialNewsCatalog::safeLink((string) ($item->enclosure['url'] ?? ''));
            $encType = strtolower((string) ($item->enclosure['type'] ?? ''));
            if ($encUrl !== null && ($encType === '' || str_starts_with($encType, 'image/'))) {
                return $encUrl;
            }
        }

        // 3. Embedded <img src="..."> inside description or content:encoded
        foreach ([$rawContentEncoded, $rawDescription] as $html) {
            if ($html !== '' && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $html, $matches) === 1) {
                $imgUrl = OfficialNewsCatalog::safeLink(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($imgUrl !== null) {
                    return $imgUrl;
                }
            }
        }

        return null;
    }

    private function resolveAndStoreImage(
        ?string $remoteImageUrl,
        string $articleUrl,
        string $category,
        bool $isGoogleNews,
        ?string $existingImagePath,
        ?string $prefetchedHtml = null,
    ): string {
        $disk = Storage::disk('local');

        // Keep an already stored valid non-fallback image if re-syncing the same article.
        if ($existingImagePath !== null
            && ! str_contains($existingImagePath, 'fallback-')
            && NewsMedia::validPath($existingImagePath)
            && $disk->fileExists($existingImagePath)) {
            return $existingImagePath;
        }

        $candidateUrl = $remoteImageUrl;
        if ($candidateUrl === null && ! $isGoogleNews && (bool) config('news_sync.fetch_og_image', true)) {
            $candidateUrl = $prefetchedHtml !== null
                ? $this->extractOgImageFromHtml($prefetchedHtml)
                : $this->fetchOgImageUrl($articleUrl);
        }

        if ($candidateUrl !== null) {
            $stored = $this->downloadAndStoreRemoteImage($candidateUrl);
            if ($stored !== null) {
                return $stored;
            }
        }

        return $this->ensureFallbackImageStored($category);
    }

    private function fetchOgImageUrl(string $articleUrl): ?string
    {
        try {
            $response = $this->httpClient(max(2, (int) config('news_sync.og_timeout_seconds', 5)))
                ->get($articleUrl);

            if (! $response->successful()) {
                return null;
            }

            return $this->extractOgImageFromHtml($response->body());
        } catch (Throwable) {
            // Non-critical; fall back cleanly.
        }

        return null;
    }

    private function extractOgImageFromHtml(string $rawHtml): ?string
    {
        $html = substr($rawHtml, 0, self::MAX_OG_HTML_BYTES);
        $patterns = [
            '/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i',
            '/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image["\']/i',
            '/<meta[^>]+name=["\']twitter:image["\'][^>]+content=["\']([^"\']+)["\']/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $matches) === 1) {
                $url = OfficialNewsCatalog::safeLink(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($url !== null) {
                    return $url;
                }
            }
        }

        return null;
    }

    private function downloadAndStoreRemoteImage(string $imageUrl): ?string
    {
        $candidates = [$imageUrl];
        if (str_contains($imageUrl, 'akcdn.detik.net.id') && preg_match('/[?&]w=\d+/', $imageUrl) === 1) {
            array_unshift($candidates, (string) preg_replace('/([?&])w=\d+/', '$1w=700', $imageUrl));
        }

        foreach ($candidates as $url) {
            try {
                $response = $this->httpClient(max(3, (int) config('news_sync.image_timeout_seconds', 10)), [
                    'Accept' => 'image/jpeg,image/png,image/webp,image/*;q=0.8',
                ])->get($url);

                if (! $response->successful()) {
                    continue;
                }

                $bytes = $response->body();
                if ($bytes === '' || strlen($bytes) > self::MAX_IMAGE_BYTES) {
                    continue;
                }

                $info = @getimagesizefromstring($bytes);
                if ($info === false || empty($info['mime']) || ($info[0] ?? 0) < 120 || ($info[1] ?? 0) < 80) {
                    continue;
                }

                $ext = self::MIME_EXTENSIONS[$info['mime']] ?? null;
                if ($ext === null) {
                    continue;
                }

                $path = 'news/rss/'.substr(hash('sha256', $imageUrl), 0, 20).'.'.$ext;
                $disk = Storage::disk('local');
                if ($disk->put($path, $bytes) && $disk->fileExists($path)) {
                    return $path;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }

    private function ensureFallbackImageStored(string $category): string
    {
        $fallbacks = config('news_sync.fallback_images', []);
        $relativePublic = $fallbacks[$category] ?? 'images/figma-dashboard-news.jpeg';
        $sourceFile = public_path($relativePublic);

        if (! is_file($sourceFile)) {
            $sourceFile = public_path('images/figma-dashboard-news.jpeg');
        }

        $ext = strtolower(pathinfo($sourceFile, PATHINFO_EXTENSION));
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }
        if (! in_array($ext, ['jpg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }

        $bucket = Str::slug($category) ?: 'kesiapsiagaan';
        $targetPath = 'news/rss/fallback-'.$bucket.'.'.$ext;
        $disk = Storage::disk('local');

        if (is_file($sourceFile)) {
            $bytes = @file_get_contents($sourceFile);
            if ($bytes !== false && $bytes !== '') {
                $existingSize = $disk->fileExists($targetPath) ? $disk->size($targetPath) : -1;
                if ($existingSize !== strlen($bytes)) {
                    $disk->put($targetPath, $bytes);
                }
            }
        }

        return $targetPath;
    }

    private function ensureUniqueSlug(string $base): string
    {
        $slug = $base;
        $suffix = 2;
        while (NewsArticle::query()->where('slug', $slug)->exists()) {
            $slug = Str::limit($base, 180, '').'-'.$suffix++;
        }

        return $slug;
    }

    private function cleanPlainText(string $value): string
    {
        $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $stripped = strip_tags($decoded);
        $normalized = (string) preg_replace('/\s+/u', ' ', $stripped);

        return trim($normalized);
    }
}
