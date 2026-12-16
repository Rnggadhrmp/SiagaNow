@php($guide = app(\App\Services\ResidentGuides::class)->all()['topics']['banjir'])
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.favicons')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informasi Bencana Banjir | SiagaNow</title>
    <meta name="description" content="Panduan edukasi banjir dan kesiapsiagaan dari SiagaNow.">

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
<body data-page="flood" class="min-h-screen">

@include('partials.topo-background')

@include('partials.site-navbar')

<main class="sn-subpage" aria-labelledby="page-title">

    <!-- Compact Operational Header Bar -->
    <section class="sn-op-header bento-card" data-reveal data-reveal-delay="0">
        <div class="sn-op-header-copy">
            <span class="sn-op-eyebrow">
                <span class="sn-sonar-dot sn-sonar-dot--emerald" aria-hidden="true"></span>
                Edukasi Kebencanaan · Sumatera Barat
            </span>
            <h1 id="page-title">Mengenal Bencana Banjir</h1>
            <p class="sn-op-sub">Kenali penyebab banjir, langkah keselamatan saat air mulai naik, mitigasi lingkungan, serta tindakan aman setelah banjir surut.</p>
        </div>
        <div class="sn-op-actions">
            <span class="sn-op-chip">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3.5C9 7.8 6.5 10.8 6.5 14a5.5 5.5 0 0 0 11 0c0-3.2-2.5-6.2-5.5-10.5Z"/></svg>
                Panduan Banjir
            </span>
            <a class="sn-op-btn" href="{{ route('maps') }}">
                Buka Peta Evakuasi <span aria-hidden="true">→</span>
            </a>
        </div>
    </section>

    <!-- Hero Photo Frame + Documentation Gallery + Intro -->
    <section class="edu-hero-bento bento-card" data-reveal data-reveal-delay="50" aria-label="Gambaran dan dokumentasi bencana banjir">
        <figure class="edu-banner-frame">
            <img src="{{ asset('images/figma-dashboard-news.jpeg') }}" alt="Ilustrasi rumah terdampak banjir dari mockup SiagaNow; bukan dokumentasi kejadian terkini" loading="eager">
            <figcaption class="edu-banner-overlay">
                <span class="edu-banner-badge">SIAGA BANJIR</span>
                <h2>Kenali Risiko, Siapkan Diri, Selamatkan Keluarga</h2>
                <p>Kenali langkah aman sebelum, saat, dan setelah banjir terjadi di sekitar permukiman.</p>
            </figcaption>
        </figure>

        <div class="edu-photo-gallery" aria-label="Foto dokumentasi bencana banjir">
            <figure class="edu-photo-card">
                <div class="edu-photo-media">
                    <img src="https://commons.wikimedia.org/wiki/Special:FilePath/Flood_in_Katingan_Regency.jpg" alt="Kondisi banjir di Kabupaten Katingan, Kalimantan Tengah" loading="lazy" onerror="this.hidden = true; this.nextElementSibling.hidden = false;">
                    <div class="edu-photo-unavailable" hidden role="status">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="m3 17 5-5 4 4 3-3 6 6"/></svg>
                        <span>Foto tidak dapat dimuat. <a href="https://commons.wikimedia.org/wiki/File:Flood_in_Katingan_Regency.jpg" target="_blank" rel="noopener noreferrer">Buka sumber foto ↗</a></span>
                    </div>
                </div>
                <figcaption>
                    <strong>Dampak banjir</strong>
                    <span>Genangan dapat mengganggu aktivitas dan merusak lingkungan permukiman.</span>
                </figcaption>
            </figure>

            <figure class="edu-photo-card">
                <div class="edu-photo-media">
                    <img src="https://commons.wikimedia.org/wiki/Special:FilePath/Flood_in_Tanah_Laut_Regency.jpg" alt="Banjir di Kabupaten Tanah Laut, Kalimantan Selatan" loading="lazy" onerror="this.hidden = true; this.nextElementSibling.hidden = false;">
                    <div class="edu-photo-unavailable" hidden role="status">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="m3 17 5-5 4 4 3-3 6 6"/></svg>
                        <span>Foto tidak dapat dimuat. <a href="https://commons.wikimedia.org/wiki/File:Flood_in_Tanah_Laut_Regency.jpg" target="_blank" rel="noopener noreferrer">Buka sumber foto ↗</a></span>
                    </div>
                </div>
                <figcaption>
                    <strong>Waspada saat hujan deras</strong>
                    <span>Perhatikan kondisi sekitar dan ikuti arahan petugas setempat.</span>
                </figcaption>
            </figure>
        </div>

        <p class="edu-photo-source">Foto ilustrasi dari aset mockup SiagaNow dan arsip dokumentasi Wikimedia; bukan dokumentasi atau informasi kondisi banjir secara langsung.</p>

        <div class="edu-intro-box">
            <span class="edu-icon-well edu-icon-well--teal" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.5C9 7.8 6.5 10.8 6.5 14a5.5 5.5 0 0 0 11 0c0-3.2-2.5-6.2-5.5-10.5Z" fill="currentColor" fill-opacity="0.16"/><path d="M9.5 14.5a2.5 2.5 0 0 0 2.5 2.5"/></svg>
            </span>
            <p>{{ $guide['summary'] }}</p>
        </div>
    </section>

    <!-- 2x2 Bento Grid for Flood Guidance -->
    <section class="edu-grid-2" aria-label="Panduan kesiapsiagaan banjir">
        <article class="edu-card bento-card" data-reveal data-reveal-delay="80">
            <div class="edu-card-head">
                <span class="edu-icon-well edu-icon-well--warning" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" fill="currentColor" fill-opacity="0.16"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                </span>
                <div>
                    <span class="edu-card-kicker">Respons Darurat</span>
                    <h2>{{ $guide['sections'][1]['title'] }}</h2>
                </div>
            </div>
            <ol class="edu-step-list">
                <li>{{ $guide['sections'][1]['items'][0] }}</li>
                <li>{{ $guide['sections'][1]['items'][1] }}</li>
                <li>{{ $guide['sections'][1]['items'][2] }}</li>
                <li>{{ $guide['sections'][1]['items'][3] }}</li>
                <li>{{ $guide['sections'][1]['items'][4] }}</li>
            </ol>
        </article>

        <article class="edu-card bento-card" data-reveal data-reveal-delay="110">
            <div class="edu-card-head">
                <span class="edu-icon-well edu-icon-well--emerald" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z" fill="currentColor" fill-opacity="0.16"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>
                </span>
                <div>
                    <span class="edu-card-kicker">Pencegahan</span>
                    <h2>{{ $guide['sections'][2]['title'] }}</h2>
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
        </article>

        <article class="edu-card bento-card" data-reveal data-reveal-delay="140">
            <div class="edu-card-head">
                <span class="edu-icon-well edu-icon-well--teal" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                </span>
                <div>
                    <span class="edu-card-kicker">Persiapan</span>
                    <h2>{{ $guide['sections'][0]['title'] }}</h2>
                </div>
            </div>
            <ol class="edu-step-list">
                <li>{{ $guide['sections'][0]['items'][0] }}</li>
                <li>{{ $guide['sections'][0]['items'][1] }}</li>
                <li>{{ $guide['sections'][0]['items'][2] }}</li>
                <li>{{ $guide['sections'][0]['items'][3] }}</li>
            </ol>
        </article>

        <article class="edu-card bento-card" data-reveal data-reveal-delay="170">
            <div class="edu-card-head">
                <span class="edu-icon-well edu-icon-well--weather" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-9.5Z" fill="currentColor" fill-opacity="0.14"/><path d="M9.5 21v-6.5h5V21"/></svg>
                </span>
                <div>
                    <span class="edu-card-kicker">Pemulihan Aman</span>
                    <h2>{{ $guide['sections'][3]['title'] }}</h2>
                </div>
            </div>
            <ol class="edu-step-list">
                <li>{{ $guide['sections'][3]['items'][0] }}</li>
                <li>{{ $guide['sections'][3]['items'][1] }}</li>
                <li>{{ $guide['sections'][3]['items'][2] }}</li>
                <li>{{ $guide['sections'][3]['items'][3] }}</li>
            </ol>
        </article>
    </section>

    <aside class="edu-safety-card bento-card" data-reveal data-reveal-delay="200">
        <span class="edu-icon-well edu-icon-well--warning" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.14"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
        </span>
        <div>
            <strong>Catatan keselamatan:</strong> Halaman ini berisi edukasi umum, bukan peringatan banjir secara langsung. Untuk keadaan darurat, ikuti arahan petugas setempat dan informasi resmi dari instansi berwenang.
        </div>
    </aside>

</main>

@include('partials.site-footer', ['footerContext' => 'Kesiapsiagaan Bencana Banjir dan Tanah Longsor'])

</body>
</html>
