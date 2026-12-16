<!doctype html>
<html lang="id">
<head>
    @include('partials.favicons')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    @php
        $cleanText = static function (?string $value): string {
            if ($value === null || $value === '') {
                return '';
            }
            return str_replace(
                [
                    "\u{00E2}\u{20AC}\u{201C}", "\u{00E2}\u{0080}\u{0093}",
                    "\u{00E2}\u{20AC}\u{201D}", "\u{00E2}\u{0080}\u{0094}",
                    "\u{00E2}\u{20AC}\u{2122}", "\u{00E2}\u{0080}\u{0099}",
                    "\u{00E2}\u{20AC}\u{2018}", "\u{00E2}\u{0080}\u{0098}",
                    "\u{00E2}\u{20AC}\u{0153}", "\u{00E2}\u{0080}\u{009C}",
                    "\u{00E2}\u{20AC}\u{009D}", "\u{00E2}\u{0080}\u{009D}",
                    "\u{00E2}\u{20AC}\u{00A6}", "\u{00E2}\u{0080}\u{00A6}",
                    "\u{00C2}\u{00B7}", "\u{00C2}\u{00A0}",
                ],
                [
                    '–', '–',
                    '—', '—',
                    '’', '’',
                    '‘', '‘',
                    '“', '“',
                    '”', '”',
                    '…', '…',
                    '·', ' ',
                ],
                $value
            );
        };

        $official = $article->officialSource();
        $sourceUrl = $article->publicSourceUrl();
        $bucket = $article->categoryBucket();
        $location = $article->resolvedLocation();
        $heroUrl = $article->thumbnailUrl();
        $fallbackUrl = $article->fallbackImageUrl();

        $latestArticles = $latestArticles ?? collect();
        $relatedArticles = $relatedArticles ?? collect();
        $otherArticles = $otherArticles ?? collect();
    @endphp
    <title>{{ $cleanText($article->title) }} · SiagaNow</title>
    <meta name="description" content="{{ $cleanText($article->summary) }}">

    <script>
        (function () {
            try {
                var stored = localStorage.getItem('siaganow-theme');
                var theme = (stored === 'dark' || stored === 'light')
                    ? stored
                    : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.setAttribute('data-theme', theme);
            } catch (e) {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/siaganow-design.css') }}">
</head>
<body data-page="news" class="min-h-screen">

@include('partials.topo-background')

@include('partials.site-navbar')

<main class="sn-subpage news-detail-page news-detail-editorial" aria-labelledby="article-title">

    <div class="news-detail-grid">

        <!-- Left / Main Reading Column (~68%) -->
        <article class="news-article-card news-article-card--editorial bento-card" data-reveal data-reveal-delay="0">
            <div class="news-article-topbar">
                <a class="news-return-btn" href="{{ route('berita-kebencanaan') }}">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                    <span>Kembali ke berita</span>
                </a>
                <div class="news-article-badges">
                    <span class="news-category-badge news-cat-badge--{{ $bucket }}">{{ $cleanText($article->category) }}</span>
                    @if($location)
                        <span class="news-location-chip">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                            {{ $cleanText($location) }}
                        </span>
                    @endif
                </div>
            </div>

            <header class="news-article-header">
                <h1 id="article-title">{{ $cleanText($article->title) }}</h1>

                <div class="news-article-meta">
                    <span class="news-article-meta-item">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        Terbit di SiagaNow · {{ $article->published_at?->format('d M Y') }}
                    </span>
                    <span class="news-meta-sep" aria-hidden="true">·</span>
                    <span class="news-article-meta-item">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/></svg>
                        @if($article->is_simulation)
                            {{ $article->exists ? 'Data Simulasi · Contoh Data SiagaNow' : 'Kabar Warga · Fiksi' }}
                        @else
                            {{ $cleanText($article->source_name ?? 'Sumber tidak dicantumkan') }}
                        @endif
                    </span>
                </div>

                @if($official)
                    <div class="news-official-archive-strip">
                        <p>Arsip sumber resmi · Terbit pada {{ $official['date'] }} · {{ $cleanText($official['location']) }}</p>
                        <p>SiagaNow memverifikasi tautan publikasi sumber. Ringkasan dikelola redaksi SiagaNow.</p>
                    </div>
                @endif

                <p class="news-article-lead">{{ $cleanText($article->summary) }}</p>
            </header>

            <figure class="news-article-media news-article-media--hero">
                <img
                    src="{{ $heroUrl }}"
                    alt="{{ $cleanText($article->image_alt ?: $article->title) }}"
                    onerror="this.onerror=null;this.src='{{ $fallbackUrl }}';"
                >
                @if($article->image_alt)
                    <figcaption class="news-hero-caption">{{ $cleanText($article->image_alt) }}</figcaption>
                @endif
            </figure>

            <div class="news-article-body">{{ $cleanText($article->body) }}</div>

            @if($sourceUrl)
                <footer class="news-article-source">
                    <span class="edu-icon-well edu-icon-well--emerald" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                    </span>
                    <div class="news-source-copy">
                        <span class="news-source-label">Sumber Publikasi</span>
                        <a href="{{ $sourceUrl }}" target="_blank" rel="noopener noreferrer">
                            {{ $cleanText($article->source_name ?? 'Buka artikel sumber') }} <span aria-hidden="true">↗</span>
                        </a>
                        <span class="news-source-url-preview">{{ $sourceUrl }}</span>
                    </div>
                </footer>
            @endif
        </article>

        <!-- Right Sticky Editorial Sidebar (~32%) -->
        <aside class="news-detail-sidebar" aria-label="Berita terkait dan lainnya">

            <!-- 1. Berita Terbaru -->
            <section class="news-sidebar-card bento-card" aria-labelledby="detail-latest-heading">
                <div class="news-sidebar-head">
                    <span class="news-sidebar-kicker">Terkini</span>
                    <h2 id="detail-latest-heading">Berita Terbaru</h2>
                </div>

                @if($latestArticles->isNotEmpty())
                    <ul class="news-compact-list">
                        @foreach($latestArticles as $item)
                            @php($itemBucket = $item->categoryBucket())
                            @php($itemOfficial = $item->officialSource())
                            <li>
                                <a class="news-compact-item" href="{{ route('news.show', $item) }}">
                                    <span class="news-compact-thumb">
                                        <img
                                            src="{{ $item->thumbnailUrl() }}"
                                            alt=""
                                            decoding="async"
                                            onerror="this.onerror=null;this.src='{{ $item->fallbackImageUrl() }}';"
                                        >
                                    </span>
                                    <span class="news-compact-copy">
                                        <span class="news-compact-cat news-cat-text--{{ $itemBucket }}">{{ $cleanText($item->category) }}</span>
                                        <strong class="news-compact-title">{{ $cleanText($item->title) }}</strong>
                                        <span class="news-compact-date">{{ $itemOfficial ? $itemOfficial['date'] : $item->published_at?->format('d M Y') }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="news-sidebar-empty">Belum ada berita terbaru lainnya.</p>
                @endif
            </section>

            <!-- 2. Berita Sejenis (same category) -->
            <section class="news-sidebar-card bento-card" aria-labelledby="detail-related-heading">
                <div class="news-sidebar-head">
                    <span class="news-sidebar-kicker">Kategori · {{ $cleanText($article->category) }}</span>
                    <h2 id="detail-related-heading">Berita Sejenis</h2>
                </div>

                @if($relatedArticles->isNotEmpty())
                    <ul class="news-compact-list">
                        @foreach($relatedArticles as $item)
                            @php($itemBucket = $item->categoryBucket())
                            @php($itemOfficial = $item->officialSource())
                            <li>
                                <a class="news-compact-item" href="{{ route('news.show', $item) }}">
                                    <span class="news-compact-thumb">
                                        <img
                                            src="{{ $item->thumbnailUrl() }}"
                                            alt=""
                                            decoding="async"
                                            onerror="this.onerror=null;this.src='{{ $item->fallbackImageUrl() }}';"
                                        >
                                    </span>
                                    <span class="news-compact-copy">
                                        <span class="news-compact-cat news-cat-text--{{ $itemBucket }}">{{ $cleanText($item->category) }}</span>
                                        <strong class="news-compact-title">{{ $cleanText($item->title) }}</strong>
                                        <span class="news-compact-date">{{ $itemOfficial ? $itemOfficial['date'] : $item->published_at?->format('d M Y') }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="news-sidebar-empty">Belum ada artikel sejenis lainnya dalam kategori ini.</p>
                @endif
            </section>

            <!-- 3. Berita Lainnya + CTA -->
            <section class="news-sidebar-card bento-card" aria-labelledby="detail-other-heading">
                <div class="news-sidebar-head">
                    <span class="news-sidebar-kicker">Jelajahi Arsip</span>
                    <h2 id="detail-other-heading">Berita Lainnya</h2>
                </div>

                @if($otherArticles->isNotEmpty())
                    <ul class="news-other-links">
                        @foreach($otherArticles as $item)
                            @php($itemOfficial = $item->officialSource())
                            <li>
                                <a class="news-other-link-item" href="{{ route('news.show', $item) }}">
                                    <span class="news-other-link-copy">
                                        <strong>{{ $cleanText($item->title) }}</strong>
                                        <small>{{ $cleanText($item->category) }} · {{ $itemOfficial ? $itemOfficial['date'] : $item->published_at?->format('d M Y') }}</small>
                                    </span>
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="news-sidebar-empty">Kembali ke katalog untuk melihat daftar publikasi lengkap.</p>
                @endif

                <a class="news-sidebar-cta" href="{{ route('berita-kebencanaan') }}">
                    <span>Lihat Semua Berita</span>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </a>
            </section>

        </aside>

    </div>

</main>

@include('partials.site-footer', ['footerContext' => 'Berita Kebencanaan'])

</body>
</html>
