<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.favicons')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Cek Risiko Rumah | SiagaNow</title>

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
        #risk-map {
            width: 100%;
            min-height: 410px;
            height: min(60vh, 580px);
        }
        .leaflet-container {
            font: inherit;
        }
        @media (max-width: 640px) {
            #risk-map {
                height: 50vh;
                min-height: 340px;
            }
        }
    </style>

@vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/maps.js'])
<link rel="stylesheet" href="{{ asset('css/siaganow-design.css') }}">
<link rel="stylesheet" href="{{ asset('css/map-previews.css') }}">
</head>

<body data-page="risk-check" class="min-h-screen">

@include('partials.topo-background')

@include('partials.site-navbar')

@php($training = app(\App\Services\ResidentTraining::class)->read())
<main class="risk-page" aria-label="Cek Risiko Rumah Anda">

    <!-- Compact Operational Header Bar -->
    <section class="risk-overview bento-card" data-reveal data-reveal-delay="0" aria-labelledby="risk-page-title">
        <div class="risk-overview-copy">
            <span class="risk-overview-eyebrow">
                <span class="sn-sonar-dot sn-sonar-dot--emerald" aria-hidden="true"></span>
                Pemeriksaan Lokasi · Sumatera Barat
            </span>
            <h1 id="risk-page-title">Cek Risiko Rumah Anda</h1>
            <p class="risk-overview-sub">Cari alamat rumah atau tandai titik pada peta untuk memeriksa peringatan cuaca BMKG dan menyimpan lokasi pemeriksaan.</p>
        </div>
        <div class="risk-overview-actions">
            <a class="risk-back-btn" href="{{ route('maps') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                Kembali ke Peta
            </a>
        </div>
    </section>

    <section class="risk-workspace" aria-label="Peta lokasi rumah dan panel hasil pemeriksaan risiko">

        <!-- Left Column: Interactive House Location Map + 3-Metric Telemetry Summary -->
        <div class="risk-left-column">
            <div class="risk-stage-card shell bento-card" data-reveal data-reveal-delay="50">
                <div class="risk-stage-header">
                    <div class="risk-stage-title-group">
                        <span class="risk-icon-well risk-icon-well--teal" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                                <path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-9.5Z" fill="currentColor" fill-opacity="0.14"/>
                                <path d="M9.5 21v-6.5h5V21"/>
                            </svg>
                        </span>
                        <div>
                            <h2>Lokasi Rumah Anda</h2>
                            <p>Fokus awal peta: Sumatera Barat · Klik titik pada peta untuk menandai rumah</p>
                        </div>
                    </div>
                    <span class="risk-live-badge">
                        <span class="sn-sonar-dot sn-sonar-dot--emerald" aria-hidden="true"></span>
                        Peta Interaktif
                    </span>
                </div>

                <div class="risk-canvas-frame">
                    <div id="risk-map"
                         role="application"
                         aria-label="Peta untuk memilih lokasi rumah">
                    </div>
                </div>

                <div class="risk-coords-bar">
                    <div class="risk-coords-readout">
                        <span class="risk-coords-label">Koordinat terpilih</span>
                        <span id="selected-coordinates" class="risk-coords-value">Belum dipilih</span>
                    </div>

                    <button id="locate-home" class="btn risk-locate-btn" type="button">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="7.5"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3"/><circle cx="12" cy="12" r="1.5"/></svg>
                        Gunakan Lokasi Saya
                    </button>
                </div>

                <p id="map-message"
                   class="risk-map-status"
                   role="status"
                   aria-live="polite">
                    Klik pada peta untuk menandai lokasi rumah.
                </p>
            </div>

            <!-- 3-Metric Summary Strip (Figma-Inspired Deep Forest Telemetry Bar) -->
            <section class="risk-telemetry-bar bento-card" data-reveal data-reveal-delay="110" aria-label="Ringkasan parameter lingkungan lokasi">
                <div class="risk-telemetry-head">
                    <span class="risk-telemetry-eyebrow">Kondisi lingkungan</span>
                    <span class="risk-telemetry-pill">Belum ada pengukuran</span>
                </div>
                <div class="risk-telemetry-grid">
                    <div class="risk-telemetry-item">
                        <span class="risk-telemetry-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12c2-2 4-2 6 0s4 2 6 0 4-2 6 0"/><path d="M2 17c2-2 4-2 6 0s4 2 6 0 4-2 6 0"/><path d="M12 3v5"/></svg>
                        </span>
                        <div class="risk-telemetry-copy">
                            <span class="risk-telemetry-label">Jarak ke Sungai</span>
                            <strong class="risk-telemetry-value">Belum tersedia</strong>
                            <small>Jarak belum diketahui</small>
                        </div>
                    </div>
                    <div class="risk-telemetry-item">
                        <span class="risk-telemetry-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m3 19 6.5-11 4.5 7 2.5-3.5L21 19H3Z"/></svg>
                        </span>
                        <div class="risk-telemetry-copy">
                            <span class="risk-telemetry-label">Elevasi &amp; Lereng</span>
                            <strong class="risk-telemetry-value">Belum tersedia</strong>
                            <small>Ketinggian belum diketahui</small>
                        </div>
                    </div>
                    <div class="risk-telemetry-item">
                        <span class="risk-telemetry-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        </span>
                        <div class="risk-telemetry-copy">
                            <span class="risk-telemetry-label">Riwayat Kejadian</span>
                            <strong class="risk-telemetry-value">Belum tersedia</strong>
                            <small>Rujuk portal InaRISK BNPB</small>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Right Column: Search & Risk Breakdown Stack -->
        <aside class="risk-sidebar" aria-label="Pencarian alamat dan hasil pemeriksaan risiko">

            <!-- Cari Alamat Rumah -->
            <section class="risk-panel-card shell bento-card" data-reveal data-reveal-delay="80" aria-labelledby="address-search-title">
                <div class="risk-panel-head">
                    <span class="risk-icon-well risk-icon-well--emerald" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                            <circle cx="11" cy="11" r="6.75" fill="currentColor" fill-opacity="0.14"/>
                            <path d="m20 20-4.25-4.25"/>
                        </svg>
                    </span>
                    <div>
                        <h2 id="address-search-title">Cari Alamat Rumah</h2>
                        <p>Masukkan alamat, kelurahan, atau kota untuk mencari titik pada peta.</p>
                    </div>
                </div>

                <form id="address-form" class="risk-search-form">
                    <label for="address" class="risk-field-label">Alamat atau wilayah</label>
                    <input id="address"
                           name="address"
                           class="field risk-input"
                           type="search"
                           list="district-options" placeholder="Cari alamat atau pilih kecamatan"
                           autocomplete="street-address"
                           required>
                    <datalist id="district-options">
                        @foreach ($training['regions'] ?? [] as $district => $region)
                            <option value="{{ $district }}"></option>
                        @endforeach
                        @foreach ($training['locations'] ?? [] as $location)
                            <option value="{{ $location }}"></option>
                        @endforeach
                    </datalist>

                    <button id="address-submit" class="btn risk-submit-btn" type="submit">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="6.75"/><path d="m20 20-4.25-4.25"/></svg>
                        Cari Lokasi
                    </button>
                </form>

                <p id="address-status"
                   class="risk-inset-note"
                   role="status"
                   aria-live="polite">
                    Pilih kecamatan atau cari alamat di Sumatera Barat.
                </p>
            </section>

            <!-- Peringatan Cuaca BMKG -->
            <section id="weather-warning-panel" data-warning-state="unknown" class="risk-warning-panel bento-card" data-reveal data-reveal-delay="120" aria-labelledby="bmkg-warning-title">
                <div class="risk-panel-head">
                    <span class="risk-icon-well risk-icon-well--warning" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" fill="currentColor" fill-opacity="0.16"/>
                            <path d="M12 9v4"/>
                            <path d="M12 17h.01"/>
                        </svg>
                    </span>
                    <div>
                        <h2 id="bmkg-warning-title">Peringatan Cuaca BMKG</h2>
                        <p id="warning-heading-status" class="risk-warning-lead">
                            Pilih lokasi untuk memeriksa peringatan BMKG.
                        </p>
                    </div>
                </div>

                <div id="weather-warning-results" class="risk-warning-results" aria-live="polite">
                    <p>Peringatan BMKG akan diperiksa setelah lokasi dipilih. Hasil kosong bukan jaminan lokasi aman.</p>
                </div>

                <p class="risk-warning-meta">
                    Sumber: <a href="https://www.bmkg.go.id/alerts/nowcast/id" target="_blank" rel="noopener noreferrer">BMKG ↗</a>.
                    Peringatan cuaca bukan pengganti informasi resmi darurat. Risiko banjir dan longsor belum dinilai oleh panel ini.
                </p>

                <p class="risk-warning-disclosure">
                    Pilih titik di peta untuk memeriksa peringatan cuaca. Tidak adanya peringatan bukan jaminan lokasi aman.
                </p>
            </section>

            <!-- Hasil Pemeriksaan Risiko & Simpan -->
            <section class="risk-panel-card shell bento-card" data-reveal data-reveal-delay="160" aria-labelledby="assessment-result-title">
                <div class="risk-panel-head">
                    <span class="risk-icon-well risk-icon-well--teal" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                            <path d="M12 3 4.5 6.25v5.25c0 4.85 3.2 8.95 7.5 10.5 4.3-1.55 7.5-5.65 7.5-10.5V6.25L12 3Z" fill="currentColor" fill-opacity="0.14"/>
                            <path d="M12 8.5v4"/>
                            <path d="M12 15.75h.01"/>
                        </svg>
                    </span>
                    <div>
                        <h2 id="assessment-result-title">Hasil Pemeriksaan</h2>
                        <p>Indikator risiko berdasarkan lokasi terpilih</p>
                    </div>
                </div>

                <div class="risk-indicator-list">
                    <div class="risk-item">
                        <span class="risk-indicator-well risk-indicator-well--teal" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.5C9 7.8 6.5 10.8 6.5 14a5.5 5.5 0 0 0 11 0c0-3.2-2.5-6.2-5.5-10.5Z" fill="currentColor" fill-opacity="0.16"/><path d="M9.5 14.5a2.5 2.5 0 0 0 2.5 2.5"/></svg>
                        </span>
                        <div class="risk-indicator-copy">
                            <h3>Risiko Banjir</h3>
                            <p>Belum ada penilaian banjir di titik ini.</p>
                        </div>
                        <span class="risk-status-pill">Data belum tersedia</span>
                    </div>

                    <div class="risk-item">
                        <span class="risk-indicator-well risk-indicator-well--warning" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="m3 19 6.5-11 4.5 7 2.5-3.5L21 19H3Z" fill="currentColor" fill-opacity="0.16"/></svg>
                        </span>
                        <div class="risk-indicator-copy">
                            <h3>Risiko Tanah Longsor</h3>
                            <p>Belum ada penilaian longsor di titik ini.</p>
                        </div>
                        <span class="risk-status-pill">Data belum tersedia</span>
                    </div>

                    <div class="risk-item">
                        <span class="risk-indicator-well risk-indicator-well--weather" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 15.5a4 4 0 0 1 .6-7.95 5.5 5.5 0 0 1 10.6 1.25 3.5 3.5 0 0 1-.2 6.7H6.5Z" fill="currentColor" fill-opacity="0.16"/><path d="M8.5 18.5v2M12 18.5v2M15.5 18.5v2"/></svg>
                        </span>
                        <div class="risk-indicator-copy">
                            <h3>Curah Hujan</h3>
                            <p>Belum ada pengukuran hujan di titik ini.</p>
                        </div>
                        <span class="risk-status-pill">Belum tersedia</span>
                    </div>
                </div>

                <div class="assessment-save-panel">
                    <h3>Simpan Pemeriksaan</h3>
                    <p class="risk-save-desc">
                        Tandai rumah Anda pada peta untuk menyimpan lokasi pemeriksaan.
                    </p>
                    <button id="save-assessment" type="button" class="btn risk-submit-btn">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/></svg>
                        Simpan Pemeriksaan
                    </button>
                    <p id="assessment-status" class="risk-assessment-status" role="status" aria-live="polite"></p>
                </div>

                <div class="assessment-unavailable-note">
                    Kondisi di pos pemantauan tidak menentukan keamanan rumah Anda. Ikuti informasi resmi BMKG dan BPBD.
                </div>

                <div class="risk-footer-link-wrap">
                    <a href="{{ route('maps') }}" class="risk-hairline-link">
                        ← Kembali ke Peta Kebencanaan
                    </a>
                </div>
            </section>

        </aside>

    </section>

