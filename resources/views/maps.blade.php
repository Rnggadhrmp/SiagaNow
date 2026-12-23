<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.favicons')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peta Zona dan Evakuasi | SiagaNow</title>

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

    <style>
        #siaganow-map {
            width: 100%;
            height: min(62vh, 600px);
            min-height: 400px;
        }
        .leaflet-container {
            font: inherit;
        }
        @media (max-width: 640px) {
            #siaganow-map {
                min-height: 340px;
                height: 50vh;
            }
        }
    </style>
@vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/maps.js'])
<link rel="stylesheet" href="{{ asset('css/siaganow-design.css') }}">
<link rel="stylesheet" href="{{ asset('css/map-previews.css') }}">
</head>

<body data-page="maps" class="min-h-screen">

@include('partials.topo-background')

@include('partials.site-navbar')

<main class="maps-page" aria-label="Peta Zona dan Evakuasi SiagaNow">

    <section class="sn-op-header bento-card" data-reveal data-reveal-delay="0" aria-labelledby="maps-title">
        <div class="sn-op-header-copy">
            <span class="sn-op-eyebrow">
                <span class="sn-sonar-dot sn-sonar-dot--emerald" aria-hidden="true"></span>
                Pemantauan Geospasial · Sumatera Barat
            </span>
            <h1 id="maps-title">Peta Zona dan Evakuasi</h1>
            <p class="sn-op-sub">Jelajahi peta interaktif wilayah Sumatera Barat, cari lokasi shelter, dan pantau ketersediaan lapisan zona bahaya.</p>
        </div>
        <div class="sn-op-actions">
            <span class="sn-op-chip">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19.5 10.25c0 5.25-7.5 11.25-7.5 11.25s-7.5-6-7.5-11.25a7.5 7.5 0 1 1 15 0Z"/><circle cx="12" cy="10.25" r="2.5"/></svg>
                Sumatera Barat
            </span>
            <a class="sn-op-btn" href="{{ route('risk-check') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4.5 6.25v5.25c0 4.85 3.2 8.95 7.5 10.5 4.3-1.55 7.5-5.65 7.5-10.5V6.25L12 3Z"/><path d="M12 8.5v4"/><path d="M12 15.75h.01"/></svg>
                Cek Risiko Rumah
            </a>
        </div>
    </section>

    <section class="maps-workspace" aria-label="Area peta interaktif dan panel pencarian">

        <!-- Left Column: Interactive Map Card -->
        <div class="maps-stage-card sn-card bento-card" data-reveal data-reveal-delay="50">
            <div class="maps-stage-header">
                <div class="maps-stage-title-group">
                    <span class="maps-icon-well maps-icon-well--teal" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                            <path d="M3 6.5 9 3.5l6 3 6-3v14l-6 3-6-3-6 3v-14Z" fill="currentColor" fill-opacity="0.14"/>
                            <path d="M9 3.5v14"/>
                            <path d="M15 6.5v14"/>
                        </svg>
                    </span>
                    <div>
                        <h2>Peta Sumatera Barat &amp; Lokasi</h2>
                        <p>Peta dasar interaktif OpenStreetMap dengan dukungan pencarian shelter &amp; lapisan zona</p>
                    </div>
                </div>

                <span class="maps-live-badge">
                    <span class="sn-sonar-dot sn-sonar-dot--emerald" aria-hidden="true"></span>
                    Peta Interaktif
                </span>
            </div>

            <div class="maps-toolbar-row">
                <div class="map-toolbar">
                    <button type="button" id="reset-map" class="maps-tool-btn">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="7.5"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3"/><circle cx="12" cy="12" r="1.5"/></svg>
                        Fokus Sumbar
                    </button>

                    <button type="button" id="locate-me" class="maps-tool-btn">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>
                        Lokasi Saya
                    </button>
                </div>
            </div>

            <div class="maps-canvas-wrap">
                <div class="maps-canvas-frame">
                    <div id="siaganow-map"
                         role="application"
                         aria-label="Peta interaktif Sumatera Barat">
                    </div>
                </div>

                <div id="map-tile-fallback"
                     class="maps-alert-strip maps-alert-strip--warning hidden"
                     role="status" aria-live="polite">
                    Peta dasar belum berhasil dimuat. Periksa koneksi internet; lokasi pada peta tidak dapat dipakai untuk navigasi sampai peta tersedia.
                </div>
            </div>

            <div id="map-status"
                 class="maps-status-bar"
                 role="status"
                 aria-live="polite">
                @if ($usingDemoShelters)
                    Memuat penanda shelter…
                @elseif (!$databaseAvailable)
                    Lokasi shelter belum dapat dimuat.
                @else
                    Memuat lokasi shelter yang tersedia…
                @endif
            </div>

            @if (!empty($training['shelters']) || $usingDemoShelters)
                <div class="maps-notice-strip">Titik ilustrasi · Bukan lokasi evakuasi resmi</div>
            @elseif (!$databaseAvailable)
                <div class="maps-notice-strip">
                    <span class="maps-notice-tag">Lokasi belum tersedia</span>
                    <span>Periksa koneksi Anda dan coba lagi.</span>
                </div>
            @endif

            <div class="maps-overlay-footer">
                <div class="maps-overlay-control">
                    <label class="maps-overlay-toggle" for="hazard-overlay-toggle">
                        <input id="hazard-overlay-toggle" type="checkbox" checked disabled
                               aria-controls="siaganow-map" aria-describedby="hazard-overlay-status">
                        <span>Tampilkan zona bahaya</span>
                    </label>
                    <p id="hazard-overlay-status" class="maps-overlay-status" role="status">
                        @switch($hazardOverlay['state'])
                            @case('available')
                                {{ count($hazardOverlay['features']) }} zona bahaya ditampilkan.
                                @break
                            @case('partial')
                                Cakupan zona tidak lengkap.
                                @if ($hazardOverlay['invalidGeometry']) Beberapa batas zona tidak dapat ditampilkan. @endif
                                @if ($hazardOverlay['truncated']) Hanya sebagian zona yang dapat ditampilkan. @endif
                                @break
                            @case('empty')
                                Belum ada zona bahaya terverifikasi yang memenuhi syarat.
                                @break
                            @default
                                Data zona bahaya sementara tidak tersedia.
                        @endswitch
                    </p>
                </div>
                <p id="hazard-overlay-render-status" class="maps-overlay-render" role="status"></p>
                <ul id="hazard-overlay-legend" aria-label="Legenda tingkat bahaya" class="maps-overlay-legend" hidden></ul>
                <p class="maps-overlay-disclaimer">Periksa sumber pada tiap zona. Status verifikasi merujuk pada catatan SiagaNow. Cakupan peta tidak menetapkan kondisi aman atau akses evakuasi.</p>
                <div class="maps-official-links">
                    <a href="https://inarisk.bnpb.go.id" target="_blank" rel="noopener noreferrer">Buka InaRISK BNPB <span aria-hidden="true">↗</span></a>
                    <a href="https://data.bnpb.go.id/dataset/data-bencana-indonesia" target="_blank" rel="noopener noreferrer">Buka dataset kejadian BNPB <span aria-hidden="true">↗</span></a>
                </div>
            </div>
        </div>

        <!-- Right Column: Control & Info Stack -->
        <aside class="maps-sidebar" aria-label="Pencarian shelter dan sumber risiko">

            <!-- Cari Lokasi Shelter -->
            <section class="maps-panel-card sn-card bento-card" data-reveal data-reveal-delay="90" aria-labelledby="shelter-search-title">
                <div class="maps-panel-head">
                    <span class="maps-icon-well maps-icon-well--emerald" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                            <circle cx="11" cy="11" r="6.75" fill="currentColor" fill-opacity="0.14"/>
                            <path d="m20 20-4.25-4.25"/>
                        </svg>
                    </span>
                    <div>
                        <h2 id="shelter-search-title">Cari Lokasi Shelter</h2>
                        <p>Cari berdasarkan nama shelter atau wilayah di Sumatera Barat.</p>
                    </div>
                </div>

                <form id="shelter-search" class="maps-search-form">
                    <label for="shelter" class="maps-field-label">
                        Nama shelter atau wilayah
                    </label>

                    <input id="shelter"
                           name="shelter"
                           type="search"
                           class="sn-input maps-input"
                       placeholder="Nama shelter atau kecamatan"
                           autocomplete="off">

                    <button class="sn-btn maps-submit-btn" type="submit">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="6.75"/><path d="m20 20-4.25-4.25"/></svg>
                        Cari Shelter
                    </button>
                </form>

                <div id="shelter-status" class="maps-shelter-status" role="status" aria-live="polite">
                    Cari berdasarkan nama shelter atau kecamatan.
                </div>
            </section>

            <!-- Zona Aman dan Evakuasi -->
            <section class="maps-panel-card sn-card bento-card" data-reveal data-reveal-delay="140" aria-labelledby="safe-zone-title">
                <div class="maps-panel-head">
                    <span class="maps-icon-well maps-icon-well--teal" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                            <path d="M12 3 4.5 6.25v5.25c0 4.85 3.2 8.95 7.5 10.5 4.3-1.55 7.5-5.65 7.5-10.5V6.25L12 3Z" fill="currentColor" fill-opacity="0.14"/>
                            <path d="m9 12 2 2 4-4"/>
                        </svg>
                    </span>
                    <div>
                        <h2 id="safe-zone-title">Zona Aman dan Evakuasi</h2>
                        <span class="maps-status-tag">Panduan evakuasi</span>
                    </div>
                </div>
                <p class="maps-panel-body">Zona aman belum ditetapkan pada peta ini. Ikuti arahan BPBD setempat untuk memilih jalur dan tempat evakuasi.</p>
                <div class="maps-panel-links">
                    <a class="maps-hairline-link" href="https://inarisk.bnpb.go.id" target="_blank" rel="noopener noreferrer">Periksa informasi risiko InaRISK <span aria-hidden="true">↗</span></a>
                </div>
            </section>

            <!-- Data Bahaya InaRISK -->
            <section class="maps-panel-card sn-card bento-card" data-reveal data-reveal-delay="190" aria-labelledby="inarisk-title">
                <div class="maps-panel-head">
                    <span class="maps-icon-well maps-icon-well--warning" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                            <path d="m3 19 6.5-11 4.5 7 2.5-3.5L21 19H3Z" fill="currentColor" fill-opacity="0.16"/>
                            <path d="M15.5 5.5h5v5"/>
                        </svg>
                    </span>
                    <div>
                        <h2 id="inarisk-title">Data Bahaya InaRISK</h2>
                        <span class="maps-status-tag maps-status-tag--muted">Sumber resmi BNPB</span>
                    </div>
                </div>
                <p class="maps-panel-body">Lihat peta bahaya di InaRISK untuk mengenali potensi banjir dan tanah longsor di wilayah Anda.</p>
                <div class="maps-panel-links">
                    <a class="maps-hairline-link" href="https://inarisk.bnpb.go.id" target="_blank" rel="noopener noreferrer">Buka InaRISK <span aria-hidden="true">↗</span></a>
                </div>
            </section>

            <!-- Cek Risiko Rumah Anda CTA (Relocated to Right Sidebar for Balanced Column Height) -->
            <section class="maps-panel-card maps-cta-card sn-card bento-card" data-reveal data-reveal-delay="230" aria-labelledby="maps-risk-cta-title">
                <div class="maps-panel-head">
                    <span class="maps-icon-well maps-icon-well--emerald maps-cta-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                            <path d="M12 3 4.5 6.25v5.25c0 4.85 3.2 8.95 7.5 10.5 4.3-1.55 7.5-5.65 7.5-10.5V6.25L12 3Z" fill="currentColor" fill-opacity="0.16"/>
                            <path d="M12 8.5v4"/>
                            <path d="M12 15.75h.01"/>
                        </svg>
                    </span>
                    <div>
                        <p class="maps-cta-eyebrow">Kenali risiko sejak dini</p>
                        <h2 id="maps-risk-cta-title">Cek Risiko Rumah Anda</h2>
                    </div>
                </div>
                <p class="maps-panel-body">Tandai lokasi rumah Anda untuk memeriksa peringatan cuaca BMKG di sekitar lokasi tersebut.</p>
                <a href="{{ url('/risk-check') }}" class="maps-cta-btn">
                    Buka Cek Risiko Rumah <span aria-hidden="true">→</span>
                </a>
            </section>

        </aside>
    </section>

