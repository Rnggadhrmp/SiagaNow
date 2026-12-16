@extends('admin.layout')
@section('title', 'AI Flood Monitoring')
@section('top-title', 'AI Flood Monitoring')
@section('content')
<div class="page-heading"><div><h2>AI Flood Monitoring</h2><p>Real-Time Webcam Flood Detection Simulation</p></div><span class="status status-warn">SIMULATION MODE</span></div>
<p class="help">AI FLOOD MONITORING — WEBCAM SIMULATION · Bukan peringatan resmi BPBD. Peringatan simulasi diproses otomatis oleh server.</p>
<div id="webcam-monitor" data-service="{{ $serviceUrl }}" data-feed="{{ route('admin.ai.webcam.data') }}" data-session="{{ route('admin.ai.webcam.session') }}" data-stop="{{ route('admin.ai.webcam.stop') }}" data-csrf="{{ csrf_token() }}">
<div class="webcam-grid">
    <section class="panel"><h3>Laptop Webcam Simulation</h3>
        <div class="video-wrap"><video id="webcam-video" autoplay muted playsinline aria-label="Preview kamera laptop"></video><canvas id="detection-overlay" width="640" height="480" aria-label="Overlay hasil deteksi YOLO"></canvas><span id="camera-state" class="status">Disconnected</span></div>
        <div class="field"><label for="camera-device">Perangkat kamera</label><select id="camera-device"><option value="">Kamera default</option></select></div>
        <div class="form-actions"><button class="btn" id="start-monitor">Mulai Monitoring</button><button class="btn btn-secondary" id="stop-monitor" disabled>Hentikan Monitoring</button></div>
        <p id="camera-message" role="status">Gunakan HTTPS atau localhost. Kamera dan objek ukur harus tetap pada posisi kalibrasi.</p>
        <p class="help">Inference: <b id="inference-state">Stopped</b> · Frame terakhir: <span id="last-frame">—</span><br>Frekuensi: <span id="frame-rate">—</span> · Latensi: <span id="latency">—</span></p>
    </section>
    <section class="panel"><h3>CURRENT WATER LEVEL</h3><div class="water-reading"><span id="water-level">—</span> <small>CM</small></div>
        <p id="alert-status" class="status">UNKNOWN</p><p id="observation-info">Menunggu observasi valid.</p>
        <dl class="detail-grid"><dt>Waspada (simulasi)</dt><dd>{{ $settings['warning_cm'] ?? 'Belum dikonfigurasi' }} cm</dd><dt>Siaga (simulasi)</dt><dd>{{ $settings['danger_cm'] ?? 'Belum dikonfigurasi' }} cm</dd>
        <dt>Kalibrasi</dt><dd>{{ $settings['calibration']['id'] ?? 'Belum dikonfigurasi' }}</dd><dt>Referensi pixel</dt><dd>{{ $settings['calibration']['bottom_y'] ?? '—' }} → {{ $settings['calibration']['top_y'] ?? '—' }}</dd><dt>Rentang</dt><dd>{{ $settings['calibration']['min_cm'] ?? '—' }}–{{ $settings['calibration']['max_cm'] ?? '—' }} cm</dd></dl>
        <p class="help">Konfigurasi hanya-baca. Perubahan memerlukan kalibrasi ulang pada kamera tetap. Angka adalah estimasi simulasi, bukan pengukuran tersertifikasi.</p>
    </section>
</div>
<section class="panel"><h3>Water Level Chart · observasi aktual</h3><canvas id="water-chart" width="1000" height="220" aria-label="Grafik ketinggian air historis dalam cm" role="img"></canvas><p class="help">Waktu bergerak dari kiri ke kanan; celah berarti pengukuran tidak valid. Data numerik tersedia dalam tabel berikut.</p></section>
<section class="panel"><h3>Detection History</h3><div class="table-wrap"><table class="data-table"><thead><tr><th>Waktu</th><th>Kamera</th><th>Air (cm)</th><th>Confidence</th><th>Status</th><th>Model</th></tr></thead><tbody id="detection-history"></tbody></table></div></section>
<section class="panel"><h3>Alert History · SIMULASI</h3><div class="table-wrap"><table class="data-table"><thead><tr><th>Waktu</th><th>Tingkat</th><th>Lokasi</th><th>Air (cm)</th><th>Pengiriman</th></tr></thead><tbody id="alert-history"></tbody></table></div><p class="help">accepted_by_fcm berarti FCM menerima pesan, bukan jumlah perangkat yang menerima. delivery_unknown tidak diulang otomatis untuk menghindari duplikasi.</p></section>
<section class="panel"><h3>System Health</h3><p id="system-health" role="status">Memeriksa Laravel dan database…</p><p>YOLO: <span id="yolo-health">Memeriksa…</span></p></section>
</div>
@endsection
@push('head')
<style>.webcam-grid{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);gap:var(--space-4)}.video-wrap{position:relative;background:#0B1915;border:1px solid var(--line);aspect-ratio:4/3;border-radius:10px;overflow:hidden;margin-bottom:15px}.video-wrap video,.video-wrap canvas{position:absolute;inset:0;width:100%;height:100%}.video-wrap video{object-fit:cover}.video-wrap canvas{pointer-events:none}.video-wrap .status{position:absolute;left:12px;bottom:12px;background:rgba(8,16,13,.84);color:#ECFDF5;border-color:rgba(52,211,153,.32);backdrop-filter:blur(6px)}.water-reading{font-size:clamp(42px,6vw,64px);font-weight:800;font-variant-numeric:tabular-nums;color:var(--green);margin:18px 0;line-height:1.05}.water-reading small{font-size:20px;font-weight:700;color:var(--muted)}#water-chart{display:block;width:100%;max-width:100%;height:220px;padding:8px;border:1px solid var(--line);border-radius:8px;background:var(--surface-elevated)}[data-theme="dark"] #water-chart{filter:brightness(2.15) saturate(1.35)}.btn:disabled{opacity:.5;cursor:not-allowed}@media(max-width:1100px){.webcam-grid{grid-template-columns:1fr}}</style>
@endpush
@push('scripts')<script src="{{ asset('js/flood-webcam.js') }}" defer></script>@endpush
