<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.favicons')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | SiagaNow</title>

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
<body class="auth-page auth-page--login" data-page="login">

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

<main class="auth-stage auth-login-stage">
    <section class="auth-login-composition bento-card" aria-labelledby="login-title">
        <div class="auth-login-form-panel">
            <div class="auth-login-header">
                <span class="auth-panel-eyebrow">
                    <span class="sn-sonar-dot sn-sonar-dot--emerald" aria-hidden="true"></span>
                    Portal Akun Warga
                </span>
                <h1 id="login-title" class="auth-login-title">Masuk</h1>
                <p class="auth-login-subtitle">Masuk ke akun SiagaNow Anda.</p>
            </div>

            @if ($errors->any())
                <div id="login-errors" class="auth-message auth-message--error" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (session('success'))
                <div class="auth-message auth-message--success" role="status">{{ session('success') }}</div>
            @endif

            @if (session('status'))
                <div class="auth-message auth-message--success" role="status">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="auth-login-form">
                @csrf

                <div class="auth-login-field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}"
                           @error('email') aria-invalid="true" aria-describedby="login-errors" @enderror
                           required autocomplete="email" placeholder="nama@email.com">
                </div>

                <div class="auth-login-field auth-password-field">
                    <label for="password">Kata Sandi</label>
                    <div class="auth-password-wrap">
                        <input id="password" name="password" type="password" required autocomplete="current-password"
                               @error('password') aria-invalid="true" aria-describedby="login-errors" @enderror
                               placeholder="Masukkan kata sandi">
                        @include('partials.auth-password-toggle-button', ['target' => 'password'])
                    </div>
                </div>

                <label class="auth-remember" for="remember">
                    <input id="remember" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>Ingat saya</span>
                </label>

                <button type="submit" class="auth-submit auth-submit--login">Masuk</button>
            </form>
            @if (\App\Http\Middleware\ExhibitionScope::enabled())
                <div class="visitor-divider">atau</div>
                <button type="button" id="visitor-login" class="auth-submit auth-submit--login">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a8 6 0 0 1 16 0v2"/></svg>
                    <span>Masuk sebagai Pengunjung</span>
                </button>
                <p role="status" id="visitor-message"></p>
                <script src="/js/visitor.js" defer></script>
            @endif
        </div>

        <aside class="auth-welcome-panel" aria-label="Selamat datang di SiagaNow">
            <img class="auth-emblem" src="{{ asset('images/siaganow-nature-emblem.png') }}" alt="Emblem SiagaNow">
            <p class="auth-welcome-eyebrow">Selamat datang di</p>
            <h2>SiagaNow</h2>
            <p class="auth-welcome-tagline">Siaga Bencana, Selamat Bersama</p>
            <div class="auth-welcome-divider" aria-hidden="true"></div>
            <p class="auth-welcome-prompt">Belum punya akun?</p>
            <a class="auth-signup-link" href="{{ route('register') }}">Daftar</a>
        </aside>
    </section>
</main>

@include('partials.auth-footer')
@include('partials.auth-password-toggle-script')
</body>
</html>
