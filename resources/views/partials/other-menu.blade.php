{{-- Mega menu Other SiagaNow. Letakkan di resources/views/partials/other-menu.blade.php --}}
<style>
    .sn-other-wrap{position:relative;display:inline-flex;align-items:center}
    .sn-other-trigger{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:10px 13px;border:1px solid #d6e9df;border-radius:13px;background:#fff;color:#075b49;font-size:14px;font-weight:750;white-space:nowrap;cursor:pointer;transition:.18s}
    .sn-other-trigger:hover,.sn-other-trigger[aria-expanded="true"]{background:#075b49;color:#fff}
    .sn-other-trigger svg{flex:none}
    .sn-other-panel{position:absolute;z-index:1000;top:calc(100% + 10px);right:0;width:min(760px,calc(100vw - 32px));padding:16px;background:var(--sn-paper);border:1px solid var(--sn-line);border-radius:14px;box-shadow:0 10px 28px rgba(4,55,43,.12);color:#173d34}
    .sn-other-panel[hidden]{display:none}
    .sn-other-heading{margin:0 0 14px;font-size:12px;font-weight:900;letter-spacing:.14em;text-transform:uppercase;color:#07805f}
    .sn-other-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    .sn-other-item{display:flex;gap:12px;align-items:flex-start;min-width:0;padding:13px;border:1px solid var(--sn-line,#d1e5da);border-radius:10px;text-decoration:none;color:#173d34;background:#f8fcf9;transition:background-color .18s,border-color .18s,transform .18s}
    .sn-other-item:hover{background:#eaf8f0;transform:translateY(-1px)}
    .sn-other-item:focus-visible,.sn-other-trigger:focus-visible{outline:3px solid #f0b429;outline-offset:3px}
    .sn-other-icon{display:grid;place-items:center;flex:none;width:34px;height:34px;border-radius:9px;background:#e2f5eb;color:#08745a}
    .sn-other-title{display:block;font-size:14px;font-weight:850;line-height:1.35;color:#075b49}
    .sn-other-desc{display:block;margin-top:4px;font-size:12px;line-height:1.45;color:var(--sn-muted)}
    .sn-other-tag{display:inline-block;margin-top:5px;padding:2px 7px;border-radius:999px;background:#fff3d8;color:#8a5a08;font-size:10px;font-weight:800}
    @media(max-width:760px){
      .sn-other-wrap{position:static}
      .sn-other-panel{position:absolute;top:calc(100% + 8px);left:12px;right:12px;width:auto;max-height:75vh;overflow:auto;padding:14px}
      .sn-other-grid{gap:8px}
      .sn-other-item{padding:11px}
    }
</style>

<div class="sn-other-wrap" data-sn-other>
    <button class="sn-other-trigger" type="button" aria-expanded="false" aria-controls="sn-other-panel" data-sn-other-trigger>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 3 7.5 12 12l9-4.5L12 3Z"/><path d="M3 12l9 4.5 9-4.5"/><path d="M3 16.5 12 21l9-4.5"/></svg>
        Kesiapsiagaan
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" data-sn-chevron><path d="m6 9 6 6 6-6"/></svg>
    </button>

    <div class="sn-other-panel" id="sn-other-panel" data-sn-other-panel hidden>
        <p class="sn-other-heading">Informasi & Kesiapsiagaan Bencana</p>
        <div class="sn-other-grid">
            @if (auth()->check() && Route::has('family.index'))
                <a class="sn-other-item" href="{{ route('family.index') }}"><strong>Keluarga Siaga</strong></a>
                <a class="sn-other-item" href="{{ route('emergency.index') }}"><strong>Darurat</strong></a>
            @endif
            <a href="{{ route('informasi-banjir') }}" class="sn-other-item {{ request()->routeIs('informasi-banjir') ? 'is-current' : '' }}" @if(request()->routeIs('informasi-banjir')) aria-current="page" @endif>
                <span class="sn-other-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 15.5c2 0 2.5-1.5 4.75-1.5s2.75 1.5 4.75 1.5 2.75-1.5 4.75-1.5 2.75 1.5 4.75 1.5"/><path d="M2.5 20c2 0 2.5-1.5 4.75-1.5s2.75 1.5 4.75 1.5 2.75-1.5 4.75-1.5 2.75 1.5 4.75 1.5"/><path d="M12 3.5c-2.5 3-4.5 5.25-4.5 7.25a4.5 4.5 0 0 0 9 0c0-2-2-4.25-4.5-7.25Z"/></svg>
                </span>

                <span>
                    <span class="sn-other-title">Informasi Bencana Banjir</span>
                    <span class="sn-other-desc">
                        Informasi penyebab, dampak, tanda bahaya, dan langkah kesiapsiagaan banjir.
                    </span>
                    <span class="sn-other-tag">Lihat Informasi</span>
                </span>
            </a>

            <a href="{{ route('informasi-longsor') }}" class="sn-other-item {{ request()->routeIs('informasi-longsor') ? 'is-current' : '' }}" @if(request()->routeIs('informasi-longsor')) aria-current="page" @endif>
                <span class="sn-other-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 19 6.5-11 4.5 7 2.5-3.5L21 19H3Z"/><path d="M15.5 6.5h4.5v4.5"/></svg></span>
                <span><span class="sn-other-title">Informasi Tanah Longsor</span><span class="sn-other-desc">Informasi tanda awal, faktor risiko, dan tindakan saat terjadi longsor.</span><span class="sn-other-tag">Lihat Informasi</span></span>
            </a>
            <a href="{{ route('statistik-kejadian') }}" class="sn-other-item {{ request()->routeIs('statistik-kejadian') ? 'is-current' : '' }}" @if(request()->routeIs('statistik-kejadian')) aria-current="page" @endif>
                <span class="sn-other-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.5 20.5h17"/><path d="M7 16.5v-4.5"/><path d="M12 16.5V6.5"/><path d="M17 16.5v-7.5"/></svg></span>
                <span><span class="sn-other-title">Statistik Kejadian</span><span class="sn-other-desc">Pantau jumlah kejadian, wilayah terdampak, dan perkembangan bencana di Sumatera Barat.</span><span class="sn-other-tag">Lihat Statistik</span></span>
            </a>
            <a href="{{ route('panduan-kesiapsiagaan') }}" class="sn-other-item {{ request()->routeIs('panduan-kesiapsiagaan') ? 'is-current' : '' }}" @if(request()->routeIs('panduan-kesiapsiagaan')) aria-current="page" @endif>
                <span class="sn-other-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v18H6.5A2.5 2.5 0 0 1 4 18.5v-13Z"/><path d="M8.5 8h7"/><path d="M8.5 12h7"/><path d="M8.5 16h4.5"/></svg></span>
                <span><span class="sn-other-title">Panduan Kesiapsiagaan</span><span class="sn-other-desc">Langkah persiapan sebelum, saat, dan setelah bencana.</span><span class="sn-other-tag">Lihat Panduan</span></span>
            </a>
        </div>
    </div>
</div>

<script>
(function () {
    const root = document.currentScript && document.currentScript.previousElementSibling;
    const wrap = root && root.matches('[data-sn-other]') ? root : document.querySelector('[data-sn-other]');
    if (!wrap || wrap.dataset.snInitialized === 'true') return;
    wrap.dataset.snInitialized = 'true';
    const trigger = wrap.querySelector('[data-sn-other-trigger]');
    const panel = wrap.querySelector('[data-sn-other-panel]');
    // Inert takes effect immediately, including during the CSS exit.
    function closeMenu() {
        panel.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        panel.inert = true;
    }
    trigger.addEventListener('click', function () {
        const open = trigger.getAttribute('aria-expanded') !== 'true';
        panel.hidden = !open;
        trigger.setAttribute('aria-expanded', String(open));
        panel.inert = !open;
    });
    wrap.addEventListener('focusout', function (event) {
        if (event.relatedTarget && !wrap.contains(event.relatedTarget)) closeMenu();
    });
    document.addEventListener('click', function (event) {
        if (!wrap.contains(event.target)) closeMenu();
    });
    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape' || event.defaultPrevented) return;
        if (trigger.getAttribute('aria-expanded') !== 'true') return;
        closeMenu();
        trigger.focus();
    });
    panel.addEventListener('click', function (event) {
        if (event.target.closest('a')) closeMenu();
    });
})();
</script>
