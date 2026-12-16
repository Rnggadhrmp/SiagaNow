@php($guide = app(\App\Services\ResidentGuides::class)->all()['topics']['longsor'])
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.favicons')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informasi Tanah Longsor | SiagaNow</title>
    <meta name="description" content="Mengenal tanda dan langkah kesiapsiagaan menghadapi tanah longsor.">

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
<body data-page="landslide" class="min-h-screen">

@include('partials.topo-background')

@include('partials.site-navbar')

<main class="sn-subpage" aria-labelledby="ls-page-title">

    <!-- Compact Operational Header Bar -->
    <section class="sn-op-header bento-card" data-reveal data-reveal-delay="0">
        <div class="sn-op-header-copy">
            <span class="sn-op-eyebrow">
                <span class="sn-sonar-dot sn-sonar-dot--emerald" aria-hidden="true"></span>
                Edukasi Kebencanaan · Sumatera Barat
            </span>
            <h1 id="ls-page-title">Mengenal Bencana Tanah Longsor</h1>
            <p class="sn-op-sub">Kenali tanda awal pergerakan tanah, langkah penyelamatan cepat, serta upaya mitigasi lereng di sekitar tempat tinggal Anda.</p>
        </div>
        <div class="sn-op-actions">
            <span class="sn-op-chip">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 19 6.5-11 4.5 7 2.5-3.5L21 19H3Z"/></svg>
                Panduan Tanah Longsor
            </span>
            <a class="sn-op-btn" href="{{ route('panduan-kesiapsiagaan') }}">
                Panduan Kesiapsiagaan <span aria-hidden="true">→</span>
            </a>
        </div>
    </section>

    <!-- Visual Banner & Definition Card -->
    <section class="edu-hero-bento bento-card" data-reveal data-reveal-delay="50" aria-label="Gambaran umum tanah longsor">
        <figure class="edu-banner-frame">
            <img src="{{ asset('images/figma-landslide-banner.png') }}" alt="Material longsor di lereng dekat rumah" fetchpriority="high">
            <figcaption class="edu-banner-overlay">
                <span class="edu-banner-badge">SIAGA LONGSOR</span>
                <h2>Waspadai Lereng &amp; Retakan Tanah Sejak Dini</h2>
                <p>Pergerakan massa tanah dapat terjadi tiba-tiba saat hujan lebat mengguyur lereng yang labil.</p>
            </figcaption>
        </figure>

        <div class="edu-intro-box">
            <span class="edu-icon-well edu-icon-well--warning" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m3 19 6.5-11 4.5 7 2.5-3.5L21 19H3Z" fill="currentColor" fill-opacity="0.16"/><path d="M12 8v3"/></svg>
            </span>
            <p>{{ $guide['summary'] }}</p>
        </div>
    </section>

    <!-- 2-Column Balanced Guidance Grid -->
    <div class="edu-split-grid">
        <div class="edu-stack-col">
            <section class="edu-card bento-card" data-reveal data-reveal-delay="90" aria-labelledby="ls-actions-title">
                <div class="edu-card-head">
                    <span class="edu-icon-well edu-icon-well--warning" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" fill="currentColor" fill-opacity="0.16"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                    </span>
                    <div>
                        <span class="edu-card-kicker">Respons Cepat</span>
                        <h2 id="ls-actions-title">{{ $guide['sections'][1]['title'] }}</h2>
                    </div>
                </div>
                <ol class="edu-step-list">
                    <li>{{ $guide['sections'][1]['items'][0] }}</li>
                    <li>{{ $guide['sections'][1]['items'][1] }}</li>
                    <li>{{ $guide['sections'][1]['items'][2] }}</li>
                </ol>
            </section>

            <section class="edu-card bento-card" data-reveal data-reveal-delay="130" aria-labelledby="ls-before-title">
                <div class="edu-card-head">
                    <span class="edu-icon-well edu-icon-well--teal" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4.5 6.25v5.25c0 4.85 3.2 8.95 7.5 10.5 4.3-1.55 7.5-5.65 7.5-10.5V6.25L12 3Z" fill="currentColor" fill-opacity="0.14"/><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <div>
                        <span class="edu-card-kicker">Kesiapsiagaan Awal</span>
                        <h2 id="ls-before-title">{{ $guide['sections'][0]['title'] }}</h2>
                    </div>
                </div>
                <ol class="edu-step-list">
                    <li>{{ $guide['sections'][0]['items'][0] }}</li>
                    <li>{{ $guide['sections'][0]['items'][1] }}</li>
                    <li>{{ $guide['sections'][0]['items'][2] }}</li>
                </ol>
            </section>
        </div>

        <section class="edu-card bento-card" data-reveal data-reveal-delay="110" aria-labelledby="ls-tips-title">
            <div class="edu-card-head">
                <span class="edu-icon-well edu-icon-well--emerald" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z" fill="currentColor" fill-opacity="0.16"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>
                </span>
                <div>
                    <span class="edu-card-kicker">Pencegahan Berkelanjutan</span>
                    <h2 id="ls-tips-title">{{ $guide['sections'][2]['title'] }}</h2>
                </div>
            </div>
            <ol class="edu-step-list">
                <li>{{ $guide['sections'][2]['items'][0] }}</li>
                <li>{{ $guide['sections'][2]['items'][1] }}</li>
                <li>{{ $guide['sections'][2]['items'][2] }}</li>
                <li>{{ $guide['sections'][2]['items'][3] }}</li>
                <li>{{ $guide['sections'][2]['items'][4] }}</li>
                <li>{{ $guide['sections'][2]['items'][5] }}</li>
                <li>{{ $guide['sections'][2]['items'][6] }}</li>
            </ol>
        </section>
    </div>

    <aside class="edu-safety-card bento-card" data-reveal data-reveal-delay="170">
        <span class="edu-icon-well edu-icon-well--warning" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.14"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
        </span>
        <div>
            <strong>Catatan keselamatan:</strong>
            Halaman ini berisi edukasi umum mengenai tanah longsor, bukan peringatan bahaya secara langsung. Untuk keadaan darurat, ikuti arahan petugas setempat dan informasi resmi dari BMKG, BNPB, atau BPBD.
        </div>
    </aside>

</main>

@include('partials.site-footer', ['footerContext' => 'Kesiapsiagaan Bencana Tanah Longsor'])

</body>
</html>
