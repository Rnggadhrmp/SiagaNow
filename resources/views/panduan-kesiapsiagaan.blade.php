@php($guide = app(\App\Services\ResidentGuides::class)->all()['topics']['siaga'])
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.favicons')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan Kesiapsiagaan | SiagaNow</title>
    <meta name="description" content="Panduan kesiapsiagaan menghadapi bencana banjir dan tanah longsor sebelum, saat, dan setelah kejadian.">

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
<body data-page="guide" class="min-h-screen">

@include('partials.topo-background')

@include('partials.site-navbar')

<main class="sn-subpage" aria-labelledby="page-title">

    <!-- Compact Operational Header Bar -->
    <section class="sn-op-header bento-card" data-reveal data-reveal-delay="0">
        <div class="sn-op-header-copy">
            <span class="sn-op-eyebrow">
                <span class="sn-sonar-dot sn-sonar-dot--emerald" aria-hidden="true"></span>
                Kesiapsiagaan Keluarga · Sumatera Barat
            </span>
            <h1 id="page-title">Panduan Kesiapsiagaan Bencana</h1>
            <p class="sn-op-sub">Persiapkan diri dan keluarga untuk menghadapi banjir maupun tanah longsor sebelum, saat, dan setelah kejadian darurat.</p>
        </div>
        <div class="sn-op-actions">
            <a class="sn-op-btn" href="{{ route('maps') }}">
                Lihat Peta Evakuasi <span aria-hidden="true">→</span>
            </a>
        </div>
    </section>

    <!-- 2x2 Balanced Bento Grid -->
    <section class="edu-grid-2" aria-label="Panduan sebelum, saat, setelah bencana dan checklist keluarga">

        <article class="edu-card bento-card" data-reveal data-reveal-delay="60">
            <div class="edu-card-head">
                <span class="edu-icon-well edu-icon-well--emerald" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4.5 6.25v5.25c0 4.85 3.2 8.95 7.5 10.5 4.3-1.55 7.5-5.65 7.5-10.5V6.25L12 3Z" fill="currentColor" fill-opacity="0.14"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <div>
                    <span class="edu-card-kicker">Fase 01 · Pra-Bencana</span>
                    <h2>{{ $guide['sections'][0]['title'] }}</h2>
                </div>
            </div>
            <ul class="edu-bullet-list">
                <li>{{ $guide['sections'][0]['items'][0] }}</li>
                <li>{{ $guide['sections'][0]['items'][1] }}</li>
                <li>{{ $guide['sections'][0]['items'][2] }}</li>
                <li>{{ $guide['sections'][0]['items'][3] }}</li>
                <li>{{ $guide['sections'][0]['items'][4] }}</li>
            </ul>
        </article>

        <article class="edu-card bento-card" data-reveal data-reveal-delay="100">
            <div class="edu-card-head">
                <span class="edu-icon-well edu-icon-well--warning" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" fill="currentColor" fill-opacity="0.16"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                </span>
                <div>
                    <span class="edu-card-kicker">Fase 02 · Tanggap Darurat</span>
                    <h2>{{ $guide['sections'][1]['title'] }}</h2>
                </div>
            </div>
            <ul class="edu-bullet-list">
                <li><strong>{{ Str::before($guide['sections'][1]['items'][0], ':') }}:</strong>{{ Str::after($guide['sections'][1]['items'][0], ':') }}</li>
                <li><strong>{{ Str::before($guide['sections'][1]['items'][1], ':') }}:</strong>{{ Str::after($guide['sections'][1]['items'][1], ':') }}</li>
                <li>{{ $guide['sections'][1]['items'][2] }}</li>
                <li>{{ $guide['sections'][1]['items'][3] }}</li>
                <li>{{ $guide['sections'][1]['items'][4] }}</li>
            </ul>
        </article>

        <article class="edu-card bento-card" data-reveal data-reveal-delay="140">
            <div class="edu-card-head">
                <span class="edu-icon-well edu-icon-well--teal" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-9.5Z" fill="currentColor" fill-opacity="0.14"/><path d="M9.5 21v-6.5h5V21"/></svg>
                </span>
                <div>
                    <span class="edu-card-kicker">Fase 03 · Pasca-Bencana</span>
                    <h2>{{ $guide['sections'][2]['title'] }}</h2>
                </div>
            </div>
            <ul class="edu-bullet-list">
                <li>{{ $guide['sections'][2]['items'][0] }}</li>
                <li>{{ $guide['sections'][2]['items'][1] }}</li>
                <li>{{ $guide['sections'][2]['items'][2] }}</li>
                <li>{{ $guide['sections'][2]['items'][3] }}</li>
                <li>{{ $guide['sections'][2]['items'][4] }}</li>
            </ul>
        </article>

        <!-- Interactive Checklist Keluarga -->
        <article class="edu-card bento-card" data-reveal data-reveal-delay="180" aria-labelledby="family-checklist-title">
            <div class="edu-card-head edu-card-head--between">
                <div class="edu-card-head-left">
                    <span class="edu-icon-well edu-icon-well--emerald" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    </span>
                    <div>
                        <span class="edu-card-kicker">Daftar Periksa Interaktif</span>
                        <h2 id="family-checklist-title">{{ $guide['sections'][3]['title'] }}</h2>
                    </div>
                </div>
                <span id="checklist-progress" class="guide-progress-badge" aria-live="polite">0 / 6 siap</span>
            </div>

            <ul class="guide-checklist" id="family-checklist">
                <li>
                    <label class="guide-check-row">
                        <input type="checkbox" data-checklist-item="bag">
                        <span class="guide-check-box" aria-hidden="true"></span>
                        <span class="guide-check-text">{{ $guide['sections'][3]['items'][0] }}</span>
                    </label>
                </li>
                <li>
                    <label class="guide-check-row">
                        <input type="checkbox" data-checklist-item="docs">
                        <span class="guide-check-box" aria-hidden="true"></span>
                        <span class="guide-check-text">{{ $guide['sections'][3]['items'][1] }}</span>
                    </label>
                </li>
                <li>
                    <label class="guide-check-row">
                        <input type="checkbox" data-checklist-item="assembly">
                        <span class="guide-check-box" aria-hidden="true"></span>
                        <span class="guide-check-text">{{ $guide['sections'][3]['items'][2] }}</span>
                    </label>
                </li>
                <li>
                    <label class="guide-check-row">
                        <input type="checkbox" data-checklist-item="contacts">
                        <span class="guide-check-box" aria-hidden="true"></span>
                        <span class="guide-check-text">{{ $guide['sections'][3]['items'][3] }}</span>
                    </label>
                </li>
                <li>
                    <label class="guide-check-row">
                        <input type="checkbox" data-checklist-item="routes">
                        <span class="guide-check-box" aria-hidden="true"></span>
                        <span class="guide-check-text">{{ $guide['sections'][3]['items'][4] }}</span>
                    </label>
                </li>
                <li>
                    <label class="guide-check-row">
                        <input type="checkbox" data-checklist-item="alerts">
                        <span class="guide-check-box" aria-hidden="true"></span>
                        <span class="guide-check-text">{{ $guide['sections'][3]['items'][5] }}</span>
                    </label>
                </li>
            </ul>
            <p class="guide-checklist-note">Status centang disimpan lokal di browser perangkat Anda untuk membantu persiapan keluarga.</p>
        </article>

    </section>

    <!-- Bottom Semantic Cards: Verified Emergency Contact + Disclaimer -->
    <div class="guide-bottom-grid">
        <aside class="guide-emergency-card bento-card" data-reveal data-reveal-delay="210" aria-labelledby="emergency-contact-title">
            <div class="edu-card-head">
                <span class="edu-icon-well edu-icon-well--emerald" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92Z" fill="currentColor" fill-opacity="0.14"/></svg>
                </span>
                <div>
                    <span class="edu-card-kicker">Layanan Darurat Resmi</span>
                    <h2 id="emergency-contact-title">Kontak darurat terverifikasi</h2>
                </div>
            </div>
            <p>Untuk keadaan darurat di Kota Padang, Pemerintah Kota menyediakan PCC 112 dengan panggilan gratis. Kontak ini khusus Kota Padang; jika berada di daerah lain, hubungi BPBD kabupaten/kota setempat.</p>
            <div class="guide-emergency-actions">
                <a class="sn-op-btn" href="tel:112">Telepon PCC 112 · Kota Padang</a>
                <a class="edu-hairline-link" href="https://sigap.padang.go.id/" target="_blank" rel="noopener noreferrer">Info resmi PCC 112 <span aria-hidden="true">↗</span></a>
            </div>
        </aside>

        <aside class="edu-safety-card bento-card" data-reveal data-reveal-delay="240">
            <span class="edu-icon-well edu-icon-well--warning" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" fill="currentColor" fill-opacity="0.16"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
            </span>
            <div>
                <span class="edu-safety-kicker">Penting</span>
                <p><strong>Penting:</strong> Panduan ini bersifat umum dan tidak menggantikan peringatan resmi atau arahan petugas. Kondisi di lapangan dapat berbeda; segera evakuasi jika ada ancaman langsung dan ikuti instruksi pihak berwenang.</p>
            </div>
        </aside>
    </div>

