@extends('admin.layout')
@section('title','Dashboard') @section('top-title','Ringkasan operasional')
@push('head')
    <link rel="stylesheet" href="{{ asset('css/siaganow-admin-dashboard.css') }}">
@endpush
@section('content')
<div class="admin-dashboard-pilot">
<div class="page-heading">
    <div>
        <p class="dashboard-eyebrow">Pusat Operasional &amp; Pemantauan</p>
        <h2>Dashboard operasional</h2>
        <p>Pantau laporan warga, peringatan publik, dan kesiapan layanan SiagaNow.</p>
    </div>
    <span class="dashboard-mode-chip"><span class="dashboard-mode-dot" aria-hidden="true"></span>Pemantauan &amp; Verifikasi</span>
</div>
<section aria-labelledby="summary-title">
    <h2 class="admin-section-title" id="summary-title">Ringkasan data</h2>
    <div class="stats-grid">
    @foreach([
        'users' => ['Total akun pengguna', 'Termasuk akun nonaktif', 'slate'],
        'reports' => ['Total laporan warga', 'Semua status laporan', 'teal'],
        'pendingReports' => ['Menunggu tindak lanjut', 'Laporan baru, tertunda, atau sedang ditinjau', 'warn'],
        'verifiedShelters' => ['Shelter terverifikasi', 'Semua status operasional', 'emerald'],
        'news' => ['Total artikel berita', 'Termasuk draf dan simulasi', 'slate'],
        'activeAlerts' => ['Peringatan efektif di feed publik', 'Terverifikasi dan dalam masa berlaku', 'emerald'],
    ] as $key => [$label, $note, $tone])
        <div @class([
            'stat',
            'stat--follow-up' => $key === 'pendingReports',
            'stat--alerts' => $key === 'activeAlerts',
            'stat--shelters' => $key === 'verifiedShelters',
        ])>
            <div class="stat-head">
                <span class="stat-label">{{ $label }}</span>
                <span class="stat-icon stat-icon--{{ $tone }}" aria-hidden="true">
                    @switch($key)
                        @case('users')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="3.5"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.5a3.5 3.5 0 0 1 0 7"/></svg>
                            @break
                        @case('reports')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h5"/></svg>
                            @break
                        @case('pendingReports')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v4.5l3 2"/></svg>
                            @break
                        @case('verifiedShelters')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5.5 9.5V20h13V9.5"/><path d="M9.5 20v-6h5v6"/></svg>
                            @break
                        @case('news')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v12a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-7h4"/><path d="M10 8h6"/><path d="M10 12h6"/></svg>
                            @break
                        @case('activeAlerts')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4.5 6.25v5.25c0 4.85 3.2 8.95 7.5 10.5 4.3-1.55 7.5-5.65 7.5-10.5V6.25L12 3Z"/><path d="M12 8.5v4"/><path d="M12 15.75h.01"/></svg>
                            @break
                    @endswitch
                </span>
            </div>
            <div class="stat-value-row">
                @if($stats[$key] === null)
                    <strong class="stat-value"><span class="status status-warn">Tidak tersedia</span></strong>
                @else
                    <strong class="stat-value">{{ number_format($stats[$key]) }}</strong>
                @endif
                @if($key === 'pendingReports' && $stats[$key] !== null && $stats[$key] > 0)
                    <span class="status status-warn">Prioritas</span>
                @endif
            </div>
            <span class="stat-note">{{ $note }}</span>
        </div>
    @endforeach
    </div>
</section>
@if ($aiSummary !== null)
@php
    $aiStatusLabels = [
        'not_configured' => 'Belum dikonfigurasi',
        'waiting' => 'Menunggu data',
        'stale' => 'Data kedaluwarsa',
        'receiving' => 'Menerima observasi',
        'unavailable' => 'Tidak tersedia',
    ];
    $aiServiceStatus = $aiSummary['service_status'];
    $observation = $aiSummary['latest_observation'];
