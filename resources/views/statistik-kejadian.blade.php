<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.favicons')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistik Kejadian | SiagaNow</title>
    <meta name="description" content="Informasi statistik kejadian banjir dan tanah longsor di SiagaNow. Data ditampilkan setelah sumber terverifikasi tersedia.">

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
<body data-page="statistics" class="min-h-screen">

@include('partials.topo-background')

@include('partials.site-navbar')

@php
    $training = app(\App\Services\ResidentTraining::class)->read();
    $stats = $training['statistics'] ?? null;
@endphp
<main class="sn-subpage" aria-labelledby="page-title">

    <!-- Compact Operational Header Bar -->
    <section class="sn-op-header bento-card" data-reveal data-reveal-delay="0">
        <div class="sn-op-header-copy">
            <span class="sn-op-eyebrow">
                <span class="sn-sonar-dot sn-sonar-dot--muted" aria-hidden="true"></span>
                Rekapitulasi Data · Sumatera Barat
            </span>
            <h1 id="page-title">Statistik Kejadian Bencana</h1>
            <p class="sn-op-sub">{{ $stats ? $training['source'].' · '.$training['city'].' · Banjir dan tanah longsor selama '.$stats['period_days'].' hari terakhir.' : 'Ringkasan banjir dan tanah longsor di Sumatera Barat.' }}</p>
        </div>
        <div class="sn-op-actions">
            <span class="sn-op-chip">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><rect x="7" y="12" width="3" height="6" rx="1"/><rect x="12" y="8" width="3" height="10" rx="1"/><rect x="17" y="5" width="3" height="13" rx="1"/></svg>
                {{ $stats ? 'Hingga '.\Carbon\Carbon::parse($stats['through'])->locale('id')->isoFormat('D MMMM YYYY') : 'Belum ada rekap resmi' }}
            </span>
        </div>
    </section>

    <!-- 3 KPI Metric Bento Cards -->
    <section class="stats-kpi-grid" aria-label="Status data statistik kejadian">
        <article class="stats-kpi-card bento-card" data-reveal data-reveal-delay="50">
            <div class="stats-kpi-top">
                <span class="edu-icon-well edu-icon-well--emerald" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><rect x="7" y="12" width="3" height="6" rx="1" fill="currentColor" fill-opacity="0.16"/><rect x="12" y="8" width="3" height="10" rx="1" fill="currentColor" fill-opacity="0.16"/><rect x="17" y="5" width="3" height="13" rx="1" fill="currentColor" fill-opacity="0.16"/></svg>
                </span>
                <span class="stats-status-pill">{{ $stats ? $stats['period_days'].' hari' : 'Belum tersedia' }}</span>
            </div>
            <p class="stats-kpi-label">Total Kejadian</p>
            <p class="stats-kpi-value">
                @if(is_numeric($stats['events'] ?? null))
                    <span data-countup data-countup-target="{{ (int) $stats['events'] }}">{{ number_format($stats['events'], 0, ',', '.') }}</span>
                @else
                    —
                @endif
            </p>
            <p class="stats-kpi-note">{{ $stats ? $stats['province'] : 'Belum ada rekap terverifikasi.' }}</p>
        </article>

        <article class="stats-kpi-card bento-card" data-reveal data-reveal-delay="90">
            <div class="stats-kpi-top">
                <span class="edu-icon-well edu-icon-well--teal" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.5C9 7.8 6.5 10.8 6.5 14a5.5 5.5 0 0 0 11 0c0-3.2-2.5-6.2-5.5-10.5Z" fill="currentColor" fill-opacity="0.16"/><path d="M9.5 14.5a2.5 2.5 0 0 0 2.5 2.5"/></svg>
                </span>
                <span class="stats-status-pill">{{ $stats ? $stats['period_days'].' hari' : 'Belum tersedia' }}</span>
            </div>
            <p class="stats-kpi-label">Kejadian Banjir</p>
            <p class="stats-kpi-value">
                @if(is_numeric($stats['by_type']['Banjir'] ?? null))
                    <span data-countup data-countup-target="{{ (int) $stats['by_type']['Banjir'] }}">{{ number_format($stats['by_type']['Banjir'], 0, ',', '.') }}</span>
                @else
                    —
                @endif
            </p>
            <p class="stats-kpi-note">{{ $stats ? $training['city'] : 'Belum ada rekap terverifikasi.' }}</p>
        </article>

        <article class="stats-kpi-card bento-card" data-reveal data-reveal-delay="130">
            <div class="stats-kpi-top">
                <span class="edu-icon-well edu-icon-well--warning" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m3 19 6.5-11 4.5 7 2.5-3.5L21 19H3Z" fill="currentColor" fill-opacity="0.16"/></svg>
                </span>
                <span class="stats-status-pill">{{ $stats ? $stats['period_days'].' hari' : 'Belum tersedia' }}</span>
            </div>
            <p class="stats-kpi-label">Kejadian Tanah Longsor</p>
            <p class="stats-kpi-value">
                @if(is_numeric($stats['by_type']['Longsor'] ?? null))
                    <span data-countup data-countup-target="{{ (int) $stats['by_type']['Longsor'] }}">{{ number_format($stats['by_type']['Longsor'], 0, ',', '.') }}</span>
                @else
                    —
                @endif
            </p>
            <p class="stats-kpi-note">{{ $stats ? $training['city'] : 'Belum ada rekap terverifikasi.' }}</p>
        </article>
    </section>

    <!-- Data Availability Semantic Alert -->
    <section class="edu-safety-card bento-card" data-reveal data-reveal-delay="160" aria-labelledby="data-status-title">
        <span class="edu-icon-well edu-icon-well--warning" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.14"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
        </span>
        <div>
            <span class="edu-safety-kicker">Dampak kejadian</span>
            <h2 id="data-status-title" class="edu-safety-title">{{ $stats ? $stats['affected_people'].' terdampak' : 'Data statistik belum tersedia' }}</h2>
            <p>{{ $stats['note'] ?? 'Lihat arsip BNPB untuk informasi resmi.' }}</p>
        </div>
    </section>

    <!-- 2-Column Roadmap / Requirements Bento Cards -->
    <section class="edu-grid-2" aria-label="Informasi pengembangan statistik">
        <article class="edu-card bento-card" data-reveal data-reveal-delay="190">
            <div class="edu-card-head">
                <span class="edu-icon-well edu-icon-well--emerald" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                </span>
                <div>
                    <span class="edu-card-kicker">Wilayah</span>
                    <h2>{{ $stats ? $stats['districts'].' kecamatan' : 'Cakupan wilayah' }}</h2>
                </div>
            </div>
            <ul class="edu-bullet-list">
                @forelse ($training['regions'] ?? [] as $region)
                    <li>{{ $region['district'] }} · {{ $region['events'] }} kejadian</li>
                @empty
                    <li>Belum ada rincian per kecamatan.</li>
                @endforelse
            </ul>
        </article>

        <article class="edu-card bento-card" data-reveal data-reveal-delay="220">
            <div class="edu-card-head">
                <span class="edu-icon-well edu-icon-well--teal" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="6.75" fill="currentColor" fill-opacity="0.14"/><path d="m20 20-4.25-4.25"/></svg>
                </span>
                <div>
                    <span class="edu-card-kicker">Cara membaca data</span>
                    <h2>Memahami angka kejadian</h2>
                </div>
            </div>
            <ul class="edu-bullet-list">
                <li>Setiap kejadian dihitung satu kali.</li>
                <li>Seseorang dapat terdampak lebih dari satu kejadian.</li>
                <li>Riwayat kejadian tidak menentukan risiko di lokasi Anda.</li>
            </ul>
        </article>
    </section>

    <!-- Bottom Note -->
    <aside class="news-dataset-note bento-card" data-reveal data-reveal-delay="250">
        <span class="edu-icon-well edu-icon-well--teal" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" fill="currentColor" fill-opacity="0.14"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h5"/></svg>
        </span>
        <p>Untuk arsip resmi, kunjungi <a href="https://data.bnpb.go.id/dataset/data-bencana-indonesia" target="_blank" rel="noopener noreferrer">Portal Satu Data Bencana BNPB ↗</a>.</p>
    </aside>

</main>

@include('partials.site-footer', ['footerContext' => 'Statistik Kejadian Bencana'])

</body>
</html>
