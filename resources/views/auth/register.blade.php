<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.favicons')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Akun | SiagaNow</title>

    <script>
        (function () {
            try {
                var stored = localStorage.getItem('siaganow-theme');
                var theme = (stored === 'dark' || stored === 'light')
                    ? stored
                    : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.setAttribute('data-theme', theme);
            } catch (e) {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/siaganow-design.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth-pages.css') }}">
</head>
<body class="auth-page auth-page--register" data-page="register">

@include('partials.topo-background')

<header class="auth-floating-bar" aria-label="Navigasi cepat">
    <a class="auth-home-pill" href="{{ route('home') }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
        <span>Kembali ke Beranda</span>
    </a>

    <button
        type="button"
        class="sn-theme-toggle auth-theme-toggle"
        data-sn-theme-toggle
        aria-label="Beralih ke mode gelap"
        aria-pressed="false"
        title="Mode gelap"
    >
        <svg class="sn-theme-icon sn-theme-icon--sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="4"/>
            <path d="M12 2.5v2M12 19.5v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2.5 12h2M19.5 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
        </svg>
        <svg class="sn-theme-icon sn-theme-icon--moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M20.5 14.2A8.5 8.5 0 1 1 9.8 3.5a6.6 6.6 0 0 0 10.7 10.7Z"/>
        </svg>
    </button>
</header>

<main class="auth-stage auth-register-stage">
    <div class="auth-register-layout">
        <section class="auth-register-information" aria-labelledby="register-intro-title">
            <div class="auth-brand-chip">
                <img class="auth-brand-chip-emblem" src="{{ asset('images/siaganow-nature-emblem.png') }}" alt="" aria-hidden="true">
                <span>SiagaNow · Registrasi Warga</span>
            </div>

            <div class="auth-register-headline">
                <p class="auth-register-headline-title" id="register-intro-title">Satu akun untuk aksi yang lebih cepat.</p>
            </div>

            <p class="auth-register-description">
                Pantau informasi banjir dan tanah longsor, temukan lokasi penting di sekitar Anda, dan bantu tingkatkan
                kesiapsiagaan bencana bersama SiagaNow.
            </p>

            <ul class="auth-benefits" aria-label="Manfaat SiagaNow">
                <li class="auth-benefit bento-card">
                    <span class="auth-benefit-well auth-benefit-well--emerald" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4.5 6.25v5.25c0 4.85 3.2 8.95 7.5 10.5 4.3-1.55 7.5-5.65 7.5-10.5V6.25L12 3Z"/><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <span class="auth-benefit-copy">
                        <strong>Pantauan personal</strong>
                        <small>Pantau kondisi rumah Anda dan lingkungan sekitar secara lebih terarah.</small>
                    </span>
                </li>
                <li class="auth-benefit bento-card">
                    <span class="auth-benefit-well auth-benefit-well--teal" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                    </span>
                    <span class="auth-benefit-copy">
                        <strong>Akses zona aman</strong>
                        <small>Temukan zona rawan, titik kumpul, dan shelter terdekat di sekitar wilayah Anda.</small>
                    </span>
                </li>
                <li class="auth-benefit bento-card">
                    <span class="auth-benefit-well auth-benefit-well--weather" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </span>
                    <span class="auth-benefit-copy">
                        <strong>Terhubung dengan komunitas</strong>
                        <small>Laporkan kondisi lapangan, pantau keluarga, dan dukung respons bersama.</small>
                    </span>
                </li>
            </ul>
        </section>

        <section class="auth-register-panel bento-card" aria-labelledby="register-title">
            <div class="auth-register-panel-head">
                <h1 id="register-title">Daftar Akun</h1>
                <p>Lengkapi data dasar untuk mulai menggunakan layanan kesiapsiagaan SiagaNow.</p>
            </div>

            @if ($errors->any())
                <div id="register-errors" class="auth-message auth-message--error" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.store') }}" class="auth-register-form">
                @csrf

                <div class="auth-register-fields">
                    <div class="auth-register-field">
                        <label for="name">Nama</label>
                        <input id="name" name="name" value="{{ old('name') }}" required autocomplete="name"
                               @error('name') aria-invalid="true" aria-describedby="register-errors" @enderror
                               placeholder="Masukkan nama lengkap">
                    </div>

                    <div class="auth-register-field">
                        <label for="phone">Nomor Telepon</label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required autocomplete="tel"
                               @error('phone') aria-invalid="true" aria-describedby="register-errors" @enderror
                               placeholder="08xxxxxxxxxx">
                    </div>

                    <div class="auth-register-field auth-register-field--wide">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                               @error('email') aria-invalid="true" aria-describedby="register-errors" @enderror
                               placeholder="nama@email.com">
                    </div>

                    <div class="auth-register-field auth-register-field--wide auth-address-field">
                        <label for="address">Wilayah Domisili</label>
                        <input id="address" name="address" value="{{ old('address') }}" required autocomplete="street-address"
                               @error('address') aria-invalid="true" aria-describedby="register-errors" @enderror
                               placeholder="Contoh: Kota Padang, Sumatera Barat">
                    </div>

                    <div class="auth-register-field">
                        <label for="password">Kata Sandi</label>
                        <div class="auth-password-wrap">
                            <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"
                                   @error('password') aria-invalid="true" aria-describedby="register-errors" @enderror
                                   placeholder="Minimal 8 karakter">
                            @include('partials.auth-password-toggle-button', ['target' => 'password'])
                        </div>
                    </div>

                    <div class="auth-register-field">
                        <label for="password_confirmation">Konfirmasi Kata Sandi</label>
                        <div class="auth-password-wrap">
                            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8"
                                   autocomplete="new-password" @error('password_confirmation') aria-invalid="true" aria-describedby="register-errors" @enderror
                                   placeholder="Ulangi kata sandi">
                            @include('partials.auth-password-toggle-button', ['target' => 'password_confirmation'])
                        </div>
                    </div>
                </div>

                <label class="auth-terms" for="terms">
                    <input id="terms" type="checkbox" name="terms" value="1" required @checked(old('terms'))
                           @error('terms') aria-invalid="true" aria-describedby="register-errors" @enderror>
                    <span>Saya menyetujui Syarat Layanan dan Ketentuan Privasi</span>
                </label>

                <button type="submit" class="auth-submit auth-submit--register">Daftar</button>
            </form>

            <div class="auth-or-divider" aria-hidden="true"><span>Atau lanjutkan dengan</span></div>

            <button class="auth-google-button" type="button" disabled aria-label="Google sign-up belum tersedia">
                <img src="{{ asset('images/auth-google-g.svg') }}" alt="" aria-hidden="true">
                <span>Google</span>
                <small>Belum tersedia</small>
            </button>

            <p class="auth-login-prompt">
                <span>Sudah punya akun?</span>
                <a href="{{ route('login') }}">Masuk</a>
            </p>
        </section>
    </div>
</main>

@include('partials.auth-footer')
@include('partials.auth-password-toggle-script')
</body>
</html>
