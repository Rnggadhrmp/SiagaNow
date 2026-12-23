<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.favicons')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Status Laporan Saya | SiagaNow</title>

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
<body data-page="report-status" class="min-h-screen">
    @include('partials.topo-background')
    @include('partials.site-navbar')

    @php
        $examples = [];
        if (count($reports) === 0 && !request()->hasAny(['page', 'cursor'])) {
            foreach (app(\App\Services\ResidentTraining::class)->read()['reports'] ?? [] as $report) {
                $examples[] = (object) [
                    'id' => $report['id'], 'title' => $report['title'], 'description' => $report['description'],
                    'status' => match ($report['status_label']) {
                        'Diterima' => 'submitted', 'Dalam peninjauan' => 'under_review', 'Selesai' => 'closed', default => 'unknown',
                    },
                    'label' => $report['status_label'], 'history' => $report['history'],
                    'created_at' => \Carbon\Carbon::parse($report['submitted_at']),
                    'occurred_at' => \Carbon\Carbon::parse($report['occurred_at']),
                    'event_type' => $report['kind'].' · '.$report['district'], 'evidence_paths' => null,
                ];
            }
        }
    @endphp
    <main class="sn-subpage sn-report-status-page" aria-labelledby="report-history-title">
        <section class="sn-op-header bento-card">
            <div class="sn-op-header-copy">
                <span class="sn-op-eyebrow">
                    <span class="sn-sonar-dot sn-sonar-dot--emerald" aria-hidden="true"></span>
                    Riwayat Pelaporan Warga
                </span>
                <h1 id="report-history-title">Status Laporan Saya</h1>
                <p class="sn-op-sub">{{ $examples ? 'Anda belum mengirim laporan. Riwayat berikut adalah cerita fiksi.' : 'Hanya laporan yang dikirim dari akun ini yang ditampilkan. Status awal menunggu pemeriksaan petugas.' }}</p>
            </div>
            <div class="sn-op-actions">
                @isset($detail)
                <a class="sn-notice-btn" href="{{ route('notifications.index', ['category' => 'reports', 'page' => max(1, request()->integer('page'))]) }}">Kembali ke notifikasi</a>
                @else
                <a href="{{ route('report') }}" class="sn-notice-btn">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                    <span>Kembali ke formulir laporan</span>
                </a>
                @endisset
            </div>
        </section>

        <section class="sn-report-status-list" aria-label="Daftar laporan">
            @forelse (($examples ?: $reports) as $report)
                <article class="sn-report-status-card bento-card" data-report-status="{{ $report->status }}">
                    <div class="sn-report-status-top">
                        <div class="sn-report-status-head">
                            <p class="sn-report-status-id">Laporan #{{ $report->id }} · {{ $report->created_at?->format('d M Y, H:i') }}</p>
                            <h2>{{ $report->title }}</h2>
                            <p class="sn-report-status-meta">
                                {{ $report->event_type }} · Kejadian
                                @if($report->occurred_at)
                                    <time datetime="{{ $report->occurred_at->toIso8601String() }}">{{ $report->occurred_at->format('d M Y, H:i') }} {{ $examples ? 'WIB' : 'UTC' }}</time>
                                @else
                                    —
                                @endif
                            </p>
                        </div>
                        <span @class([
                            'sn-notice-badge',
                            'sn-notice-badge--warning' => in_array($report->status, ['submitted', 'under_review'], true),
                            'sn-notice-badge--normal' => $report->status === 'verified',
                            'sn-notice-badge--danger' => $report->status === 'rejected',
                            'sn-notice-badge--unknown' => ! in_array($report->status, ['submitted', 'under_review', 'verified', 'rejected'], true),
                        ])>
                            {{ $report->label ?? match ($report->status) {
                                'submitted' => 'Dikirim',
                                'under_review' => 'Dalam peninjauan',
                                'verified' => 'Terverifikasi',
                                'rejected' => 'Ditolak pada peninjauan',
                                'closed' => 'Ditutup',
                                default => 'Belum diketahui',
                            } }}
                        </span>
                    </div>

                    <p class="sn-report-status-body">{{ $report->description }}</p>

                    @if ($examples)
                        <p class="sn-report-status-evidence">{{ collect($report->history)->map(fn ($step) => \Carbon\Carbon::parse($step['at'])->format('H:i').' WIB · '.$step['label'])->join(' → ') }}</p>
                    @endif
                    @if ($report->evidence_paths)
                        <p class="sn-report-status-evidence">{{ count($report->evidence_paths) }} lampiran tersimpan secara privat</p>
                    @endif
                </article>
            @empty
                <div class="sn-notice-empty bento-card" role="status">
                    <span class="edu-icon-well edu-icon-well--emerald" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M5 21V4.5"/><path d="M5 5.5c3.5-1.6 6.5 1.6 10 0 1.4-.65 2.7-.85 4-.45v9.8c-1.3-.4-2.6-.2-4 .45-3.5 1.6-6.5-1.6-10 0"/></svg>
                    </span>
                    <div class="sn-report-empty-copy">
                        <h2>Belum ada laporan</h2>
                        <p>Laporan yang kamu kirim akan tampil di sini setelah berhasil disimpan.</p>
                        <a href="{{ route('report') }}" class="sn-notice-btn sn-notice-btn--primary">Buat laporan</a>
                    </div>
                </div>
            @endforelse
        </section>

        @if(!isset($detail) && $reports->hasPages())
            <div class="news-pagination-wrap bento-card">
                {{ $reports->links() }}
            </div>
        @endif

        <aside class="sn-profile-disclosure bento-card">
            <span class="edu-icon-well edu-icon-well--teal" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.14"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
            </span>
            <p>Status hanya berubah setelah tindakan pemeriksaan yang berwenang. Saat ini laporan baru tercatat sebagai menunggu pemeriksaan.</p>
        </aside>
    </main>

    @include('partials.site-footer', ['footerContext' => 'Status Laporan'])
</body>
</html>