</main>

@include('partials.site-footer', ['footerContext' => 'Panduan Kesiapsiagaan Bencana'])

<script>
document.addEventListener('DOMContentLoaded', function () {
    var storageKey = @js(app(\App\Services\ResidentTraining::class)->read() ? 'siaganow.family-checklist.region.v1' : 'siaganow.family-checklist.v1');
    const scope = @js(request()->attributes->get('visitor_scope'));
    const checklistStorage = scope ? sessionStorage : localStorage;
    if (scope) storageKey += '.' + scope;
    var boxes = Array.from(document.querySelectorAll('#family-checklist input[type="checkbox"]'));
    var badge = document.getElementById('checklist-progress');
    if (!boxes.length) return;

    var saved = {};
    try {
        saved = JSON.parse(checklistStorage.getItem(storageKey) || '{}') || {};
    } catch (e) {
        saved = {};
    }

    function syncProgress(event) {
        var done = 0;
        var state = {};
        boxes.forEach(function (box) {
            var key = box.getAttribute('data-checklist-item');
            if (box.checked) done++;
            if (key) state[key] = box.checked;
            var row = box.closest('.guide-check-row');
            if (row) row.classList.toggle('is-checked', box.checked);
        });
        if (badge) {
            badge.textContent = done + ' / ' + boxes.length + ' siap';
            badge.style.setProperty('--completion', (100 * done / boxes.length) + '%');
            if (event) window.snMotion?.play(badge, [{scale: .98}, {scale: 1}]);
        }
        try {
            checklistStorage.setItem(storageKey, JSON.stringify(state));
        } catch (e) {}
    }

    boxes.forEach(function (box) {
        var key = box.getAttribute('data-checklist-item');
        if (key && (saved[key] === true || (scope && saved[key] === undefined && boxes.indexOf(box) < 2))) box.checked = true;
        box.addEventListener('change', syncProgress);
    });
    syncProgress();
});
</script>

</body>
</html>
