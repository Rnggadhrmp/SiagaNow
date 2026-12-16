<!doctype html>
<html lang="id">
<head>
    @include('partials.favicons')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Admin · SiagaNow</title>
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
    <link rel="stylesheet" href="{{ asset('css/siaganow-admin.css') }}">
    <script src="{{ asset('js/admin-dither-canvas.js') }}" defer></script>
</head>
<body class="admin-ui">
    <main class="admin-login">
        <canvas id="siaganow-admin-dither-canvas" class="admin-dither-canvas" data-surface="dark-canvas" aria-hidden="true"></canvas>
        <svg class="admin-login-topo" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice" fill="none" aria-hidden="true">
            <path d="M-80 180 C 180 90, 420 260, 720 170 S 1180 70, 1520 210" stroke="currentColor" stroke-width="1.2"/>
            <path d="M-80 260 C 220 160, 460 330, 760 240 S 1210 150, 1520 290" stroke="currentColor" stroke-width="1.1"/>
            <path d="M-80 360 C 260 270, 500 420, 810 340 S 1240 260, 1520 390" stroke="currentColor" stroke-width="1"/>
            <path d="M-80 560 C 240 480, 520 640, 840 550 S 1220 460, 1520 590" stroke="currentColor" stroke-width="1.1"/>
            <path d="M-80 670 C 210 590, 490 740, 820 660 S 1190 580, 1520 710" stroke="currentColor" stroke-width="1.2"/>
            <path d="M-80 790 C 250 710, 540 850, 880 770 S 1240 700, 1520 820" stroke="currentColor" stroke-width="1"/>
            <circle cx="1180" cy="210" r="140" stroke="currentColor" stroke-width="0.9" stroke-dasharray="4 6"/>
            <circle cx="1180" cy="210" r="220" stroke="currentColor" stroke-width="0.7" stroke-dasharray="4 8"/>
            <circle cx="240" cy="720" r="170" stroke="currentColor" stroke-width="0.9" stroke-dasharray="4 6"/>
        </svg>

        <div class="admin-login-tools">
            <button
                type="button"
                class="admin-theme-toggle"
                data-admin-theme-toggle
                aria-label="Beralih ke mode gelap"
                aria-pressed="false"
                title="Mode gelap"
            >
                <svg class="admin-theme-icon admin-theme-icon--sun" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"/>
                    <path d="M12 2.5v2M12 19.5v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2.5 12h2M19.5 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
                </svg>
                <svg class="admin-theme-icon admin-theme-icon--moon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M20.5 14.2A8.5 8.5 0 1 1 9.8 3.5a6.6 6.6 0 0 0 10.7 10.7Z"/>
                </svg>
            </button>
        </div>

        <section class="panel" aria-labelledby="admin-login-title">
            <div class="admin-brand">
                <img src="{{ asset('images/siaganow-nature-emblem.png') }}" alt="">
                <span><b>SiagaNow</b><small>Administrasi bencana</small></span>
            </div>
            <h1 id="admin-login-title">Masuk ke ruang admin</h1>
            <p class="muted">Gunakan akun yang telah diberi akses admin.</p>
            @if ($errors->any())
                <div class="flash flash-error" role="alert">{{ $errors->first() }}</div>
            @endif
            <form method="post" action="{{ route('admin.login.store') }}">
                @csrf
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Kata sandi</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                </div>
                <button class="btn" type="submit">Masuk</button>
            </form>
            <a class="admin-login-back" href="{{ route('home') }}">Kembali ke SiagaNow</a>
        </section>
    </main>
    <script>
    (() => {
        const root = document.documentElement;
        const key = 'siaganow-theme';
        function syncButtons(theme) {
            const isDark = theme === 'dark';
            document.querySelectorAll('[data-admin-theme-toggle]').forEach(btn => {
                btn.setAttribute('aria-pressed', String(isDark));
                btn.setAttribute('aria-label', isDark ? 'Beralih ke mode terang' : 'Beralih ke mode gelap');
                btn.setAttribute('title', isDark ? 'Mode terang' : 'Mode gelap');
            });
        }
        syncButtons(root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light');
        document.addEventListener('click', event => {
            if (!event.target.closest('[data-admin-theme-toggle]')) return;
            const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            try { localStorage.setItem(key, next); } catch (e) {}
            syncButtons(next);
        });
    })();
    </script>
</body>
</html>