@endphp
<div class="admin-dashboard-grid">
<section class="panel" aria-labelledby="ai-overview">
    <h2 id="ai-overview">Pemantauan AI Flood Detection</h2>
    <dl class="detail-grid">
        <dt>Status layanan AI</dt>
        <dd><span class="status {{ $aiServiceStatus === 'receiving' ? 'status-ok' : 'status-warn' }}">{{ $aiStatusLabels[$aiServiceStatus] ?? 'Unknown' }}</span> — {{ $aiSummary['message'] }}</dd>
        <dt>Status observasi terbaru</dt>
        <dd>
            {{ strtoupper($aiSummary['status']) }}
            @if($observation)
                @if($observation['is_simulation']) · SIMULASI @endif
                @if($observation['confidence'] !== null) · confidence observasi {{ number_format($observation['confidence'] * 100, 1) }}% @endif
            @endif
        </dd>
        <dt>Sumber kamera terdaftar</dt><dd>{{ $aiCameraCount ?? 'Tidak tersedia' }}</dd>
        <dt>Observasi terakhir</dt>
        <dd>
            @if($aiServiceStatus === 'unavailable')
                Data observasi tidak tersedia
            @elseif($aiSummary['updated_at'])
                {{ \Illuminate\Support\Carbon::parse($aiSummary['updated_at'])->format('d M Y H:i') }}
            @else
                Belum ada hasil observasi
            @endif
        </dd>
    </dl>
    <p class="help">Hasil model bukan peringatan resmi BMKG/BPBD. Data kedaluwarsa atau tidak tersedia ditampilkan sebagai Unknown.</p>
</section>
@endif
@php
    $shortcuts = [
        ['reports.manage', 'admin.reports.index', 'Tinjau laporan warga'],
        ['alerts.manage', 'admin.alerts.index', 'Kelola peringatan'],
        ['alerts.manage', 'admin.weather', 'Periksa cuaca BMKG'],
        ['ai.manage', 'admin.ai.index', 'Buka pemantauan AI'],
        ['shelters.manage', 'admin.shelters.index', 'Kelola shelter'],
    ];
    $availableShortcuts = collect($shortcuts)->filter(fn ($shortcut) => auth()->user()->hasAdminPermission($shortcut[0]));
@endphp
@if ($availableShortcuts->isNotEmpty())
    <section class="panel" aria-labelledby="admin-shortcuts">
        <h2 id="admin-shortcuts">Akses cepat</h2>
        <div class="admin-module-list">
            @foreach ($availableShortcuts as [, $routeName, $label])
                <a class="admin-module-link" href="{{ route($routeName) }}">{{ $label }} <span aria-hidden="true">→</span></a>
            @endforeach
        </div>
    </section>
@endif
</div>
<section class="panel" aria-labelledby="recent-activity">
    <h2 id="recent-activity">Aktivitas admin terbaru</h2>
    @if($recentActivity === null)
        <div class="empty"><strong>Aktivitas admin tidak tersedia</strong></div>
    @elseif($recentActivity->isEmpty())
        <div class="empty"><strong>Belum ada aktivitas admin</strong>Aktivitas akan tercatat setelah admin melakukan perubahan.</div>
    @else
        <div class="table-wrap" role="region" aria-labelledby="recent-activity" tabindex="0">
            <table class="data-table">
                <thead><tr><th>Waktu</th><th>Pelaku</th><th>Tindakan</th><th>Ringkasan</th></tr></thead>
                <tbody>
                    @foreach($recentActivity as $activity)
                        <tr>
                            <td>{{ $activity->created_at?->format('d M Y H:i') }}</td>
                            <td class="cell-title">{{ $activity->actor?->name ?? 'Akun tidak tersedia' }}</td>
                            <td><span class="audit-action-tag">{{ $activity->action }}</span></td>
                            <td>{{ $activity->summary }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
</div>
@endsection