</main>

@include('partials.site-footer', ['footerContext' => 'Kesiapsiagaan Bencana Banjir dan Tanah Longsor'])

<script>

document.addEventListener('DOMContentLoaded', function () {

    const mapEl = document.getElementById('risk-map');

    const message = document.getElementById('map-message');

    const coords = document.getElementById('selected-coordinates');

    const addressStatus = document.getElementById('address-status');

    if (!mapEl || !message || !coords || !addressStatus) {

        return;

    }

    const map = window.L ? L.map(mapEl).setView([-0.9471, 100.4172], 8) : null;
    if (!map) {
        message.textContent = 'Peta tidak tersedia. Gunakan lokasi perangkat atau cari alamat.';
    }

    if (map) L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {

        minZoom: 5,

        maxZoom: 19,

        attribution:

            '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'

    }).addTo(map);

    let homeMarker = null;
    let selectedHomeLat = null;
    let selectedHomeLon = null;
    let warningRequestNumber = 0;

    const warningHeadingStatus = document.getElementById('warning-heading-status');
    const warningResults = document.getElementById('weather-warning-results');
    const warningPanel = document.getElementById('weather-warning-panel');

    function clearWarningResults() {
        if (warningResults) warningResults.replaceChildren();
    }

    function addWarningText(parent, tagName, text, className) {
        const element = document.createElement(tagName);
        element.textContent = text;
        if (className) element.className = className;
        parent.appendChild(element);
        return element;
    }

    function renderWeatherWarnings(data, successful = true) {
        if (!warningHeadingStatus || !warningResults) return;
        clearWarningResults();

        const completeness = data?.completeness;
        const rawStatus = data?.status;
        const status = successful && rawStatus === 'warning_found'
            ? 'warning_found'
            : successful && rawStatus === 'no_warning_found' && completeness === 'complete'
                ? 'no_warning_found'
                : 'unknown';
        if (warningPanel) {
            warningPanel.dataset.warningState = ['warning_found', 'no_warning_found'].includes(status)
                ? status
                : 'unknown';
        }
        const warnings = Array.isArray(data && data.warnings) ? data.warnings : [];
        const heading = {
            warning_found: 'Peringatan BMKG ditemukan untuk titik ini.',
            no_warning_found: 'Tidak ditemukan poligon peringatan BMKG yang mencakup titik ini.',
            unknown: 'Status peringatan belum dapat diverifikasi.'
        };
        warningHeadingStatus.textContent = heading[status] || heading.unknown;

        const coverageLabels = {
            complete: 'Cakupan peringatan lengkap untuk pemeriksaan ini.',
            partial: 'Cakupan peringatan sebagian. Sebagian data belum dievaluasi.',
            unavailable: 'Cakupan peringatan tidak tersedia.'
        };
        const coverage = Object.hasOwn(coverageLabels, completeness)
            ? coverageLabels[completeness]
            : 'Cakupan peringatan belum dapat diverifikasi.';
        addWarningText(warningResults, 'p', coverage, 'text-xs leading-5 text-slate-700');
        const timestamps = [
            ['Sumber', data?.source],
            ['Data diambil', data?.fetched_at],
            ['Diperiksa', data?.checked_at]
        ].filter(([, value]) => typeof value === 'string' && value.length > 0);
        if (timestamps.length > 0) {
            addWarningText(warningResults, 'p',
                timestamps.map(([label, value]) => label + ': ' + value).join(' · '),
                'text-xs leading-5 text-slate-700');
        }

        if (status === 'warning_found' && warnings.length > 0) {
            warningHeadingStatus.className = 'mt-1 text-sm leading-5 font-bold text-red-900';
            warnings.forEach(function (warning) {
                const card = document.createElement('article');
                card.className = 'rounded-xl border border-red-200 bg-white p-3';
                addWarningText(card, 'h3', warning.title || 'Peringatan cuaca BMKG', 'font-extrabold text-red-900');
                if (warning.area) addWarningText(card, 'p', 'Wilayah: ' + warning.area, 'mt-1 text-sm text-slate-700');
                if (warning.description) addWarningText(card, 'p', warning.description, 'mt-2 whitespace-pre-line text-sm leading-6 text-slate-700');
                if (warning.effective_at) addWarningText(card, 'p', 'Mulai: ' + warning.effective_at, 'mt-2 text-xs text-slate-600');
                if (warning.expires_at) addWarningText(card, 'p', 'Berakhir: ' + warning.expires_at, 'text-xs text-slate-600');
                if (warning.detail_url && /^https:\/\//i.test(warning.detail_url)) {
                    const link = document.createElement('a');
                    link.href = warning.detail_url;
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                    link.textContent = 'Lihat detail BMKG';
                    link.className = 'mt-2 inline-block text-sm font-bold text-emerald-800 underline';
                    card.appendChild(link);
                }
                warningResults.appendChild(card);
            });
            addWarningText(warningResults, 'p', 'Ikuti arahan BMKG dan otoritas setempat. Hasil ini hanya pemeriksaan peringatan cuaca, bukan penilaian lengkap risiko bencana.', 'text-xs leading-5 text-red-900');
            return;
        }

        warningHeadingStatus.className = 'mt-1 text-sm leading-5 ' + (status === 'no_warning_found' ? 'text-amber-900' : 'text-red-800');
        const messageText = status === 'unknown' && rawStatus === 'no_warning_found'
            ? 'Status titik ini belum dapat dipastikan dari cakupan yang tersedia.'
            : data?.message || 'Peringatan belum dapat diperiksa. Coba lagi nanti.';
        addWarningText(warningResults, 'p', messageText, 'text-sm leading-6 text-red-800');
        if (status === 'no_warning_found') {
            addWarningText(warningResults, 'p', 'Tidak ditemukannya peringatan pada titik ini bukan jaminan lokasi aman dan tidak menggantikan peringatan darurat.', 'text-xs leading-5 text-amber-900');
        }
    }

    async function checkWeatherWarnings(lat, lon) {
        const requestNumber = ++warningRequestNumber;
        if (warningPanel) warningPanel.dataset.warningState = 'pending';
        if (warningHeadingStatus) warningHeadingStatus.textContent = 'Memeriksa feed peringatan BMKG…';
        if (warningResults) {
            clearWarningResults();
            addWarningText(warningResults, 'p', 'Mengambil peringatan BMKG untuk koordinat terpilih…', 'text-sm leading-6 text-red-800');
        }

        try {
            const query = new URLSearchParams({ lat: String(lat), lng: String(lon) });
            const response = await fetch('/api/weather-warning?' + query.toString(), {
                headers: { 'Accept': 'application/json' }
            });
            const data = await response.json();
            if (requestNumber !== warningRequestNumber) return;
            if (!response.ok && (!data || !data.status)) throw new Error('Layanan peringatan tidak tersedia.');
            renderWeatherWarnings(data, response.ok);
        } catch (error) {
            if (requestNumber !== warningRequestNumber) return;
            renderWeatherWarnings({
                status: 'unknown',
                message: 'Peringatan BMKG tidak dapat diperiksa saat ini. Coba lagi nanti; lokasi belum dapat dinyatakan aman.',
                warnings: []
            });
        }
    }

    let selectionVersion = 0;
    let assessmentVersion = 0;
    const centroids = @js($training['centroids'] ?? []);
    const regions = @js($training['regions'] ?? []);
    const address = document.getElementById('address');
    const save = document.getElementById('save-assessment');
    const readouts = document.querySelectorAll('.risk-telemetry-copy, .risk-item');
    const original = Array.from(readouts, item => item.cloneNode(true));
    const regionLabel = document.querySelector('.risk-telemetry-pill');
    const originalLabel = regionLabel.textContent;
    const initialWarning = warningHeadingStatus?.textContent;

    const areaNames = new Map(Object.keys(centroids).map(name => [name.toLowerCase(), name]));
    for (const option of address.list.options) {
        const name = option.value.split(',')[0];
        if (Object.hasOwn(centroids, name)) areaNames.set(option.value.toLowerCase(), name);
    }

    function selectTrainingDistrict(query) {
        const name = areaNames.get(query.toLowerCase());
        if (!name) return false;
        const {lat, lng, radius_deg: radius} = centroids[name];
        const region = regions[name];
        ++selectionVersion;
        ++assessmentVersion;
        ++warningRequestNumber;
        document.getElementById('address-submit').disabled = false;
        restoreReadouts();
        clearWarningResults();
        if (warningPanel) warningPanel.dataset.warningState = 'unknown';
        if (warningHeadingStatus) warningHeadingStatus.textContent = initialWarning;
        // A district reference must never enter the residential save or warning flow.
        selectedHomeLat = selectedHomeLon = null;
        save.disabled = true;
        document.getElementById('assessment-status').textContent = '';
        coords.textContent = lat.toFixed(5) + ', ' + lng.toFixed(5);
        message.textContent = 'Pusat wilayah ' + name + '. Pilih titik rumah untuk pemeriksaan pribadi.';
        addressStatus.textContent = name + ' · ' + (region?.summary ?? 'Belum ada pengukuran untuk wilayah ini.');
        if (map) {
            map.stop();
            if (homeMarker) map.removeLayer(homeMarker);
            const popup = document.createElement('div');
            addWarningText(popup, 'strong', name);
            addWarningText(popup, 'div', 'Pusat wilayah · Batas administrasi BIG');
            if (region) addWarningText(popup, 'div', 'Skenario SiagaNow · ' + region.weather.condition +
                ' · ' + region.weather.temperature + ' °C');
            const icon = L.divIcon({
                className: 'sn-area-pin', iconSize: [26, 34], iconAnchor: [13, 33], popupAnchor: [0, -31],
                html: '<svg viewBox="0 0 26 34" aria-hidden="true"><path d="M13 32C11 29 1 19 1 13a12 12 0 1 1 24 0c0 6-10 16-12 19Z" fill="currentColor" stroke="white" stroke-width="2"/><circle cx="13" cy="13" r="4" fill="white"/></svg>'
            });
            homeMarker = L.marker([lat, lng], {title: name, icon}).addTo(map)
                .bindPopup(popup, {className: 'sn-map-popup', autoPan: false});
            const zoom = map.getBoundsZoom([[lat-radius,lng-radius],[lat+radius,lng+radius]], false, [32,32]);
            map.flyTo([lat, lng], zoom, {duration: .65, animate: !matchMedia('(prefers-reduced-motion: reduce)').matches});
            homeMarker.openPopup();
        }
        if (!region) {
            regionLabel.textContent = name + ' · Belum ada pengukuran';
            return true;
        }
        regionLabel.textContent = 'Skenario SiagaNow · ' + name;
        const at = region.updated_at.slice(11, 16) + ' WIB';
        const rows = [
            ['Tinggi muka air', region.water == null ? 'Belum tersedia' : region.water + ' cm', region.site],
            ['Kelembapan tanah', region.soil == null ? 'Belum tersedia' : region.soil + '%', at],
            ['Riwayat kejadian', region.events + ' kejadian', '30 hari terakhir'],
            ['Risiko banjir', region.water == null ? 'Belum ada pengukuran muka air.' : 'Muka air di ' + region.site + '.', 'Belum dinilai'],
            ['Risiko tanah longsor', 'Kelembapan tanah saja belum menentukan risiko longsor.', 'Belum dinilai'],
            ['Peluang hujan', region.weather.condition + ' · ' + region.weather.temperature + ' °C · Kelembapan ' + region.weather.humidity + '% · Angin ' + region.weather.wind_kmh + ' km/jam', region.weather.rain_probability_pct + '%'],
        ];
        if (region.alert) {
            const index = region.alert.monitor_id === 'M2' ? 4 : 3;
            rows[index][1] = region.alert.title;
            rows[index][2] = region.alert.status;
        }
        readouts.forEach((item, i) => {
            const fields = item.querySelectorAll('.risk-telemetry-label, strong, small, h3, p, .risk-status-pill');
            fields.forEach((element, j) => element.textContent = rows[i][j]);
        });
        return true;
    }
    if (Object.keys(centroids).length) {
        address.value = @js($training['district'] ?? '');
        selectTrainingDistrict(address.value);
    }
    address.addEventListener('input', () => {
        ++selectionVersion;
        document.getElementById('address-submit').disabled = false;
    });

    function restoreReadouts() {
        readouts.forEach((item, i) => item.replaceChildren(...original[i].cloneNode(true).childNodes));
        regionLabel.textContent = originalLabel;
    }

    function setHomeLocation(lat, lon, label, fromSearch = false) {
        ++selectionVersion;
        ++assessmentVersion;
        document.getElementById('address-submit').disabled = false;
        document.getElementById('assessment-status').textContent = '';
        if (!fromSearch) address.value = '';
        map?.stop();
        restoreReadouts();
        save.disabled = false;
        addressStatus.textContent = 'Lokasi rumah dipilih.';
        selectedHomeLat = lat;
        selectedHomeLon = lon;

        if (map) {
            if (homeMarker) map.removeLayer(homeMarker);
            homeMarker = L.marker([lat, lon]).addTo(map).bindPopup('Lokasi rumah yang dipilih').openPopup();
            map.setView([lat, lon], 15);
        }

        coords.textContent =

            lat.toFixed(5) + ', ' + lon.toFixed(5);

        message.textContent = label ||
            'Lokasi ditandai. Peringatan cuaca BMKG akan diperiksa; penilaian bahaya banjir dan longsor belum tersedia.';

        checkWeatherWarnings(lat, lon);
    }

    // Memilih lokasi rumah dengan mengeklik peta.

    map?.on('click', function (event) {

        setHomeLocation(

            event.latlng.lat,

            event.latlng.lng,

            'Lokasi dipilih dari peta. Ini hanya penandaan lokasi, bukan hasil penilaian risiko.'

        );

    });

    // Menggunakan lokasi perangkat setelah pengguna memberi izin.

    document.getElementById('locate-home').addEventListener('click', function () {

        if (!navigator.geolocation) {

            message.textContent =

                'Browser tidak mendukung fitur lokasi perangkat.';

            return;

        }

        message.textContent =

            'Meminta izin lokasi perangkat…';

        const version = ++selectionVersion;
        document.getElementById('address-submit').disabled = false;
        navigator.geolocation.getCurrentPosition(

            function (position) {
                if (version !== selectionVersion) return;

                setHomeLocation(

                    position.coords.latitude,

                    position.coords.longitude,

                    'Lokasi perangkat ditandai. Hasil risiko belum dapat dihitung.'

                );

            },

            function (error) {
                if (version !== selectionVersion) return;

                const messages = {

                    1: 'Izin lokasi ditolak. Anda dapat memilih lokasi dengan mengeklik peta.',

                    2: 'Lokasi perangkat tidak berhasil ditentukan.',

                    3: 'Permintaan lokasi melewati batas waktu.'

                };

                message.textContent =

                    messages[error.code] ||

                    'Lokasi perangkat tidak tersedia.';

            },

            {

                enableHighAccuracy: true,

                timeout: 10000,

                maximumAge: 60000

            }

        );

    });

    // Pencarian alamat menggunakan Nominatim / OpenStreetMap.
    function parseGeocoderCoordinate(value, min, max) {
        if (typeof value === 'string') {
            const decimal = value.trim();
            if (!/^[+-]?(?:\d+(?:\.\d+)?|\.\d+)$/.test(decimal)) {
                return null;
            }
            value = Number(decimal);
        }

        return typeof value === 'number' && Number.isFinite(value) && value >= min && value <= max
            ? value
            : null;
    }

    document.getElementById('address-form').addEventListener('submit', async function (event) {
        event.preventDefault();
        const query = document.getElementById('address').value.trim();
        if (typeof selectTrainingDistrict === 'function' && selectTrainingDistrict(query)) return;
        if (!query) {
            return;
        }

        const version = ++selectionVersion;
        addressStatus.textContent = 'Mencari alamat…';
        const submit = document.getElementById('address-submit');
        submit.disabled = true;

        try {
            const url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=' +
                encodeURIComponent(query + ', Sumatera Barat, Indonesia');
            const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
            if (!response.ok) {
                throw new Error('Layanan pencarian tidak tersedia');
            }

            const results = await response.json().catch(() => null);
            if (version !== selectionVersion) return;
            if (Array.isArray(results) && results.length === 0) {
                addressStatus.textContent =
                    'Alamat tidak ditemukan. Coba gunakan nama wilayah yang lebih spesifik atau tandai langsung pada peta.';
                return;
            }

            const result = Array.isArray(results) ? results[0] : null;
            const lat = parseGeocoderCoordinate(result?.lat, -90, 90);
            const lon = parseGeocoderCoordinate(result?.lon, -180, 180);
            const label = typeof result?.display_name === 'string' ? result.display_name.trim() : '';
            if (!result || typeof result !== 'object' || Array.isArray(result) || lat === null || lon === null || !label) {
                addressStatus.textContent =
                    'Data pencarian alamat tidak valid. Coba lagi atau tandai lokasi langsung pada peta.';
                return;
            }

            setHomeLocation(lat, lon, 'Lokasi ditemukan: ' + label + '. Ini bukan penilaian risiko.', true);
            addressStatus.textContent = 'Lokasi ditemukan dari OpenStreetMap: ' + label;
        } catch (error) {
            if (version !== selectionVersion) return;
            addressStatus.textContent =
                'Pencarian alamat gagal. Periksa koneksi internet atau tandai lokasi langsung pada peta.';
        } finally {
            if (version === selectionVersion) submit.disabled = false;
        }
    });

    // Simpan lokasi dan status pemeriksaan ke backend.
    document.getElementById('save-assessment').addEventListener('click', async function () {
        const status = document.getElementById('assessment-status');
        const button = document.getElementById('save-assessment');

        if (selectedHomeLat === null || selectedHomeLon === null) {
            status.textContent = 'Pilih lokasi rumah pada peta atau cari alamat terlebih dahulu.';
            return;
        }

        const version = ++assessmentVersion;
        button.disabled = true;
        status.textContent = 'Menyimpan pemeriksaan…';

        try {
            const response = await fetch('/risk-check', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    latitude: selectedHomeLat,
                    longitude: selectedHomeLon
                })
            });

            const contentType = response.headers.get('content-type') || '';
            const result = contentType.includes('application/json')
                ? await response.json()
                : {};

            if (response.status === 401 || response.redirected) {
                status.textContent = 'Silakan masuk ke akun SiagaNow terlebih dahulu untuk menyimpan pemeriksaan.';
                return;
            }

            if (version !== assessmentVersion) return;
            if (!response.ok) {
                if (response.status === 419) {
                    status.textContent = 'Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba lagi.';
                    return;
                }
                if (response.status === 422 && result.errors) {
                    status.textContent = Object.values(result.errors).flat().join(' ');
                    return;
                }
                throw new Error(result.message || 'Pemeriksaan gagal disimpan.');
            }

            status.textContent = (result.message || 'Pemeriksaan berhasil disimpan.') +
                ' Status: ' + (result.data?.status || 'pending') +
                '. Skor risiko belum dihitung.';
        } catch (error) {
            if (version !== assessmentVersion) return;
            status.textContent = 'Gagal menyimpan pemeriksaan. Periksa koneksi dan pastikan Anda sudah masuk.';
        } finally {
            if (version === assessmentVersion) button.disabled = false;
        }
    });

    // Memastikan ukuran peta benar setelah layout selesai.

    requestAnimationFrame(function () {

        map?.invalidateSize();

    });

});

