@extends('admin.layout')
@section('title','Data shelter') @section('top-title','Shelter')
@section('content')
<div class="page-heading"><div><h2>{{ $shelter->exists?'Edit shelter':'Tambah shelter' }}</h2><p>Shelter baru berstatus belum diverifikasi dan tidak dipublikasikan sebagai lokasi resmi.</p></div></div>
<form class="panel" method="post" action="{{ $shelter->exists?route('admin.shelters.update',$shelter):route('admin.shelters.store') }}">
@csrf @if($shelter->exists)@method('PUT')@endif
<div class="form-grid">
<div class="field"><label for="name">Nama shelter</label><input id="name" name="name" value="{{ old('name',$shelter->name) }}" required></div>
<div class="field"><label for="status">Kondisi</label><select id="status" name="status">@foreach(['unknown'=>'Belum diketahui','open'=>'Buka','closed'=>'Tutup'] as $v=>$label)<option value="{{ $v }}" @selected(old('status',$shelter->status)===$v)>{{ $label }}</option>@endforeach</select></div>
<div class="field span-2"><label for="address">Alamat</label><textarea id="address" name="address" required>{{ old('address',$shelter->address) }}</textarea></div>
<div class="field"><label for="latitude">Latitude</label><input id="latitude" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude',$shelter->latitude) }}"></div>
<div class="field"><label for="longitude">Longitude</label><input id="longitude" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude',$shelter->longitude) }}"></div>
<div class="field"><label for="capacity">Kapasitas total (orang)</label><input id="capacity" name="capacity" type="number" min="0" max="10000000" value="{{ old('capacity',$shelter->capacity) }}"></div>
@if (\App\Models\Shelter::managementAvailable())
    <div class="field">
        <label for="occupied">Jumlah penghuni saat ini</label>
        <input id="occupied" name="occupied" type="number" min="0" max="10000000" value="{{ old('occupied', $shelter->occupied) }}" aria-describedby="occupied-help">
        <small id="occupied-help" class="help">Kosongkan jika belum diketahui. Isi 0 jika tidak ada penghuni.</small>
        <output for="capacity occupied" id="remaining" class="help"></output>
    </div>
    <fieldset class="span-2">
        <legend>Fasilitas yang tersedia</legend>
        <input type="hidden" name="facilities_present" value="1">
        @php($selected = old('facilities_present') ? (array) old('facilities', []) : ($shelter->facilities ?? []))
        <div class="form-grid">
            @foreach (\App\Models\Shelter::FACILITIES as $facility)
                <label class="checkline">
                    <input type="checkbox" name="facilities[]" value="{{ $facility }}" @checked(in_array($facility, $selected, true))>
                    {{ $facility }}
                </label>
            @endforeach
        </div>
    </fieldset>
    @push('scripts')
        <script>
            (() => {
                const capacity = document.getElementById('capacity');
                const occupied = document.getElementById('occupied');
                const remaining = document.getElementById('remaining');
                function updateCapacity() {
                    const total = capacity.valueAsNumber;
                    const count = occupied.valueAsNumber;
                    const known = Number.isInteger(total) && total >= 0 && total <= 10000000;
                    capacity.required = occupied.value !== '';
                    occupied.max = known ? String(total) : '10000000';
                    remaining.value = known && Number.isInteger(count) && count >= 0 && count <= total
                        ? 'Sisa kapasitas: ' + (total - count) + ' orang'
                        : 'Sisa kapasitas belum diketahui';
                }
                capacity.addEventListener('input', updateCapacity);
                occupied.addEventListener('input', updateCapacity);
                updateCapacity();
            })();
        </script>
    @endpush
@else
    <p class="help">Pengelolaan penghuni dan fasilitas belum tersedia.</p>
@endif
<div class="field"><label for="source">Sumber verifikasi</label><input id="source" name="source" value="{{ old('source',$shelter->source) }}" required></div>
<div class="field span-2"><label for="source_url">URL sumber</label><input id="source_url" type="url" name="source_url" value="{{ old('source_url',$shelter->source_url) }}" placeholder="https://"></div>
</div><div class="form-actions"><button class="btn">Simpan</button><a class="btn btn-secondary" href="{{ route('admin.shelters.index') }}">Kembali</a></div></form>
@if($shelter->exists)
    @if($reviewRevision !== null)
        <form class="panel" method="post" action="{{ route('admin.shelters.verify',$shelter) }}">
            @csrf @method('PATCH')
            <input type="hidden" name="revision" value="{{ $reviewRevision }}">
            <p class="help">Verifikasi berlaku untuk data yang sudah disimpan.</p>
            <h3>Verifikasi shelter</h3>
            <div class="field">
                <label for="verified">Status verifikasi</label>
                <select id="verified" name="verified">
                    <option value="0">Belum diverifikasi</option>
                    @unless($shelter->isSimulation())
                        <option value="1" @selected($shelter->verified_at)>Terverifikasi</option>
                    @endunless
                </select>
            </div>
            @if($shelter->isSimulation())
                <p class="help">Lokasi simulasi tidak dapat diverifikasi sebagai shelter resmi.</p>
            @else
                <p class="help">Pilih terverifikasi hanya setelah memeriksa sumber, alamat, dan koordinat.</p>
            @endif
            <button class="btn btn-secondary" type="submit">Simpan verifikasi</button>
        </form>
    @else
        <p class="help">Muat ulang halaman untuk meninjau data tersimpan sebelum verifikasi.</p>
    @endif
@endif
@endsection
