<!doctype html>
<html lang="id">
<head>
    @include('partials.favicons')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pusat Notifikasi | SiagaNow</title>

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
<body data-page="notifications" class="min-h-screen">
    @include('partials.topo-background')
    @include('partials.site-navbar')

    @php
        $examples = [];
        if (! $personal && ! count($events) && ! $cursor && ($currentPage ?? 1) === 1) {
            foreach (app(\App\Services\ResidentTraining::class)->read()['notifications'] ?? [] as $notice) {
                $examples[] = $notice + ['observed_at' => $notice['at'], 'display_source' => $notice['source']];
            }

        }
    @endphp
    <main class="sn-subpage sn-notice-page" aria-labelledby="notice-page-title">
        <section class="sn-op-header bento-card">
            <div class="sn-op-header-copy">
                <span class="sn-op-eyebrow">
                    <span class="sn-sonar-dot sn-sonar-dot--emerald" aria-hidden="true"></span>
                    Peringatan &amp; Pembaruan
                </span>
                <h1 id="notice-page-title">Pusat Notifikasi</h1>
                <p class="sn-op-sub">Riwayat peringatan banjir dan pembaruan status dari layanan SiagaNow.</p>
            </div>
            <div class="sn-op-actions">
                <div class="sn-notice-counter" aria-label="{{ $unreadCount }} notifikasi belum dibaca">
                    <span class="sn-notice-counter-num">{{ $unreadCount }}</span>
                    <span class="sn-notice-counter-label">Belum dibaca</span>
                </div>
            </div>
        </section>

        <section class="sn-notice-board bento-card" aria-labelledby="notice-list-title">
            <header class="sn-notice-board-head">
                <div>
                    <span class="edu-card-kicker">Arsip Layanan</span>
                    <h2 id="notice-list-title">Riwayat notifikasi</h2>
                </div>
                <span class="sn-op-chip">{{ count($examples ?: $events) }} notifikasi</span>
            </header>

            <nav class="sn-op-actions flex-wrap" aria-label="Kategori notifikasi">
                <a class="sn-notice-btn" @if(!$personal) aria-current="page" @endif href="{{ route('notifications.index') }}">Peringatan banjir ({{ $warningsUnread }})</a>
                <a class="sn-notice-btn" @if($personal) aria-current="page" @endif href="{{ route('notifications.index', ['category' => 'reports']) }}">Laporan saya ({{ $reportsUnread }})</a>
            </nav>
            <div class="sn-notice-list" aria-label="Daftar notifikasi">
                @forelse(($examples ?: $events) as $event)
                    @if($personal)
                        @include('notifications.report')
                        @continue
                    @endif
                    @php
                        $statusLabels = ['normal' => 'NORMAL', 'warning' => 'WASPADA', 'danger' => 'SIAGA', 'unknown' => 'Belum diketahui'];
                        $rawStatus = $event['status'] ?? null;
                        $statusKey = is_string($rawStatus) && array_key_exists($rawStatus, $statusLabels) ? $rawStatus : 'unknown';
                        $observedAt = $event['observed_at'] ?? null;
                        $detailParams = ['event' => $event['id']];
                        if (! empty($cursor)) {
                            $detailParams['cursor'] = $cursor;
                        } elseif (isset($currentPage) && $currentPage > 1) {
                            $detailParams['page'] = $currentPage;
                        }
                    @endphp

                    <a class="sn-notice-item {{ $event['is_read'] ? 'is-read' : 'is-unread' }}" @unless($examples)href="{{ route('notifications.show', $detailParams) }}"@endunless>
                        <div class="sn-notice-item-top">
                            <div class="sn-notice-badges">
                                <span class="sn-notice-badge sn-notice-badge--{{ $statusKey }}">{{ $examples ? $event['category'] : $statusLabels[$statusKey] }}</span>
                            </div>
                            <span class="sn-notice-read-pill {{ $event['is_read'] ? 'is-read' : 'is-unread' }}">
                                {{ $event['is_read'] ? 'Sudah dibaca' : 'Belum dibaca' }}
                            </span>
                        </div>

                        <h3 class="sn-notice-item-title">{{ $event['title'] }}</h3>
                        <p class="sn-notice-item-body">{{ $event['body'] }}</p>

                        <div class="sn-notice-item-meta">
                            <span>
                                <strong class="sn-notice-meta-key">Sumber:</strong>
                                {{ $event['display_source'] }}
                            </span>
                            @if($observedAt)
                                <time datetime="{{ $observedAt }}">
                                    <strong class="sn-notice-meta-key">Waktu:</strong>
                                    {{ \Illuminate\Support\Carbon::parse($observedAt)->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB
                                </time>
                            @else
                                <span>
                                    <strong class="sn-notice-meta-key">Waktu:</strong>
                                    Waktu tidak tersedia
                                </span>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="sn-notice-empty" role="status">
                        <span class="edu-icon-well edu-icon-well--teal" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8.5a6 6 0 0 0-12 0c0 6-2.5 7.75-2.5 7.75h17S18 14.5 18 8.5Z"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
                        </span>
                        <div>
                            @if($cursor || (isset($currentPage) && $currentPage > 1))
                                <h3>Tidak ada notifikasi pada halaman ini</h3>
                                <p>Kembali ke halaman pertama untuk melihat riwayat terbaru.</p>
                            @else
                                <h3>Belum ada notifikasi</h3>
                                <p>{{ $personal ? ($paginator ? 'Pembaruan laporan Anda akan muncul di sini.' : 'Pembaruan laporan belum tersedia.') : 'Riwayat peringatan akan muncul di sini saat tersedia.' }}</p>
                            @endif
                        </div>
                    </div>
                @endforelse
            </div>

            @if(isset($paginator) && $paginator && $paginator->hasPages())
                @php
                    $cur = $paginator->currentPage();
                    $last = $paginator->lastPage();
                    $pageSlots = [];
                    if ($last <= 7) {
                        $pageSlots = range(1, $last);
                    } else {
                        $pageSlots[] = 1;
                        $start = max(2, $cur - 1);
                        $end = min($last - 1, $cur + 1);
                        if ($start > 2) {
                            $pageSlots[] = 'ellipsis';
                        }
                        for ($p = $start; $p <= $end; $p++) {
                            $pageSlots[] = $p;
                        }
                        if ($end < $last - 1) {
                            $pageSlots[] = 'ellipsis';
                        }
                        $pageSlots[] = $last;
                    }
                @endphp
                <nav class="sn-notice-pagination sn-notice-pagination--numbered" aria-label="Halaman riwayat notifikasi">
                    <span class="sn-notice-page-summary">
                        Halaman <strong>{{ $cur }}</strong> dari <strong>{{ $last }}</strong>
                        <span aria-hidden="true">·</span>
                        Total {{ $paginator->total() }} notifikasi
                    </span>

                    <div class="sn-notice-page-controls">
                        @if($paginator->onFirstPage())
                            <span class="sn-notice-page-btn is-disabled" aria-disabled="true">← Sebelumnya</span>
                        @else
                            <a class="sn-notice-page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">← Sebelumnya</a>
                        @endif

                        <div class="sn-notice-page-numbers">
                            @foreach($pageSlots as $slot)
                                @if($slot === 'ellipsis')
                                    <span class="sn-notice-page-ellipsis" aria-hidden="true">…</span>
                                @elseif($slot === $cur)
                                    <span class="sn-notice-page-num is-active" aria-current="page">{{ $slot }}</span>
                                @else
                                    <a class="sn-notice-page-num" href="{{ $paginator->url($slot) }}" aria-label="Halaman {{ $slot }}">{{ $slot }}</a>
                                @endif
                            @endforeach
                        </div>

                        @if($paginator->hasMorePages())
                            <a class="sn-notice-page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya →</a>
                        @else
                            <span class="sn-notice-page-btn is-disabled" aria-disabled="true">Berikutnya →</span>
                        @endif
                    </div>
                </nav>
            @elseif($previousCursor || $nextCursor || $cursor)
                <nav class="sn-notice-pagination" aria-label="Halaman riwayat notifikasi">
                    @if($previousCursor)
                        <a class="sn-notice-btn" href="{{ route('notifications.index', ['cursor' => $previousCursor]) }}" rel="prev">← Notifikasi lebih baru</a>
                    @endif
                    @if($nextCursor)
                        <a class="sn-notice-btn" href="{{ route('notifications.index', ['cursor' => $nextCursor]) }}" rel="next">Notifikasi lebih lama →</a>
                    @else
                        <span class="sn-notice-end-note">Akhir riwayat pada halaman ini.</span>
                    @endif
                    @if($cursor)
                        <a class="sn-notice-btn" href="{{ route('notifications.index') }}">Ke halaman pertama</a>
                    @endif
                </nav>
            @endif
        </section>
    </main>

    @include('partials.site-footer', ['footerContext' => 'Pusat Notifikasi'])
</body>
</html>