</script>

<script>

document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('[data-sn-other]').forEach(function (wrap) {
            if (wrap.dataset.snInitialized === 'true') return;
            wrap.dataset.snInitialized = 'true';

        const trigger = wrap.querySelector('[data-sn-other-trigger]');

        const panel = wrap.querySelector('[data-sn-other-panel]');

        const chevron = wrap.querySelector('.sn-other-chevron');

        if (!trigger || !panel || wrap.dataset.snInitialized === 'true') return;

        wrap.dataset.snInitialized = 'true';

        function closeMenu() {

            panel.hidden = true;

            trigger.setAttribute('aria-expanded', 'false');

            if (chevron) chevron.style.transform = '';

        }

        trigger.addEventListener('click', function (event) {

            event.stopPropagation();

            const open = trigger.getAttribute('aria-expanded') !== 'true';

            panel.hidden = !open;

            trigger.setAttribute('aria-expanded', String(open));

            if (chevron) chevron.style.transform = open ? 'rotate(180deg)' : '';

        });

        document.addEventListener('click', function (event) {

            if (!wrap.contains(event.target)) closeMenu();

        });

        document.addEventListener('keydown', function (event) {

            if (event.key === 'Escape') {

                closeMenu();

                trigger.focus();

            }

        });

    });

});

</script>

</body>

</html>
