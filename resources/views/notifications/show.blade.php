<!doctype html>
<html lang="id">
<head>
    @include('partials.favicons')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detail Notifikasi | SiagaNow</title>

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

    <main class="sn-subpage sn-notice-page sn-notice-page--detail" aria-labelledby="notice-detail-title">
        @php
            $statusLabels = ['normal' => 'NORMAL', 'warning' => 'WASPADA', 'danger' => 'SIAGA', 'unknown' => 'Belum diketahui'];
            $rawStatus = $event['status'] ?? null;
            $statusKey = is_string($rawStatus) && array_key_exists($rawStatus, $statusLabels) ? $rawStatus : 'unknown';
            $observedAt = $event['observed_at'] ?? null;
            $waterLevel = $event['water_level_cm'] ?? null;
            $backParams = [];
            $readParams = ['event' => $event['id']];
            if (! empty($cursor)) {
                $backParams['cursor'] = $cursor;
                $readParams['cursor'] = $cursor;
            } elseif (! empty($page) && $page > 1) {
                $backParams['page'] = $page;
                $readParams['page'] = $page;
            }
        @endphp

        <article class="sn-notice-detail-card bento-card">
            <div class="sn-notice-detail-topbar">
                <a class="sn-notice-btn" href="{{ route('notifications.index', $backParams) }}">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                    <span>Kembali ke notifikasi</span>
                </a>

                <div class="sn-notice-badges">
                    <span class="sn-notice-badge sn-notice-badge--{{ $statusKey }}">{{ $statusLabels[$statusKey] }}</span>
                    <span class="sn-notice-read-pill {{ $event['is_read'] ? 'is-read' : 'is-unread' }}">
                        {{ $event['is_read'] ? 'Sudah dibaca' : 'Belum dibaca' }}
                    </span>
                </div>
            </div>

            <header class="sn-notice-detail-head">
                <h1 id="notice-detail-title">{{ $event['title'] }}</h1>
                @if($event['message'])
                <p class="sn-notice-detail-note {{ $event['is_simulation'] ? 'is-simulation' : '' }}" role="note">{{ $event['body'] }}</p>
                @endif

                @unless($event['is_read'])
                    <form method="POST" action="{{ route('notifications.read', $readParams) }}" class="sn-notice-read-form">
                        @csrf
                        <button type="submit" class="sn-notice-btn sn-notice-btn--primary">Tandai sudah dibaca</button>
                    </form>
                @endunless
            </header>

            <section class="sn-notice-meta-section" aria-labelledby="notice-metadata-title">
                <h2 id="notice-metadata-title">Detail kejadian</h2>
                <dl class="sn-notice-meta-grid notice-metadata-grid">
                    <div class="sn-profile-field">
                        <dt class="sn-profile-label">Sumber tercatat</dt>
                        <dd class="sn-profile-value">{{ $event['display_source'] }}</dd>
                    </div>
                    <div class="sn-profile-field">
                        <dt class="sn-profile-label">Waktu pengamatan</dt>
                        <dd class="sn-profile-value">
                            @if($observedAt)
                                <time datetime="{{ $observedAt }}">{{ \Illuminate\Support\Carbon::parse($observedAt)->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</time>
                            @else
                                <span class="sn-muted-value">Waktu tidak tersedia</span>
                            @endif
                        </dd>
                    </div>
                    <div class="sn-profile-field">
                        <dt class="sn-profile-label">Ketinggian air</dt>
                        <dd class="sn-profile-value">
                            @if($waterLevel !== null)
                                {{ $waterLevel }} cm
                            @else
                                <span class="sn-muted-value">Data tidak tersedia</span>
                            @endif
                        </dd>
                    </div>
                    <div class="sn-profile-field">
                        <dt class="sn-profile-label">Nomor referensi</dt>
                        <dd class="sn-profile-value sn-profile-value--mono"><code>{{ $event['id'] }}</code></dd>
                    </div>
                </dl>
            </section>
        </article>
    </main>

    @include('partials.site-footer', ['footerContext' => 'Pusat Notifikasi'])
</body>
</html>
