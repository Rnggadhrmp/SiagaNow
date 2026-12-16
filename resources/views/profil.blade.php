<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.favicons')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil Saya | SiagaNow</title>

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
</head>
<body data-page="profile" class="min-h-screen">
    @include('partials.topo-background')
    @include('partials.site-navbar')

    <main class="sn-subpage sn-profile-page" aria-labelledby="profile-page-title">
        <section class="sn-op-header bento-card">
            <div class="sn-op-header-copy">
                <span class="sn-op-eyebrow">
                    <span class="sn-sonar-dot sn-sonar-dot--emerald" aria-hidden="true"></span>
                    Akun Pengguna
                </span>
                <h1 id="profile-page-title">Profil Saya</h1>
                <p class="sn-op-sub">Lihat informasi akun warga yang terdaftar di layanan kesiapsiagaan SiagaNow.</p>
            </div>
            <div class="sn-op-actions">
                <span class="sn-op-chip">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19.5 20.5a7.5 7.5 0 0 0-15 0"/><circle cx="12" cy="8" r="3.75"/></svg>
                    Akun Aktif
                </span>
            </div>
        </section>

        <section class="sn-profile-card bento-card" aria-label="Detail akun pengguna">
            <div class="sn-profile-identity">
                <div class="sn-profile-avatar" aria-label="Inisial nama pengguna">
                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                </div>
                <div class="sn-profile-identity-copy">
                    <span class="edu-card-kicker">Informasi Akun</span>
                    <h2>{{ Auth::user()->name }}</h2>
                    <p>{{ Auth::user()->email }}</p>
                </div>
            </div>

            <div class="sn-profile-grid">
                <div class="sn-profile-field">
                    <p class="sn-profile-label">Nama Lengkap</p>
                    <p class="sn-profile-value">{{ Auth::user()->name }}</p>
                </div>
                <div class="sn-profile-field">
                    <p class="sn-profile-label">Email</p>
                    <p class="sn-profile-value">{{ Auth::user()->email }}</p>
                </div>
                <div class="sn-profile-field">
                    <p class="sn-profile-label">Nomor Telepon</p>
                    <p class="sn-profile-value {{ Auth::user()->phone ? '' : 'sn-muted-value' }}">{{ Auth::user()->phone ?: 'Belum diisi' }}</p>
                </div>
                <div class="sn-profile-field">
                    <p class="sn-profile-label">Domisili</p>
                    <p class="sn-profile-value {{ Auth::user()->address ? '' : 'sn-muted-value' }}">{{ Auth::user()->address ?: 'Belum diisi' }}</p>
                </div>
            </div>

            <div class="sn-profile-actions">
                <a href="{{ route('home') }}" class="sn-profile-btn sn-profile-btn--back">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/><path d="M9 12h12"/></svg>
                    <span>Kembali ke Beranda</span>
                </a>

                <form action="{{ route('logout') }}" method="POST" class="sn-profile-logout-form">
                    @csrf
                    <button type="submit" class="sn-profile-btn sn-profile-btn--danger">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                        <span>Keluar dari Akun</span>
                    </button>
                </form>
            </div>
        </section>

        <aside class="sn-profile-disclosure bento-card">
            <span class="edu-icon-well edu-icon-well--teal" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9" fill="currentColor" fill-opacity="0.14"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
            </span>
            <p>Informasi yang ditampilkan berasal dari data akun yang tersimpan. Kolom yang belum diisi akan ditandai “Belum diisi”.</p>
        </aside>
    </main>

    @include('partials.site-footer', ['footerContext' => 'Profil Akun'])
</body>
</html>
