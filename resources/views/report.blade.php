<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.favicons')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report / Pelaporan Bencana | SiagaNow</title>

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
        #report-map { height: 290px; width: 100%; z-index: 1; }
        .leaflet-container { font: inherit; }
        .preview-img { width: 64px; height: 64px; object-fit: cover; border-radius: 8px; }
        @media (max-width: 760px) {
            #report-map { height: 240px; }
        }
    </style>
@vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/maps.js'])
<link rel="stylesheet" href="{{ asset('css/siaganow-design.css') }}">
</head>
<body data-page="report" class="min-h-screen">

@include('partials.topo-background')

@include('partials.site-navbar')

<main class="report-page" aria-label="Formulir Pelaporan Kejadian Bencana">

    <!-- Compact Operational Header Bar -->
    <section class="sn-op-header bento-card" data-reveal data-reveal-delay="0" aria-labelledby="report-page-title">
        <div class="sn-op-header-copy">
            <span class="sn-op-eyebrow">
                <span class="sn-sonar-dot sn-sonar-dot--emerald" aria-hidden="true"></span>
                Laporan Masyarakat · Sumatera Barat
            </span>
            <h1 id="report-page-title">Laporkan Kejadian</h1>
            <p class="sn-op-sub">Bantu sampaikan informasi kejadian banjir atau tanah longsor dengan jelas berdasarkan kondisi yang benar-benar Anda ketahui.</p>
        </div>
        <div class="sn-op-actions">
            <span class="sn-op-chip">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M9 15h6"/><path d="M9 11h3"/></svg>
                Formulir Pelaporan
            </span>
            <a class="sn-op-btn" href="{{ route('report.status') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13"/><path d="M3 6h.01M3 12h.01M3 18h.01"/></svg>
                Lihat Laporan Saya
            </a>
        </div>
    </section>

    <div class="report-workspace">
        <!-- Left Column: Main Report Form -->
        <section class="panel report-form-panel bento-card" data-reveal data-reveal-delay="50" aria-label="Formulir laporan bencana">
            <form id="report-form" class="report-form" action="{{ route('report.store') }}" method="POST" enctype="multipart/form-data" novalidate>
                @csrf
                <input type="hidden" name="_report_account" value="{{ auth()->id() }}">

                <div class="report-field-block">
                    <label class="section-label" for="title">Judul &amp; lokasi kejadian <span class="report-req">*</span></label>
                    <input class="field" id="title" name="title" maxlength="140" required placeholder="Contoh: Banjir di Kecamatan Koto Tangah">
                    <p class="report-help">Tuliskan kejadian dan wilayah secara singkat.</p>
                </div>

                <!-- Location Picker Panel -->
                <div class="report-location-panel">
                    <div class="report-location-head">
                        <div class="report-location-title-group">
                            <span class="report-icon-well report-icon-well--teal" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M19.5 10.25c0 5.25-7.5 11.25-7.5 11.25s-7.5-6-7.5-11.25a7.5 7.5 0 1 1 15 0Z" fill="currentColor" fill-opacity="0.14"/><circle cx="12" cy="10.25" r="2.5"/></svg>
                            </span>
                            <div>
                                <h2>Pilih Lokasi Kejadian</h2>
                                <p>Klik peta atau gunakan lokasi perangkat Anda.</p>
                            </div>
                        </div>
                        <button type="button" id="locate-me" class="btn btn-secondary report-locate-btn">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="7.5"/><path d="M12 2.5v3M12 18.5v3M2.5 12h3M18.5 12h3"/><circle cx="12" cy="12" r="1.5"/></svg>
                            Lokasi Saya
                        </button>
                    </div>

                    <div class="report-map-frame">
                        <div id="report-map" tabindex="0" role="application" aria-label="Peta untuk memilih lokasi kejadian"></div>
                    </div>

                    <div class="report-coords-row">
                        <span class="report-coords-label">Koordinat</span>
                        <span id="coordinates" class="report-coords-value">Belum dipilih</span>
                    </div>
                    <p id="map-status" class="report-map-status" role="status" aria-live="polite">Peta berpusat di Sumatera Barat. Pilih titik lokasi kejadian.</p>
                </div>
                <input type="hidden" id="latitude" name="latitude">
                <input type="hidden" id="longitude" name="longitude">

                <!-- Group 1: Waktu dan jenis kejadian -->
                <section class="report-form-group report-form-group--timing" aria-labelledby="report-timing-title">
                    <div class="report-group-head">
                        <span class="report-mini-well report-mini-well--emerald" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.14"/><path d="M12 7v5l3 2"/></svg>
                        </span>
                        <h2 id="report-timing-title" class="report-group-title">Waktu dan jenis kejadian</h2>
                    </div>

                    <div class="report-timing-grid">
                        <div class="report-field-col">
                            <label class="section-label" for="event-date">Tanggal kejadian <span class="report-req">*</span></label>
                            <input class="field" id="event-date" name="event_date" type="date" value="{{ old('event_date') }}" required>
                        </div>
                        <div class="report-field-col">
                            <label class="section-label" for="event-time">Waktu kejadian <span class="report-req">*</span></label>
                            <input class="field" id="event-time" name="event_time" type="time" value="{{ old('event_time') }}" required>
                        </div>
                        <div class="report-field-col">
                            <label class="section-label" for="event-utc-offset">Zona waktu kejadian <span class="report-req">*</span></label>
                            <select class="field" id="event-utc-offset" name="event_utc_offset" aria-describedby="event-timezone-help" required>
                                <option value="">Pilih zona waktu lokasi kejadian</option>
                                <option value="+07:00" @selected(old('event_utc_offset') === '+07:00')>WIB (UTC+07:00)</option>
                                <option value="+08:00" @selected(old('event_utc_offset') === '+08:00')>WITA (UTC+08:00)</option>
                                <option value="+09:00" @selected(old('event_utc_offset') === '+09:00')>WIT (UTC+09:00)</option>
                            </select>
                            <p id="event-timezone-help" class="report-help">Gunakan zona waktu di lokasi kejadian.</p>
                        </div>
                    </div>

                    <div class="report-field-block">
                        <span class="section-label">Jenis kejadian <span class="report-req">*</span></span>
                        <div class="report-segmented report-segmented--2" id="event-type-options">
                            <button type="button" class="choice" data-value="Banjir" aria-pressed="true">Banjir</button>
                            <button type="button" class="choice" data-value="Tanah longsor" aria-pressed="false">Tanah longsor</button>
                        </div>
                        <input type="hidden" id="event-type" name="event_type" value="Banjir">
                    </div>
                </section>

                <!-- Group 2: Dampak kejadian -->
                <section class="report-form-group report-form-group--impact" aria-labelledby="report-impact-title">
                    <div class="report-group-head">
                        <span class="report-mini-well report-mini-well--warning" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4" fill="currentColor" fill-opacity="0.14"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </span>
                        <h2 id="report-impact-title" class="report-group-title">Dampak kejadian</h2>
                    </div>

                    <div class="report-field-block">
                        <span class="section-label">Korban terdampak</span>
                        <div class="report-casualty-grid">
                            <div class="report-field-col">
                                <label class="report-sublabel" for="injured">Luka-luka (orang)</label>
                                <input class="field" id="injured" name="injured" type="number" min="0" step="1" inputmode="numeric" placeholder="0">
                            </div>
                            <div class="report-field-col">
                                <label class="report-sublabel" for="deceased">Meninggal (orang)</label>
                                <input class="field" id="deceased" name="deceased" type="number" min="0" step="1" inputmode="numeric" placeholder="0">
                            </div>
                        </div>
                        <p class="report-help">Kosongkan kolom jika jumlah korban belum diketahui. Isi 0 hanya jika dipastikan tidak ada korban.</p>
                    </div>

                    <div class="report-field-block">
                        <span class="section-label">Tingkat kerusakan</span>
                        <div class="report-segmented report-segmented--3" id="damage-options">
                            <button type="button" class="choice" data-value="Rendah" aria-pressed="false">Rendah</button>
                            <button type="button" class="choice" data-value="Sedang" aria-pressed="true">Sedang</button>
                            <button type="button" class="choice" data-value="Tinggi" aria-pressed="false">Tinggi</button>
                        </div>
                        <input type="hidden" id="damage-level" name="damage_level" value="Sedang">
                    </div>
                </section>

                <!-- Group 3: Deskripsi dan bukti -->
                <section class="report-form-group report-form-group--evidence" aria-labelledby="report-evidence-title">
                    <div class="report-group-head">
                        <span class="report-mini-well report-mini-well--teal" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" fill="currentColor" fill-opacity="0.14"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h5"/></svg>
                        </span>
                        <h2 id="report-evidence-title" class="report-group-title">Deskripsi dan bukti</h2>
                    </div>

                    <div class="report-field-block">
                        <label class="section-label" for="description">Deskripsi kejadian <span class="report-req">*</span></label>
                        <textarea class="field" id="description" name="description" rows="4" maxlength="3000" required placeholder="Jelaskan kondisi yang kamu lihat, dampak yang diketahui, dan informasi penting lainnya."></textarea>
                        <div class="report-char-row">
                            <span>Jangan masukkan informasi yang belum terverifikasi sebagai fakta.</span>
                            <span id="description-count" class="report-char-count">0/3000</span>
                        </div>
                    </div>

                    <div class="report-field-block">
                        <label class="section-label" for="evidence">Unggah foto / video (opsional)</label>
                        <label class="file-drop" for="evidence">
                            <span class="report-drop-inner">
                                <span class="report-icon-well report-icon-well--emerald" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" fill="currentColor" fill-opacity="0.14"/><path d="M14 2v6h6"/><path d="M12 18v-6"/><path d="m9 15 3-3 3 3"/></svg>
                                </span>
                                <strong class="report-drop-title">Pilih foto atau video</strong>
                                <span class="report-drop-hint">Gambar: JPG, PNG, WEBP · Video: MP4, WEBM · Maks. 10 MB per file</span>
                            </span>
                        </label>
                        <input class="sr-only" id="evidence" name="evidence[]" type="file" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" multiple>
                        <div id="file-list" class="report-file-list"></div>
                        <p id="file-status" class="report-help" role="status" aria-live="polite">Lampiran akan diunggah secara privat saat formulir dikirim.</p>
                    </div>
                </section>

                <template id="report-confirmation-icon">
                    <svg class="sn-confirmation" aria-hidden="true" viewBox="0 0 32 32" width="30" height="30" fill="none">
                        <circle cx="16" cy="16" r="15" fill="currentColor" fill-opacity=".13"/>
                        <path d="M8 16l5 5L24 10" pathLength="1" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </template>
                <div id="form-message" class="report-form-message hidden" role="status" aria-live="polite"></div>
                <a id="report-recovery-history" href="{{ route('report.status') }}" class="report-recovery-link" hidden>Lihat riwayat laporan</a>
                <noscript><p class="report-noscript">Aktifkan JavaScript untuk mengirim laporan dengan kunci pengiriman.</p></noscript>

                <div class="report-actions">
                    <button type="submit" id="submit-report" class="btn min-w-40" disabled>Kirim Laporan</button>
                </div>
                <p class="report-submission-note">Laporan yang tersimpan menunggu pemeriksaan. Pemeriksaan petugas tetap tersedia. Unggahan disimpan secara privat.</p>
            </form>
        </section>

        <dialog id="evidence-preview" aria-labelledby="evidence-name">
            <form method="dialog">
                <h2 id="evidence-name"></h2>
                <button class="sn-remove-file" aria-label="Tutup pratinjau" autofocus>×</button>
            </form>
            <img alt="">
        </dialog>

        <!-- Right Sidebar: Status, Tips, Safety Notice -->
        <aside class="report-sidebar" aria-label="Status laporan dan panduan pelaporan">

            <!-- Lihat Status -->
            <section class="panel report-side-card bento-card" data-reveal data-reveal-delay="90" aria-labelledby="report-status-card-title">
                <div class="report-side-head">
                    <div class="report-side-title-group">
                        <span class="report-icon-well report-icon-well--teal" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13"/><path d="M3 6h.01M3 12h.01M3 18h.01"/></svg>
                        </span>
                        <div>
                            <h2 id="report-status-card-title">Lihat Status</h2>
                            <p>Daftar laporan yang tersedia</p>
                        </div>
                    </div>
                </div>

                <div class="report-status-placeholder">
                    <span class="report-mini-well report-mini-well--emerald" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    </span>
                    <h3>Status laporan tersimpan</h3>
                    <p>Lihat laporan yang dikirim dari akun ini, termasuk status pemeriksaannya.</p>
                    <a href="{{ route('report.status') }}" class="report-hairline-link">
                        Lihat laporan saya <span aria-hidden="true">→</span>
                    </a>
                </div>
            </section>

            <!-- Tips Pelaporan Kejadian -->
            <section class="panel report-side-card bento-card" data-reveal data-reveal-delay="130" aria-labelledby="report-tips-title">
                <div class="report-side-head">
                    <div class="report-side-title-group">
                        <span class="report-icon-well report-icon-well--emerald" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 14.8 8.7 21 9.6l-4.5 4.4 1.1 6.2L12 17.3l-5.6 2.9 1.1-6.2L3 9.6l6.2-.9Z" fill="currentColor" fill-opacity="0.14"/></svg>
                        </span>
                        <div>
                            <h2 id="report-tips-title">Tips Pelaporan Kejadian</h2>
                            <p>Panduan agar laporan akurat &amp; mudah diverifikasi</p>
                        </div>
                    </div>
                </div>

                <ol class="report-tips-list">
                    <li><strong>Gunakan fakta yang benar.</strong> Bedakan hal yang dilihat langsung dengan informasi dari orang lain.</li>
                    <li><strong>Pastikan data tidak menyesatkan.</strong> Jangan menebak jumlah korban atau tingkat kerusakan.</li>
                    <li><strong>Perjelas lokasi.</strong> Pilih titik yang sesuai pada peta dan tuliskan wilayah pada judul.</li>
                    <li><strong>Lampirkan bukti bila aman.</strong> Jangan mendekati area berbahaya hanya untuk mengambil foto atau video.</li>
                    <li><strong>Jaga privasi.</strong> Hindari mengunggah dokumen pribadi atau menampilkan data sensitif korban.</li>
                </ol>
            </section>

            <!-- Penting untuk Keselamatan (Semantic Warning Alert Card) -->
            <section class="report-safety-card bento-card" data-reveal data-reveal-delay="170" aria-labelledby="report-safety-title">
                <div class="report-side-title-group">
                    <span class="report-icon-well report-icon-well--warning" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" fill="currentColor" fill-opacity="0.16"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                    </span>
                    <div>
                        <span class="report-safety-kicker">Prioritas Darurat</span>
                        <h2 id="report-safety-title">Penting untuk keselamatan</h2>
                    </div>
                </div>
                <p>Jangan menunggu laporan website jika kamu atau orang lain berada dalam bahaya langsung. Menjauhlah ke tempat aman dan hubungi layanan darurat atau petugas setempat.</p>
            </section>

        </aside>
    </div>