</main>

@include('partials.site-footer', ['footerContext' => 'Kesiapsiagaan Bencana Banjir dan Tanah Longsor'])

<script src="{{ asset('js/hazard-overlay.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const mapEl = document.getElementById('siaganow-map');
    const statusEl = document.getElementById('map-status');
    const tileFallback = document.getElementById('map-tile-fallback');

    if (!mapEl || !statusEl) return;

    const localPlaces = @js($training['shelters'] ?? []);
    const shelterStatus = document.getElementById('shelter-status');
    const previewMarkers = new Map();
    const reduced = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
    let focusPlace = null;
    let searchVersion = 0;
    let selected = null;
    let cameraVersion = 0;
    let camera;
    let pendingSearch;
    const markers = new Map();
    const resultId = place => place.id == null ? null : String(place.id);
    const isSimulation = (place, simulated) => simulated || place.is_simulation || place.simulation || place.preview?.kind === 'illustration';

    function shelterStatusText(place) {
        if (place.status === 'closed') return 'Tutup';
        if (place.status !== 'open') return 'Status belum diketahui';
        if (place.capacity === 0 || place.remaining === 0) return 'Penuh';
        return 'Buka';
    }

    function add(parent, tag, text, className) {
        const el = document.createElement(tag);
        el.textContent = text;
        if (className) el.className = className;
        parent.append(el);
        return el;
    }

    function capacity(place) {
        if (place.available === 0) return {tone:'full', text:'Penuh · 0 tempat tersedia'};
        const limited = place.available * 5 <= place.capacity;
        return {tone:limited ? 'limited' : 'open',
            text:place.available + ' tempat tersedia' + (limited ? ' · Terbatas' : '')};
    }

    function placeDetails(place, simulated) {
        const popup = document.createElement('div');
        if (place.preview?.kind === 'illustration') {
            popup.className = 'sn-preview-details';
            const header = add(popup, 'div', '', 'sn-preview-heading');
            const thumb = add(header, 'span', '⌂', 'sn-preview-thumb');
            if (place.image_url) {
                const photo = new Image();
                photo.alt = '';
                photo.onerror = () => thumb.textContent = '⌂';
                photo.src = place.image_url;
                thumb.replaceChildren(photo);
            }
            const title = add(header, 'div', '');
            add(title, 'strong', place.name);
            add(title, 'small', 'Simulasi · Bukan tujuan evakuasi');
            add(title, 'small', place.address);
            const state = capacity(place);
            popup.dataset.tone = state.tone;
            add(popup, 'strong', state.text, 'sn-preview-stock');
            const bar = add(popup, 'progress', '');
            bar.max = place.capacity;
            bar.value = place.occupied;
            bar.setAttribute('aria-label', 'Kapasitas terisi');
            add(popup, 'small', place.occupied + ' / ' + place.capacity + ' terisi');
            const icons = {'Air bersih':'💧', 'Toilet':'🚻', 'Ruang keluarga':'👪',
                'Dapur umum':'🍲', 'Pos kesehatan':'✚', 'Akses kursi roda':'♿'};
            if (place.facilities.length) {
                const group = add(popup, 'div', '', 'sn-preview-facilities');
                for (const label of place.facilities) {
                    const facility = add(group, 'span', '');
                    add(facility, 'span', icons[label] || '✓').setAttribute('aria-hidden', 'true');
                    facility.append(' ' + label);
                }
            }
            const stamp = new Date(place.updated_at).toLocaleString('id-ID', {
                day:'numeric', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit', timeZone:'Asia/Jakarta'
            });
            add(popup, 'small', 'Diperbarui ' + stamp + ' WIB');
            return popup;
        }
        const simulation = isSimulation(place, simulated);
        const amount = value => value == null ? 'belum diketahui' : value + ' orang';
        add(popup, 'strong', place.name);
        add(popup, 'small', simulation ? 'Simulasi · Bukan tujuan evakuasi'
            : (place.verified_at ? 'Terverifikasi' : 'Belum diverifikasi'));
        add(popup, 'small', place.address);
        const point = coordinates(place);
        if (point) add(popup, 'small', point.join(', '));
        add(popup, 'strong', shelterStatusText(place), 'sn-preview-stock');
        add(popup, 'div', 'Kapasitas ' + amount(place.capacity));
        add(popup, 'div', 'Penghuni ' + amount(place.occupied));
        add(popup, 'div', 'Sisa kapasitas ' + amount(place.remaining));
        const facilities = Array.isArray(place.facilities)
            ? place.facilities.join(', ') || 'tidak ada yang tercatat' : 'belum diketahui';
        add(popup, 'div', 'Fasilitas: ' + facilities, 'sn-preview-facilities');
        add(popup, 'small', 'Sumber: ' + (place.source || 'belum dicatat'));
        if (place.source_url) add(popup, 'small', place.source_url);
        const stamp = Date.parse(place.updated_at);
        add(popup, 'small', Number.isFinite(stamp) ? 'Diperbarui ' + new Date(stamp).toLocaleString('id-ID', {
            day:'numeric', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit', timeZone:'Asia/Jakarta'
        }) + ' WIB' : 'Waktu pembaruan belum tersedia');
        return popup;
    }

    function showResults(places, message, simulated = false) {
        shelterStatus.replaceChildren();
        if (message) add(shelterStatus, 'p', message);
        for (const place of places) {
            const button = add(shelterStatus, 'button', '');
            button.type = 'button';
            add(button, 'strong', place.name);
            const preview = place.preview?.kind === 'illustration';
            const simulation = isSimulation(place, simulated);
            add(button, 'small', (simulation ? 'Simulasi · ' : '') + (preview ? capacity(place).text : shelterStatusText(place)));
            if (!preview) add(button, 'small', place.address);
            if (preview) {
                button.dataset.preview = place.id;
                button.setAttribute('aria-pressed', String(selected === place.id));
            }
            if (!preview && resultId(place) !== null) {
                button.dataset.shelter = resultId(place);
                button.setAttribute('aria-pressed', 'false');
            }
            button.addEventListener('click', () => {
                if (focusPlace) focusPlace(place, simulated);
                else button.replaceChildren(placeDetails(place, simulation));
            });
        }
    }

    if (localPlaces.length) showResults(localPlaces, '', true);
    document.getElementById('shelter-search')?.addEventListener('submit', async event => {
        event.preventDefault();
        camera?.cancel();
        pendingSearch?.abort();
        shelterStatus.removeAttribute('aria-busy');
        ++cameraVersion;
        const version = ++searchVersion;
        const query = document.getElementById('shelter').value.trim();
        const matches = localPlaces.filter(place => [place.name, place.district, place.address]
            .join(' ').toLowerCase().includes(query.toLowerCase()));
        if (!query) {
            showResults(matches, matches.length ? '' : 'Masukkan nama shelter atau wilayah.', true);
            return;
        }
        if (matches.length || !shelterStatus.querySelector('button')) {
            showResults(matches, matches.length ? '' : 'Mencari shelter…', true);
        }
        shelterStatus.setAttribute('aria-busy', 'true');
        pendingSearch = new AbortController();
        try {
            const response = await fetch('/api/shelters?' + new URLSearchParams({q: query}), {headers: {Accept: 'application/json'}, signal: pendingSearch.signal});
            if (!response.ok) throw new Error();
            const result = await response.json();
            if (version !== searchVersion) return;
            const rows = [...matches, ...result.data];
            if (result.data.length || !matches.length) {
                showResults(rows, rows.length ? '' : result.message, result.data_type === 'simulation');
                window.snMotion?.play(shelterStatus, [{opacity: .78}, {opacity: 1}]);
            }
        } catch {
            if (version === searchVersion && !matches.length) showResults([], 'Pencarian belum berhasil. Coba lagi.');
        } finally {
            if (version === searchVersion) shelterStatus.removeAttribute('aria-busy');
        }
    });

    if (typeof L === 'undefined') {
        statusEl.textContent =
            'Peta belum dapat dimuat. Periksa koneksi internet Anda.';
        if (tileFallback) {
            tileFallback.textContent =
                'Peta dan lokasi belum tersedia.';
            tileFallback.classList.remove('hidden');
        }
        return;
    }

    const sumbarCenter = [-0.9471, 100.4172];

    const map = L.map(mapEl, {
        scrollWheelZoom: true
    }).setView(sumbarCenter, 8);
    camera = window.snMotion?.camera(map, () => { ++cameraVersion; });
    function moveTo(point, zoom, ready) {
        if (camera) camera.focus(point, zoom, ready);
        else {
            map.stop().closePopup().setView(point, zoom, {animate: false});
            ready?.();
        }
    }

    window.SiagaNowHazardOverlay?.mount(L, map, @js($hazardOverlay['features']), {
        toggle: document.getElementById('hazard-overlay-toggle'),
        legend: document.getElementById('hazard-overlay-legend'),
        status: document.getElementById('hazard-overlay-render-status'),
    });

    let loadedTiles = 0;
    let tileErrors = 0;
    let tileFailureTimer = null;
    let mapDataStatusMessage = '';
    const tileLayer = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        minZoom: 5,
        maxZoom: 19,
        attribution:
            '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
    }).addTo(map);

    tileLayer.on('tileload', function () {
        loadedTiles++;
        if (tileFallback) tileFallback.classList.add('hidden');
        if (tileFailureTimer) window.clearTimeout(tileFailureTimer);
        if (statusEl.dataset.basemapError === 'true' && mapDataStatusMessage) {
            statusEl.textContent = mapDataStatusMessage;
            delete statusEl.dataset.basemapError;
        }
    });

    tileLayer.on('tileerror', function () {
        tileErrors++;
        if (loadedTiles === 0 && tileFallback) tileFallback.classList.remove('hidden');
        if (loadedTiles === 0) {
            statusEl.dataset.basemapError = 'true';
            statusEl.textContent =
                'Peta dasar OpenStreetMap gagal dimuat. Lokasi dan penanda tidak dapat dipakai untuk menentukan rute evakuasi.';
        }
    });

    tileFailureTimer = window.setTimeout(function () {
        if (loadedTiles === 0 && tileFallback) tileFallback.classList.remove('hidden');
        if (loadedTiles === 0 && tileErrors === 0) {
            statusEl.dataset.basemapError = 'true';
            statusEl.textContent =
                'Peta dasar OpenStreetMap belum merespons. Periksa koneksi internet; peta belum siap digunakan.';
        }
    }, 6000);

    let userMarker = null;
    let accuracyCircle = null;
    const shelters = @js($shelters);
    const simulatedShelters = {{ $usingDemoShelters ? 'true' : 'false' }};

    function coordinates(place) {
        if (place.latitude == null || place.longitude == null) return null;
        const lat = Number(place.latitude), lng = Number(place.longitude);
        return Math.abs(lat) <= 90 && Math.abs(lng) <= 180 ? [lat, lng] : null;
    }
    function shelterMarker(place, simulated) {
        const point = coordinates(place);
        if (!point) return null;
        const id = resultId(place);
        const content = placeDetails(place, simulated);
        if (markers.has(id)) {
            return markers.get(id).setLatLng(point).setPopupContent(content);
        }
        const marker = L.marker(point).addTo(map).bindPopup(content, {
            className: 'sn-map-popup',
            minWidth: Math.min(224, mapEl.clientWidth - 68),
            maxWidth: Math.min(268, mapEl.clientWidth - 60),
            maxHeight: Math.max(120, mapEl.clientHeight - 112),
            autoPanPadding: [12, 18],
        });
        if (id !== null) markers.set(id, marker);
        marker.on('click', () => {
            ++cameraVersion;
            camera?.cancel();
            markSelected(null, id);
        });
        return marker;
    }
    shelters.forEach(place => shelterMarker(place, simulatedShelters));
    function markSelected(id, realId = null) {
        selected = id;
        markers.forEach((marker, key) => marker.getElement()?.classList.toggle('sn-selected', key === realId));
        for (const button of shelterStatus.querySelectorAll('[data-shelter]')) {
            button.setAttribute('aria-pressed', String(button.dataset.shelter === realId));
        }
        previewMarkers.forEach((marker, key) => {
            marker.getElement()?.classList.toggle('is-selected', key === id);
            marker.setZIndexOffset(key === id ? 500 : 0);
        });
        for (const button of shelterStatus.querySelectorAll('[data-preview]')) {
            button.setAttribute('aria-pressed', String(button.dataset.preview === id));
        }
    }
    function selectPreview(place, fromMarker) {
        const marker = previewMarkers.get(place.id);
        if (!marker) return;
        ++searchVersion;
        pendingSearch?.abort();
        shelterStatus.removeAttribute('aria-busy');
        const version = ++cameraVersion;
        if (fromMarker) {
            if (!Array.from(shelterStatus.querySelectorAll('[data-preview]')).some(el => el.dataset.preview === place.id)) {
                document.getElementById('shelter').value = '';
                showResults(localPlaces, '', true);
            }
        }
        markSelected(place.id);
        const card = shelterStatus.querySelector('[aria-pressed="true"]');
        const target = fromMarker ? card : mapEl;
        const rect = target?.getBoundingClientRect();
        if (rect && (rect.top < 86 || rect.bottom > innerHeight)) {
            target.scrollIntoView({block: fromMarker ? 'nearest' : 'center', behavior: reduced() ? 'instant' : 'smooth'});
        }
        moveTo(marker.getLatLng(), 13, () => {
            if (version !== cameraVersion) return;
            L.popup({
                className: 'sn-map-popup', offset: [0, -14],
                minWidth: Math.min(224, mapEl.clientWidth - 68),
                maxWidth: Math.min(268, mapEl.clientWidth - 60),
                autoPanPadding: [12, 18],
            }).setLatLng(marker.getLatLng()).setContent(placeDetails(place, true)).openOn(map);
        });

    }

    for (const place of localPlaces) {
        const point = place.preview;
        if (point?.kind !== 'illustration' || !Number.isFinite(point.lat) || !Number.isFinite(point.lng)) continue;
        const state = capacity(place);
        const icon = L.divIcon({
            className: 'sn-preview-pin sn-preview-pin--' + state.tone,
            html: '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"><path d="m3 11 9-8 9 8M5 10v11h14V10M10 21v-7h4v7"/></svg>',
            iconSize: [30,30]
        });
        const marker = L.marker([point.lat,point.lng], {icon, title:place.name + ' · ' + state.text})
            .addTo(map);
        marker.getElement().addEventListener('keydown', event => {
            if (event.key !== 'Enter' && event.key !== ' ') return;
            event.preventDefault();
            selectPreview(place, true);
        });
        marker.on('click', () => selectPreview(place, true));
        marker.getElement().setAttribute('aria-label', place.name + ' · ' + state.text);
        previewMarkers.set(place.id, marker);
    }
    if (previewMarkers.size) {
        map.fitBounds([...previewMarkers.values()].map(m => m.getLatLng()), {padding:[36,36],maxZoom:12, animate:false});
    }
    focusPlace = (place, simulated) => {
        if (place.preview?.kind === 'illustration') return selectPreview(place, false);
        const marker = shelterMarker(place, simulated);
        if (!marker) return;
        const version = ++cameraVersion;
        ++searchVersion;
        pendingSearch?.abort();
        shelterStatus.removeAttribute('aria-busy');
        markSelected(null, resultId(place));
        const bounds = mapEl.getBoundingClientRect();
        if (bounds.top < 86 || bounds.bottom > innerHeight) {
            mapEl.scrollIntoView({block: 'center', behavior: reduced() ? 'instant' : 'smooth'});
        }
        moveTo(marker.getLatLng(), 15, () => {
            if (version === cameraVersion) marker.openPopup();
        });
    };

    if (previewMarkers.size && !shelters.length) {
        statusEl.textContent = previewMarkers.size + ' titik simulasi di Kota Padang';
    } else if (!simulatedShelters && shelters.length === 0) {
        statusEl.textContent = @js($databaseAvailable ? 'Belum ada lokasi shelter terverifikasi.' : 'Data shelter sementara tidak tersedia.');
    } else if (!simulatedShelters && !shelters.some(place => isSimulation(place, false))) {
        statusEl.textContent = 'Menampilkan ' + shelters.length +
            ' lokasi. Periksa sumber dan status verifikasi pada tiap penanda.';
    } else {
        statusEl.textContent = 'Peta memuat lokasi simulasi. Jangan gunakan titik simulasi sebagai tujuan evakuasi.';
    }
    mapDataStatusMessage = statusEl.textContent;

    document.getElementById('reset-map')?.addEventListener('click', function () {
        ++cameraVersion;
        markSelected(null);
        moveTo(sumbarCenter, 8);

        statusEl.textContent = 'Peta difokuskan ke Sumatera Barat.';
    });

    document.getElementById('locate-me')?.addEventListener('click', function () {
        if (!navigator.geolocation) {
            statusEl.textContent =
                'Browser ini tidak mendukung fitur lokasi perangkat.';
            return;
        }

        statusEl.textContent =
            'Meminta izin lokasi perangkat. Pilih Izinkan pada browser untuk melanjutkan.';

        const version = ++cameraVersion;
        navigator.geolocation.getCurrentPosition(
            function (position) {
                if (version !== cameraVersion) return;
                markSelected(null);
                const latlng = [
                    position.coords.latitude,
                    position.coords.longitude
                ];

                if (userMarker) map.removeLayer(userMarker);
                if (accuracyCircle) map.removeLayer(accuracyCircle);

                userMarker = L.marker(latlng)
                    .addTo(map)
                    .bindPopup('Perkiraan lokasi perangkat Anda');

                accuracyCircle = L.circle(latlng, {
                    radius: position.coords.accuracy,
                    color: '#2563eb',
                    fillColor: '#60a5fa',
                    fillOpacity: .12,
                    weight: 1
                }).addTo(map);

                moveTo(latlng, 14, () => userMarker.openPopup());

                statusEl.textContent =
                    'Lokasi perangkat ditampilkan. Lingkaran menunjukkan perkiraan akurasi, bukan batas zona risiko.';
            },
            function (error) {
                if (version !== cameraVersion) return;
                const messages = {
                    1: 'Izin lokasi ditolak. Anda tetap dapat menjelajahi peta secara manual.',
                    2: 'Lokasi perangkat tidak berhasil ditentukan.',
                    3: 'Permintaan lokasi melewati batas waktu. Coba lagi.'
                };

                statusEl.textContent =
                    messages[error.code] || 'Lokasi tidak tersedia.';
            },
            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 60000
            }
        );
    });


    requestAnimationFrame(function () {
        map.invalidateSize();
    });
}, { once: true });
</script>

</body>
</html>
