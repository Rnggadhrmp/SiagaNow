@extends('admin.layout')
@section('title','Cuaca BMKG') @section('top-title','Integrasi cuaca')
@section('content')
@php
    $provenanceLabels = ['actual' => 'Data aktual BMKG', 'simulation' => 'Data demonstrasi', 'unavailable' => 'Tidak tersedia'];
    $freshnessLabels = ['fresh' => 'Segar', 'stale' => 'Kedaluwarsa', 'unknown' => 'Tidak diketahui'];
    $completenessLabels = ['complete' => 'Lengkap', 'partial' => 'Parsial', 'unavailable' => 'Tidak tersedia'];
    $validityLabels = ['scheduled' => 'Terjadwal', 'within_period' => 'Dalam masa berlaku', 'expired' => 'Kedaluwarsa', 'unknown' => 'Tidak diketahui'];
    $utcFormat = 'd M Y H:i:s \U\T\C';
@endphp
<div class="page-heading"><div><h2>Cuaca dan peringatan BMKG</h2><p>Ringkasan prakiraan, cuplikan feed peringatan, dan riwayat yang tersimpan.</p></div></div>

<div class="panel">
    <h3>Status prakiraan saat ini</h3>
    <dl class="detail-grid">
        <dt>Jenis data</dt>
        <dd><span class="status {{ $forecast['data_type'] === 'actual' ? 'status-ok' : 'status-warn' }}">{{ $provenanceLabels[$forecast['data_type']] }}</span></dd>
        <dt>Sumber</dt><dd>{{ $forecast['source'] }}</dd>
        <dt>Wilayah</dt><dd>{{ $forecast['location'] ?: 'Tidak tersedia' }}</dd>
        <dt>Waktu analisis sumber</dt><dd>{{ $forecast['updated_at'] ?? 'Belum diketahui' }}</dd>
        <dt>Data diambil</dt><dd>{{ $forecast['fetched_at'] ?? 'Belum diketahui' }}</dd>
        <dt>Periode prakiraan</dt>
        <dd>
            @if($forecast['data_type'] === 'actual')
                {{ count($forecast['forecasts']) }} periode dapat digunakan
            @elseif($forecast['data_type'] === 'simulation')
                Periode contoh demonstrasi
            @else
                Tidak tersedia
            @endif
        </dd>
    </dl>
    <p class="help">{{ $forecast['message'] }} Timestamp prakiraan memakai offset zona waktu yang tercantum.</p>
</div>

<div class="panel">
    <h3>Cuplikan feed peringatan BMKG</h3>
    <dl class="detail-grid">
        <dt>Kesegaran cuplikan</dt><dd><span class="status {{ $snapshot['freshness'] === 'fresh' ? 'status-ok' : 'status-warn' }}">{{ $freshnessLabels[$snapshot['freshness']] }}</span></dd>
        <dt>Kelengkapan pembacaan feed</dt><dd><span class="status {{ $snapshot['completeness'] === 'complete' ? 'status-ok' : 'status-warn' }}">{{ $completenessLabels[$snapshot['completeness']] }}</span></dd>
        <dt>Feed diambil</dt><dd>{{ $snapshot['fetched_at']?->copy()->utc()->format($utcFormat) ?? 'Belum diketahui' }}</dd>
        <dt>Waktu penilaian halaman</dt><dd><time datetime="{{ $checkedAt->toIso8601String() }}">{{ $checkedAt->copy()->utc()->format($utcFormat) }}</time></dd>
    </dl>
    <p class="help">Kelengkapan menjelaskan hasil pembacaan feed. Status bahaya suatu lokasi memerlukan pemeriksaan lokasi.</p>
</div>

<div class="panel">
    <h3>Riwayat peringatan yang tersimpan</h3>
    <p class="help">Riwayat dapat memuat entri yang sudah hilang dari feed dan hanya menyimpan sebagian jenis peringatan. Masa berlaku asal saja tidak mengonfirmasi keberadaan entri di feed terkini. Waktu pada tabel ditampilkan dalam UTC.</p>
    @if($warnings === null)
        <div class="empty"><strong>Riwayat peringatan tidak tersedia</strong></div>
    @elseif($warnings->isEmpty())
        <div class="empty"><strong>Belum ada peringatan tersimpan</strong></div>
    @else
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th scope="col">Judul</th><th scope="col">Area</th><th scope="col">Waktu efektif</th><th scope="col">Waktu kedaluwarsa</th><th scope="col">Status periode</th><th scope="col">Sumber</th><th scope="col">Terakhir diambil</th></tr></thead>
                <tbody>
                    @foreach($warnings as $warning)
                        <tr>
                            <td>{{ $warning['title'] }}</td>
                            <td>{{ $warning['area'] ?? '—' }}</td>
                            @foreach(['effective_at', 'expires_at'] as $field)
                                <td>@if($warning[$field])<time datetime="{{ $warning[$field]->format(DATE_ATOM) }}">{{ $warning[$field]->format($utcFormat) }}</time>@else — @endif</td>
                            @endforeach
                            <td>{{ $validityLabels[$warning['status']] }}</td>
                            <td>{{ $warning['source'] ?? '—' }}</td>
                            <td>{{ $warning['fetched_at']?->format($utcFormat) ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination',['items'=>$warnings])
    @endif
</div>
@endsection