</main>

@include('partials.site-footer', ['footerContext' => 'Kesiapsiagaan Bencana Banjir dan Tanah Longsor'])

<script type="module" src="{{ asset('js/report-submission.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('report-form');
    const mapStatus = document.getElementById('map-status');
    const coordinateText = document.getElementById('coordinates');
    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');
    let map = null;
    let marker = null;
    let camera;
    let locationVersion = 0;

    function setLocation(lat, lon, source) {
        ++locationVersion;
        latitudeInput.value = Number(lat).toFixed(6);
        longitudeInput.value = Number(lon).toFixed(6);
        coordinateText.textContent = Number(lat).toFixed(5) + ', ' + Number(lon).toFixed(5);
        if (map && window.L) {
            if (marker) map.removeLayer(marker);
            marker = L.marker([lat, lon]).addTo(map).bindPopup('Lokasi kejadian yang dipilih');
            if (camera) camera.focus([lat, lon], 14, () => marker?.openPopup());
            else {
                map.setView([lat, lon], 14, {animate: false});
                marker.openPopup();
            }
        }
        mapStatus.textContent = source || 'Lokasi dipilih. Pastikan titik sudah sesuai dengan kejadian.';
    }

    const mapEl = document.getElementById('report-map');
    if (mapEl && typeof L !== 'undefined') {
        map = L.map(mapEl).setView([-0.9471, 100.4172], 8);
        camera = window.snMotion?.camera(map, () => { ++locationVersion; });
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            minZoom: 5, maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>'
        }).addTo(map);
        map.on('click', function (event) {
            setLocation(event.latlng.lat, event.latlng.lng, 'Titik lokasi dipilih dari peta.');
        });
        requestAnimationFrame(function () { map.invalidateSize(); });
    } else {
        mapStatus.textContent = 'Peta tidak berhasil dimuat. Periksa koneksi internet; kamu tetap dapat mengisi formulir, tetapi lokasi belum dipilih.';
    }

    document.getElementById('locate-me').addEventListener('click', function () {
        if (!navigator.geolocation) {
            mapStatus.textContent = 'Browser tidak mendukung fitur lokasi. Pilih titik langsung pada peta.';
            return;
        }
        mapStatus.textContent = 'Meminta izin lokasi perangkat…';
        const version = ++locationVersion;
        navigator.geolocation.getCurrentPosition(function (position) {
            if (version !== locationVersion) return;
            setLocation(position.coords.latitude, position.coords.longitude, 'Lokasi perangkat ditandai. Pastikan titik sesuai dengan kejadian.');
        }, function (error) {
            if (version !== locationVersion) return;
            const errors = {
                1: 'Izin lokasi ditolak. Kamu dapat memilih titik langsung pada peta.',
                2: 'Lokasi perangkat tidak berhasil ditentukan.',
                3: 'Permintaan lokasi melewati batas waktu.'
            };
            mapStatus.textContent = errors[error.code] || 'Lokasi perangkat tidak tersedia.';
        }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 });
    });

    function bindChoices(containerId, inputId) {
        const container = document.getElementById(containerId);
        const hidden = document.getElementById(inputId);
        container.querySelectorAll('button[data-value]').forEach(function (button) {
            button.addEventListener('click', function () {
                container.querySelectorAll('button[data-value]').forEach(function (other) {
                    other.setAttribute('aria-pressed', other === button ? 'true' : 'false');
                });
                hidden.value = button.dataset.value;
            });
        });
    }
    bindChoices('event-type-options', 'event-type');
    bindChoices('damage-options', 'damage-level');

    const description = document.getElementById('description');
    const descriptionCount = document.getElementById('description-count');
    description.addEventListener('input', function () {
        descriptionCount.textContent = description.value.length + '/3000';
    });

    const evidence = document.getElementById('evidence');
    const fileList = document.getElementById('file-list');
    const fileStatus = document.getElementById('file-status');
    const preview = document.getElementById('evidence-preview');
    preview.addEventListener('close', () => {
        preview.querySelector('img').removeAttribute('src');
        preview.querySelector('h2').textContent = '';
    });
    function releasePreviews() {
        if (preview.open) preview.close();
        for (const img of fileList.querySelectorAll('img')) URL.revokeObjectURL(img.src);
        fileList.replaceChildren();
    }
    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'video/mp4', 'video/webm'];
    const maxFileSize = 10 * 1024 * 1024;
    evidence.addEventListener('change', function (event) {
        releasePreviews();
        const files = Array.from(evidence.files || []);
        const invalid = files.filter(file => !allowedTypes.includes(file.type) || file.size > maxFileSize);
        if (invalid.length) {
            fileStatus.textContent = 'Ada file yang tidak sesuai format atau melebihi 10 MB. Pilih ulang file yang valid.';
            fileStatus.classList.add('text-red-700');
            evidence.value = '';
            return;
        }
        fileStatus.classList.remove('text-red-700');
        fileStatus.textContent = files.length
            ? files.length + ' file dipilih. Lampiran akan diunggah secara privat saat formulir dikirim.'
            : 'Lampiran akan diunggah secara privat saat formulir dikirim.';
        files.forEach(function (file, index) {
            const item = document.createElement('div');
            item.className = 'flex max-w-full items-center gap-2 rounded-lg border border-emerald-100 bg-white p-2 text-xs';
            if (file.type.startsWith('image/')) {
                const img = document.createElement('img');
                img.className = 'preview-img';
                img.alt = 'Pratinjau ' + file.name;
                img.src = URL.createObjectURL(file);
                if (preview.showModal) {
                    const enlarge = document.createElement('button');
                    enlarge.type = 'button';
                    enlarge.setAttribute('aria-label', img.alt);
                    enlarge.addEventListener('click', () => {
                        preview.querySelector('h2').textContent = file.name;
                        preview.querySelector('img').src = img.src;
                        preview.showModal();
                    });
                    enlarge.append(img);
                    item.append(enlarge);
                } else item.appendChild(img);
            } else {
                const videoIcon = document.createElement('span');
                videoIcon.className = 'grid h-[68px] w-[68px] place-items-center rounded-lg bg-emerald-50 text-emerald-800';
                videoIcon.textContent = 'VIDEO';
                item.appendChild(videoIcon);
            }
            const details = document.createElement('span');
            details.className = 'max-w-[180px] break-words';
            details.textContent = file.name + ' (' + (file.size / (1024 * 1024)).toFixed(2) + ' MB)';
            item.appendChild(details);
            if (typeof DataTransfer === 'function') {
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'sn-remove-file';
                remove.textContent = '×';
                remove.setAttribute('aria-label', 'Hapus lampiran ' + file.name);
                remove.addEventListener('click', () => {
                    if (document.getElementById('submit-report').getAttribute('aria-busy') === 'true') return;
                    const remaining = new DataTransfer();
                    files.forEach((entry, i) => { if (i !== index) remaining.items.add(entry); });
                    evidence.files = remaining.files;
                    const height = fileList.offsetHeight;
                    evidence.dispatchEvent(new Event('change', { bubbles: true }));
                    const next = fileList.querySelectorAll('.sn-remove-file');
                    (next[index] || next[index - 1] || evidence).focus({ preventScroll: true });
                    // Keep the empty flex box visible only during its collapse.
                    window.snMotion?.play(fileList, [
                        { display: 'flex', height: height + 'px' },
                        { display: 'flex', height: fileList.offsetHeight + 'px' },
                    ]);
                });
                item.append(remove);
            }
            fileList.appendChild(item);
            if (event.isTrusted) window.snMotion?.play(item, [{opacity: .6, translate: '0 5px'}, {opacity: 1, translate: 'none'}]);
        });
    });

    form.addEventListener('reset', function (event) {
        window.setTimeout(function () {
            if (event.defaultPrevented) return;
            latitudeInput.value = '';
            longitudeInput.value = '';
            coordinateText.textContent = 'Belum dipilih';
            mapStatus.textContent = 'Peta berpusat di Sumatera Barat. Pilih titik lokasi kejadian.';
            if (marker && map) { map.removeLayer(marker); marker = null; }
            ++locationVersion;
            camera?.cancel();
            if (map) map.setView([-0.9471, 100.4172], 8, {animate: false});
            document.getElementById('event-type').value = 'Banjir';
            document.getElementById('damage-level').value = 'Sedang';
            document.querySelectorAll('#event-type-options button, #damage-options button').forEach(function (button) {
                const selected = button.dataset.value === (button.closest('#event-type-options') ? 'Banjir' : 'Sedang');
                button.setAttribute('aria-pressed', selected ? 'true' : 'false');
            });
            releasePreviews();
            fileStatus.textContent = 'Lampiran akan diunggah secara privat saat formulir dikirim.';
            fileStatus.classList.remove('text-red-700');
            descriptionCount.textContent = '0/3000';
        }, 0);
    });
});
</script>

</body>
</html>
