<!doctype html>
<html lang="id">
<head>
    @include('partials.favicons')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $emergency ? 'Darurat' : 'Keluarga Siaga' }} · SiagaNow</title>
    <script>try { document.documentElement.dataset.theme = localStorage.getItem('siaganow-theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'); } catch {}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="/css/siaganow-design.css">
    <link rel="stylesheet" href="/css/visitor.css">
    <script src="/js/visitor.js" defer></script>
</head>
<body data-page="family">
@include('partials.topo-background')
@include('partials.site-navbar')
<main class="sn-family-page">
    @if ($emergency)
        <h1>Darurat</h1>
        <section>
            <h2>Layanan resmi</h2>
            @foreach (['112' => 'Pusat Panggilan Darurat Kota Padang', '115' => 'Pencarian dan pertolongan', '110' => 'Polri', '119' => 'Layanan medis'] as $number => $label)
                <details><summary>{{ $number }} · {{ $label }}</summary>
                    @if(request()->attributes->has('visitor_scope'))
                        <p>Latihan panggilan {{ $number }}. Tidak ada panggilan keluar.</p>
                    @else
                        <a href="tel:{{ $number }}">Buka telepon</a>
                    @endif
                </details>
            @endforeach
        </section>
        <section><h2>Rencana darurat keluarga</h2>
            <a href="{{ route('family.index') }}">Periksa titik kumpul dan status keluarga</a>
            <p><a href="{{ route('panduan-kesiapsiagaan') }}">Buka daftar periksa dan panduan evakuasi</a></p>
        </section>
    @else
        <h1>Keluarga Siaga</h1>
        @forelse($groups as $group)
            <section>
                <h2>{{ $group['name'] }}</h2>
                <p>Titik kumpul · {{ $group['meeting_point']['name'] ?? 'Belum ditentukan' }}</p>
                @foreach($group['participants'] as $person)
                    <details>
                        <summary>{{ $person['name'] }} · {{ ['safe'=>'Aman','unsafe'=>'Butuh bantuan','unknown'=>'Belum diketahui'][$person['safety_status'] ?? ''] ?? 'Belum ada kabar' }}</summary>
                        <p>{{ $person['relation'] }} · {{ $person['message'] ?? 'Belum ada pesan' }}</p>
                        @if(!empty($person['confirmed_at']))<time>{{ \Illuminate\Support\Carbon::parse($person['confirmed_at'])->setTimezone('Asia/Jakarta')->format('d/m H:i') }} WIB</time>@endif
                        @if(!$person['is_self'] && request()->attributes->has('visitor_scope'))
                            <details><summary>Hubungi anggota</summary>Latihan komunikasi. Tidak ada pesan atau panggilan yang dikirim.</details>
                        @endif
                    </details>
                @endforeach
                <form data-family-action method="POST" action="{{ route('family.safety', $group['id']) }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="request_id" value="{{ Str::uuid() }}">
                    <label>Status saya <select name="safety_status">
                        <option value="safe">Aman</option><option value="unsafe">Butuh bantuan</option><option value="unknown">Belum diketahui</option>
                    </select></label>
                    <input name="message" placeholder="Pesan untuk keluarga" aria-label="Pesan untuk keluarga" maxlength="250">
                    <button>Perbarui status</button><output></output>
                </form>
            </section>
            <section>
                <h2>Kelola keluarga</h2>
                <form data-family-action method="POST" action="{{ route('family.member', $group['id']) }}">
                    @csrf
                    <input required name="name" placeholder="Nama anggota" aria-label="Nama anggota">
                    <input required name="relation" placeholder="Hubungan" aria-label="Hubungan">
                    <button>Tambah anggota</button><output></output>
                </form>
                <form data-family-action method="POST" action="{{ route('family.point', $group['id']) }}">
                    @csrf @method('PUT')
                    <input required name="name" placeholder="Titik kumpul" aria-label="Titik kumpul" value="{{ $group['meeting_point']['name'] ?? '' }}">
                    <input required type="number" step="any" name="latitude" placeholder="Lintang" aria-label="Lintang" value="{{ $group['meeting_point']['latitude'] ?? '' }}">
                    <input required type="number" step="any" name="longitude" placeholder="Bujur" aria-label="Bujur" value="{{ $group['meeting_point']['longitude'] ?? '' }}">
                    <button>Simpan titik kumpul</button><output></output>
                </form>
            </section>
        @empty
            <section><form data-family-action method="POST" action="{{ route('family.create') }}">
                @csrf
                <input name="name" required placeholder="Nama keluarga" aria-label="Nama keluarga">
                <button>Buat grup</button><output></output>
            </form></section>
        @endforelse
    @endif
</main>
@include('partials.site-footer')
</body>
</html>
