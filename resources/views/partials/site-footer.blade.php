@php($footerContext = $footerContext ?? '')

<footer class="site-footer" aria-label="Footer SiagaNow">
    <div class="site-footer-inner">
        <div class="site-footer-brand">
            <a class="site-footer-wordmark" href="{{ route('home') }}" aria-label="SiagaNow — kembali ke beranda">
                <img src="{{ asset('images/siaganow-nature-emblem.png') }}" alt="">
                <span>
                    <strong>SiagaNow</strong>
                    <small>Siaga Bencana, Selamat Bersama</small>
                </span>
            </a>
            @if($footerContext !== '')
                <p class="site-footer-context">{{ $footerContext }}</p>
            @endif
            <p class="site-footer-note">Platform informasi kesiapsiagaan banjir dan tanah longsor untuk Sumatera Barat. Informasi risiko dan peringatan tetap merujuk pada kanal resmi.</p>
            <div class="site-footer-emergency" aria-label="Kontak darurat cepat">
                <span class="site-footer-emergency-label">Kontak Darurat Cepat</span>
                <div class="site-footer-emergency-pills">
                    <span class="site-footer-emergency-pill">Darurat Nasional <strong>112</strong></span>
                    <span class="site-footer-emergency-pill">BPBD Sumbar</span>
                </div>
            </div>
        </div>

        <nav class="site-footer-nav" aria-label="Layanan SiagaNow">
            <h2>Layanan</h2>
            <a href="{{ route('maps') }}">Peta dan evakuasi</a>
            <a href="{{ route('risk-check') }}">Cek risiko</a>
            <a href="{{ route('report') }}">Lapor kejadian</a>
            <a href="{{ route('notifications.index') }}">Pusat notifikasi</a>
        </nav>

        <nav class="site-footer-nav" aria-label="Informasi SiagaNow">
            <h2>Informasi</h2>
            <a href="{{ route('statistik-kejadian') }}">Statistik kejadian</a>
            <a href="{{ route('panduan-kesiapsiagaan') }}">Panduan kesiapsiagaan</a>
            <a href="{{ route('informasi-banjir') }}">Informasi banjir</a>
            <a href="{{ route('informasi-longsor') }}">Informasi tanah longsor</a>
        </nav>

        <nav class="site-footer-nav site-footer-nav--external" aria-label="Sumber resmi dan referensi">
            <h2>Sumber Resmi &amp; Referensi</h2>
            <a href="https://www.bmkg.go.id" target="_blank" rel="noopener noreferrer">
                <span>BMKG Indonesia</span>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>
            </a>
            <a href="https://www.bmkg.go.id/alerts/nowcast/id" target="_blank" rel="noopener noreferrer">
                <span>Peringatan Dini BMKG</span>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>
            </a>
            <a href="https://bnpb.go.id" target="_blank" rel="noopener noreferrer">
                <span>BNPB Indonesia</span>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>
            </a>
            <a href="https://bpbd.sumbarprov.go.id" target="_blank" rel="noopener noreferrer">
                <span>BPBD Sumatera Barat</span>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>
            </a>
        </nav>
    </div>

    <div class="site-footer-bottom">
        <span>© {{ now()->year }} SiagaNow · Kesiapsiagaan Banjir &amp; Tanah Longsor</span>
        <span>Untuk keadaan darurat, ikuti arahan petugas dan kanal resmi BMKG / BNPB / BPBD setempat.</span>
    </div>
</footer>
