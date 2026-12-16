<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.favicons')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berita Kebencanaan | SiagaNow</title>
    <meta name="description" content="Informasi berita kebencanaan SiagaNow. Berita ditampilkan berdasarkan sumber resmi, sinkronisasi RSS kebencanaan, dan arsip kurasi redaksi.">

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

    $activeCategory = $activeCategory ?? 'semua';
    $categoryCounts = $categoryCounts ?? [
        'semua' => ($articles ?? collect())->count(),
        'banjir' => 0,
        'tanah-longsor' => 0,
        'kesiapsiagaan' => 0,
    ];
    $latestArticles = $latestArticles ?? collect();

    $filterTabs = [
        'semua' => 'Semua',
        ...(!empty($categoryCounts['kabar-warga']) ? ['kabar-warga' => 'Kabar Warga'] : []),
        'banjir' => 'Banjir',
        'tanah-longsor' => 'Tanah Longsor',
        'kesiapsiagaan' => 'Kesiapsiagaan',
    ];
@endphp

@include('partials.topo-background')

@include('partials.site-navbar')

<main class="sn-subpage news-listing-content news-editorial-page" aria-labelledby="page-title">

    <!-- Compact Operational Header Bar -->
    <section class="sn-op-header bento-card" data-reveal data-reveal-delay="0">
        <div class="sn-op-header-copy">
            <span class="sn-op-eyebrow">
                <span class="sn-sonar-dot sn-sonar-dot--emerald" aria-hidden="true"></span>
                Katalog &amp; Kanal Resmi · Berita Kebencanaan
            </span>
            <h1 id="page-title">Semua Berita</h1>
            <p class="sn-op-sub">{{ !empty($categoryCounts['kabar-warga']) ? 'Temukan berita dari sumber resmi dan cerita fiksi di Kabar Warga.' : 'Berita banjir, tanah longsor, dan kesiapsiagaan dari sumber resmi.' }}</p>
        </div>
        <div class="sn-op-actions">
            <span class="sn-op-chip">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M10 6h8"/><path d="M10 10h8"/><path d="M10 14h5"/></svg>
                {{ $categoryCounts['semua'] ?? 0 }} Artikel Terbit
            </span>
        </div>
    </section>

    <!-- Category Filter Pills -->
    <nav class="news-filter-bar bento-card" aria-label="Filter kategori berita" data-reveal data-reveal-delay="30">
        <span class="news-filter-label">Kategori</span>
        <div class="news-filter-pills" role="list">
            @foreach($filterTabs as $slug => $label)
                @php($isCurrent = $activeCategory === $slug)
                <a
                    href="{{ $slug === 'semua' ? route('berita-kebencanaan') : route('berita-kebencanaan', ['kategori' => $slug]) }}"
                    class="news-filter-pill {{ $isCurrent ? 'is-active' : '' }}"
                    @if($isCurrent) aria-current="true" @endif
                >
                    <span>{{ $label }}</span>
                    <span class="news-filter-count">{{ $categoryCounts[$slug] ?? 0 }}</span>
                </a>
            @endforeach
        </div>
    </nav>

    <!-- 2-Column Editorial Layout -->
    <div class="news-editorial-layout">

        <!-- Left / Main Editorial Column -->
        <div class="news-editorial-main">
            @if(($articles ?? collect())->isNotEmpty())
                <aside class="edu-safety-card edu-safety-card--compact bento-card" data-reveal data-reveal-delay="45">
                    <span class="edu-icon-well edu-icon-well--warning" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.14"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
                    </span>
                    <div>
                        <strong>Verifikasi sumber berita.</strong> Setiap artikel mencantumkan tanggal terbit dan tautan publikasi asal. Buka kanal resmi BPBD atau BNPB untuk peringatan dini aktif.
                    </div>
                </aside>

                <section class="news-editorial-list news-articles" aria-label="Artikel SiagaNow">
                    @foreach($articles as $article)
                        @php($official = $article->officialSource())
                        @php($bucket = $article->categoryBucket())
                        @php($location = $article->resolvedLocation())
                        @php($thumbUrl = $article->thumbnailUrl())
                        @php($fallbackUrl = $article->fallbackImageUrl())
                        <article class="news-editorial-card bento-card">
                            <a class="news-editorial-thumb" href="{{ route('news.show', $article) }}" aria-label="{{ $cleanText($article->title) }}">
                                <img
                                    src="{{ $thumbUrl }}"
                                    alt="{{ $cleanText($article->image_alt ?: $article->title) }}"
                                    decoding="async"
                                    onerror="this.onerror=null;this.src='{{ $fallbackUrl }}';"
                                >
                                <span class="news-thumb-chip news-cat-chip--{{ $bucket }}">
                                    {{ $cleanText($article->category) }}
                                </span>
                            </a>

                            <div class="news-editorial-body">
                                <div class="news-editorial-meta-top">
                                    <span class="news-category-badge news-cat-badge--{{ $bucket }}">{{ $cleanText($article->category) }}</span>
                                    @if($location)
                                        <span class="news-location-chip">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                            {{ $cleanText($location) }}
                                        </span>
                                    @endif
                                    <span class="news-source-text">
                                        {{ $article->is_simulation ? ($article->exists ? 'Data Simulasi · Contoh Data SiagaNow' : 'Cerita fiksi') : $cleanText($article->source_name ?? 'Sumber tidak dicantumkan') }}
                                    </span>
                                </div>

                                <h2 class="news-editorial-title">
                                    <a href="{{ route('news.show', $article) }}">{{ $cleanText($article->title) }}</a>
                                </h2>

                                <p class="news-editorial-excerpt">{{ $cleanText($article->summary) }}</p>

                                <div class="news-editorial-footer">
                                    <span class="news-bento-date">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                                        {{ $official ? 'Arsip sumber · '.$official['date'] : $article->published_at?->format('d M Y') }}
                                    </span>

                                    <a class="news-read-btn" href="{{ route('news.show', $article) }}" aria-label="Baca selengkapnya: {{ $cleanText($article->title) }}">
                                        <span>Baca selengkapnya</span>
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </section>

                @if($articles->hasPages())
                    <div class="news-pagination-wrap bento-card">
                        {{ $articles->links() }}
                    </div>
                @endif
            @else
                <aside class="news-empty-state bento-card" data-reveal data-reveal-delay="50">
                    <span class="edu-icon-well edu-icon-well--warning" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.14"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
                    </span>
                    <div class="news-empty-copy">
                        @if($activeCategory !== 'semua')
                            <strong>Belum ada artikel pada kategori "{{ $filterTabs[$activeCategory] ?? $activeCategory }}".</strong>
                            <p>Silakan pilih kategori lain atau tampilkan seluruh berita kebencanaan yang tersedia.</p>
                            <a class="news-read-btn" href="{{ route('berita-kebencanaan') }}">Tampilkan Semua Berita</a>
                        @else
                            <strong>Belum ada berita terbaru.</strong>
                            <p>Kunjungi kanal resmi BNPB atau BPBD Sumatera Barat untuk pembaruan terkini.</p>
                        @endif
                    </div>
                </aside>
            @endif
        </div>

        <!-- Right Editorial Sidebar -->
        <aside class="news-editorial-sidebar" aria-label="Berita terbaru dan kanal resmi">

            @if($latestArticles->isNotEmpty())
                <section class="news-sidebar-card bento-card" aria-labelledby="sidebar-latest-heading">
                    <div class="news-sidebar-head">
                        <span class="news-sidebar-kicker">Pembaruan</span>
                        <h2 id="sidebar-latest-heading">Berita Terbaru</h2>
                    </div>

                    <ul class="news-compact-list">
                        @foreach($latestArticles as $latest)
                            @php($latestBucket = $latest->categoryBucket())
                            @php($latestOfficial = $latest->officialSource())
                            <li>
                                <a class="news-compact-item" href="{{ route('news.show', $latest) }}">
                                    <span class="news-compact-thumb">
                                        <img
                                            src="{{ $latest->thumbnailUrl() }}"
                                            alt=""
                                            decoding="async"
                                            onerror="this.onerror=null;this.src='{{ $latest->fallbackImageUrl() }}';"
                                        >
                                    </span>
                                    <span class="news-compact-copy">
                                        <span class="news-compact-cat news-cat-text--{{ $latestBucket }}">{{ $cleanText($latest->category) }}</span>
                                        <strong class="news-compact-title">{{ $cleanText($latest->title) }}</strong>
                                        <span class="news-compact-date">{{ $latestOfficial ? $latestOfficial['date'] : $latest->published_at?->format('d M Y') }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="news-sidebar-card bento-card" aria-labelledby="sidebar-channels-heading">
                <div class="news-sidebar-head">
                    <span class="news-sidebar-kicker">Rujukan Resmi Instansi</span>
                    <h2 id="sidebar-channels-heading">Kanal Publikasi Pemerintah</h2>
                </div>

                <div class="news-sidebar-channels">
                    <a class="news-sidebar-channel" href="https://bpbd.sumbarprov.go.id/publikasi/berita" target="_blank" rel="noopener noreferrer">
                        <span class="edu-icon-well edu-icon-well--teal" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/></svg>
                        </span>
                        <span class="news-sidebar-channel-copy">
                            <strong>BPBD Sumatera Barat</strong>
                            <small>Publikasi dan informasi wilayah Sumbar</small>
                        </span>
                        <svg class="news-ext-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                    </a>

                    <a class="news-sidebar-channel" href="https://bnpb.go.id/berita" target="_blank" rel="noopener noreferrer">
                        <span class="edu-icon-well edu-icon-well--emerald" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.14"/><path d="M3.6 9h16.8"/><path d="M3.6 15h16.8"/><path d="M12 3a14 14 0 0 1 0 18"/><path d="M12 3a14 14 0 0 0 0 18"/></svg>
                        </span>
                        <span class="news-sidebar-channel-copy">
                            <strong>BNPB Nasional</strong>
                            <small>Indeks berita &amp; perkembangan penanganan</small>
                        </span>
                        <svg class="news-ext-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                    </a>

                    <a class="news-sidebar-channel" href="https://data.bnpb.go.id/dataset/data-bencana-indonesia" target="_blank" rel="noopener noreferrer">
                        <span class="edu-icon-well edu-icon-well--weather" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="8" ry="3" fill="currentColor" fill-opacity="0.14"/><path d="M4 5v6c0 1.66 3.58 3 8 3s8-1.34 8-3V5"/><path d="M4 11v6c0 1.66 3.58 3 8 3s8-1.34 8-3v-6"/></svg>
                        </span>
                        <span class="news-sidebar-channel-copy">
                            <strong>Portal Satu Data Bencana</strong>
                            <small>Arsip dataset historis bencana Indonesia</small>
                        </span>
                        <svg class="news-ext-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>
                    </a>
                </div>
            </section>
        </aside>

    </div>

</main>

@include('partials.site-footer', ['footerContext' => 'Berita Kebencanaan'])

</body>
</html>
