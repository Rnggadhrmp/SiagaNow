@extends('admin.layout') @section('title','Shelter') @section('top-title','Shelter')
@section('content')
<div class="page-heading">
    <div>
        <h2>Manajemen shelter</h2>
        <p>Hanya shelter dengan alamat, koordinat, dan sumber yang diverifikasi ditampilkan sebagai shelter resmi.</p>
    </div>
    <a class="btn" href="{{ route('admin.shelters.create') }}">Tambah shelter</a>
</div>
@include('admin.partials.simple-index', [
    'indexRoute' => 'admin.shelters.index',
    'items' => $shelters,
    'columns' => ['Nama', 'Alamat', 'Koordinat', 'Kapasitas', 'Penghuni', 'Sisa', 'Status', 'Verifikasi', 'Diperbarui (WIB)'],
    'keys' => ['name', 'address', 'coordinates', 'capacity', 'occupied', 'remaining', 'status', 'verified_at', 'updated_at'],
    'editRoute' => 'admin.shelters.edit',
    'cell' => function ($item, $key) {
        if ($key === 'coordinates') return e(($item->latitude ?? '—').', '.($item->longitude ?? '—'));
        if ($key === 'updated_at') return e($item->updated_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '—');
        if ($key === 'status') return ['open' => 'Buka', 'closed' => 'Tutup'][$item->status] ?? 'Belum diketahui';
        if ($key === 'verified_at') {
            if ($item->isSimulation()) return '<span class="status status-warn">Simulasi</span>';
            return $item->verified_at ? '<span class="status status-ok">Terverifikasi</span>' : '<span class="status status-warn">Belum diverifikasi</span>';
        }
        return e(\Illuminate\Support\Str::limit((string) ($item->{$key} ?? '—'), 55));
    },
])
@endsection
