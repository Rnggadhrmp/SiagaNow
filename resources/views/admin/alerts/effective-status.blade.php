@php
    $effective = $alert->effectiveStatus($evaluatedAt);
    [$label, $reason] = match ($effective) {
        'draft' => ['Draf', 'Aktifkan peringatan setelah sumber diverifikasi.'],
        'closed' => ['Ditutup', 'Peringatan ditutup dan tidak memenuhi syarat feed publik.'],
        'simulation' => ['Simulasi', 'Data simulasi tidak memenuhi syarat untuk feed aktual.'],
        'unknown_provenance' => ['Provenance belum jelas', 'Periksa apakah data ini aktual atau simulasi.'],
        'unverified' => ['Perlu verifikasi', 'Tinjau dan verifikasi revisi tersimpan. Edit material membatalkan verifikasi sebelumnya.'],
        'invalid_period' => ['Masa berlaku tidak valid', 'Periksa waktu mulai dan berakhir. Waktu berakhir mendahului waktu mulai.'],
        'scheduled' => ['Terjadwal', 'Peringatan belum mencapai waktu mulai.'],
        'expired' => ['Kedaluwarsa', 'Masa berlaku telah berakhir. Tinjau sumber sebelum memperbarui masa berlaku.'],
        'effective' => ['Efektif', 'Memenuhi syarat feed publik.'],
        default => ['Status tidak dikenal', 'Periksa status tersimpan sebelum publikasi.'],
    };
@endphp
<div data-effective-status="{{ $effective }}">
    <strong>{{ $label }}</strong>
    <p class="help">{{ $reason }}</p>
    @if($alert->is_simulation && $effective !== 'simulation')
        <p class="help">Data simulasi</p>
    @endif
    <p class="help">Mulai: {{ $alert->starts_at?->format('Y-m-d H:i:s T') ?? 'Tanpa batas mulai' }}</p>
    <p class="help">Berakhir: {{ $alert->expires_at?->format('Y-m-d H:i:s T') ?? 'Tanpa batas akhir' }}</p>
</div>
