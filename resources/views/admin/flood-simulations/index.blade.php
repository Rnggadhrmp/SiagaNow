@extends('admin.layout')
@section('title', 'Simulasi Peringatan Bencana')
@section('top-title', 'Simulasi Peringatan Bencana')
@section('content')
<div class="page-heading"><div><h2>Simulasi Peringatan Bencana</h2><p>Pesan skenario tidak mengubah status kejadian aktual.</p></div></div>
<div class="panel">
    <h3>Kirim simulasi banjir</h3>
    <p class="help">Pesan hanya dikirim ke kanal skenario. <strong>{{ $fcmStatus === 'not_configured' ? 'Pengiriman belum tersedia.' : 'Pengiriman belum diverifikasi.' }}</strong></p>
    <form method="post" action="{{ route('admin.flood-simulations.store') }}" id="simulation-form">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
        <div class="form-grid">
            <div class="field"><label for="status">Status simulasi</label><select id="status" name="status" required><option value="normal" @selected(old('status') === 'normal')>NORMAL</option><option value="warning" @selected(old('status', 'warning') === 'warning')>WASPADA</option><option value="danger" @selected(old('status') === 'danger')>SIAGA</option></select></div>
            <div class="field"><label for="location">Lokasi simulasi</label><input id="location" name="location" value="{{ old('location') }}" maxlength="180" required></div>
            <div class="field"><label for="water_level_cm">Ketinggian air (cm)</label><input id="water_level_cm" name="water_level_cm" type="number" min="0" max="10000" step="0.1" value="{{ old('water_level_cm') }}" required></div>
            <div class="field"><label for="message">Pesan tambahan (opsional)</label><textarea id="message" name="message" maxlength="500">{{ old('message') }}</textarea></div>
        </div>
        <div class="sim-preview-panel"><h3>Pratinjau notifikasi</h3><p id="notification-preview">Skenario SiagaNow · WASPADA</p></div>
        <div class="form-actions"><button class="btn" type="submit">Kirim Simulasi</button></div>
    </form>
</div>
<div class="panel"><h3>Riwayat simulasi manual</h3><div class="table-wrap"><table class="data-table"><thead><tr><th>Waktu</th><th>Status</th><th>Lokasi</th><th>Air (cm)</th><th>Sumber</th><th>Pengiriman</th></tr></thead><tbody>
@forelse($events as $event)
@php($display = \App\Services\FloodNotificationProvenance::displayFields($event))
<tr><td>{{ $event->observed_at?->format('d/m/Y H:i:s') }}</td><td><span @class(['status', 'status-danger' => $event->status === 'danger', 'status-warn' => $event->status === 'warning', 'status-ok' => $event->status === 'normal'])>{{ strtoupper(['normal'=>'NORMAL','warning'=>'WASPADA','danger'=>'SIAGA'][$event->status] ?? $event->status) }}</span></td><td class="cell-title">{{ $display['location'] }}@if($display['message'])<br><span class="muted">{{ $display['message'] }}</span>@endif</td><td>{{ $event->water_level_cm }}</td><td>Skenario SiagaNow · Admin</td><td>{{ $event->delivery_status }}@if($event->error_code)<br><span class="muted">{{ $event->error_code }}</span>@endif</td></tr>
@empty
<tr><td colspan="6" class="empty">Belum ada simulasi manual.</td></tr>
@endforelse
</tbody></table></div><p class="help">Penerimaan oleh layanan pengiriman belum memastikan pesan sudah tampil di perangkat.</p></div>
@endsection
@push('scripts')
<script>
(()=>{const form=document.getElementById('simulation-form'),status=document.getElementById('status'),location=document.getElementById('location'),level=document.getElementById('water_level_cm'),message=document.getElementById('message'),preview=document.getElementById('notification-preview');const labels={normal:'NORMAL',warning:'WASPADA',danger:'SIAGA'};const update=()=>{preview.textContent=`Skenario SiagaNow · ${labels[status.value]} · ${location.value||'Lokasi'} · ${level.value||'—'} cm${message.value?` · ${message.value}`:''}`};form.addEventListener('input',update);form.addEventListener('change',update);form.addEventListener('submit',e=>{if(!window.confirm(`Kirim notifikasi ${labels[status.value]} ke kanal skenario?`))e.preventDefault()});update()})();
</script>
@endpush
