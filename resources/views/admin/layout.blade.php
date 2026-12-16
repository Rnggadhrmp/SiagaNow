<!doctype html>
<html lang="id">
<head>
    @include('partials.favicons')
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') · SiagaNow</title>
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
    <style>
        @media (max-width: 980px) {
            .admin-sidebar{visibility:hidden;transform:translateX(-100%);transition:transform .18s ease}
            .admin-sidebar.open{visibility:visible;transform:translateX(0)}
        }
    </style>
    @stack('head')
</head>
<body class="admin-ui">
<canvas id="siaganow-admin-dither-canvas" class="admin-dither-canvas" aria-hidden="true"></canvas>
<div class="mobile-scrim" id="adminScrim" aria-hidden="true"></div>
@php
    $admin = auth()->user();
    $navigation = [
        'Ringkasan' => [
            ['dashboard.view', 'admin.dashboard', 'Dashboard', 'dashboard'],
        ],
        'Penanganan bencana' => [
            ['reports.manage', 'admin.reports.index', 'Laporan warga', 'reports'],
            ['alerts.manage', 'admin.alerts.index', 'Peringatan', 'alerts'],
            ['zones.manage', 'admin.zones.index', 'Zona terdampak', 'zones'],
            ['shelters.manage', 'admin.shelters.index', 'Shelter', 'shelters'],
            ['roads.manage', 'admin.roads.index', 'Jalan terdampak', 'roads'],
        ],
        'Pemantauan' => [
            ['alerts.manage', 'admin.weather', 'Cuaca BMKG', 'weather'],
            ['ai.manage', 'admin.ai.index', 'Pemantauan AI', 'ai'],
            ['ai.manage', 'admin.ai.webcam', 'Webcam Simulasi', 'webcam'],
            ['flood.simulate', 'admin.flood-simulations.index', 'Simulasi Peringatan Bencana', 'simulation'],
        ],
        'Konten' => [
            ['news.manage', 'admin.news.index', 'Berita & edukasi', 'news'],
        ],
        'Administrasi' => [
            ['users.view', 'admin.users.index', 'Pengguna & role', 'users'],
            ['audit.view', 'admin.audit.index', 'Audit log', 'audit'],
        ],
    ];
    $canViewDashboard = $admin->hasAdminPermission('dashboard.view');
@endphp
<aside class="admin-sidebar" id="adminSidebar" tabindex="-1" aria-label="Navigasi administrasi">
    @if ($canViewDashboard)
        <a class="admin-brand" href="{{ route('admin.dashboard') }}">
    @else
        <div class="admin-brand">
    @endif
        <img src="{{ asset('images/siaganow-nature-emblem.png') }}" alt=""><span><b>SiagaNow</b><small>Administrasi bencana</small></span>
    @if ($canViewDashboard)
        </a>
    @else
        </div>
    @endif
    @foreach ($navigation as $group => $items)
        @php($visible = array_filter($items, fn ($item) => $admin->hasAdminPermission($item[0])))
        @if ($visible)
            <div class="nav-caption">{{ $group }}</div>
            <nav class="admin-nav" aria-label="{{ $group }}">
                @foreach ($visible as [, $routeName, $label, $icon])
                    @include('admin.partials.nav', compact('routeName', 'label', 'icon'))
                @endforeach
            </nav>
        @endif
    @endforeach
    <div class="sidebar-footer">Informasi keselamatan hanya ditampilkan setelah sumbernya diverifikasi.</div>
</aside>
<main class="admin-main">
    <header class="admin-topbar">
        <div class="top-context">
            <button type="button" class="menu-toggle" id="adminMenu" aria-label="Navigasi admin" aria-controls="adminSidebar" aria-expanded="false">☰</button>
            <span>Administrasi</span>
            <span aria-hidden="true">/</span>
            <h1>@yield('top-title', 'Admin SiagaNow')</h1>
        </div>
        <div class="top-actions">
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
            <span class="top-divider" aria-hidden="true"></span>
            <span class="top-user" title="{{ $admin->name }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19.5 20.5a7.5 7.5 0 0 0-15 0"/><circle cx="12" cy="8" r="3.75"/></svg>
                {{ $admin->name }}
            </span>
            <form method="post" action="{{ route('admin.logout') }}">
                @csrf
                <button class="btn btn-secondary btn-sm" type="submit">Keluar</button>
            </form>
        </div>
    </header>
    <section class="admin-content">
        @if(session('success'))<div class="flash" role="status">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="flash flash-error" role="alert"><strong>Periksa kembali data:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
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
<script>
(() => {
    const sidebar = document.getElementById('adminSidebar');
    const menu = document.getElementById('adminMenu');
    const scrim = document.getElementById('adminScrim');
    const mobile = window.matchMedia('(max-width: 980px)');

    function setOpen(open) {
        sidebar.classList.toggle('open', open);
        scrim.classList.toggle('show', open);
        menu.setAttribute('aria-expanded', String(open));
    }

    function closeAndRestoreFocus() {
        if (!mobile.matches || !sidebar.classList.contains('open')) return;
        setOpen(false);
        menu.focus();
    }

    menu.addEventListener('click', () => {
        if (sidebar.classList.contains('open')) {
            closeAndRestoreFocus();
            return;
        }
        setOpen(true);
        (sidebar.querySelector('nav a') ?? sidebar).focus();
    });
    scrim.addEventListener('click', closeAndRestoreFocus);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !event.defaultPrevented) closeAndRestoreFocus();
    });
    document.addEventListener('focusin', event => {
        if (mobile.matches && event.target !== menu && !sidebar.contains(event.target)) {
            setOpen(false);
        }
    });
    mobile.addEventListener('change', () => {
        const hadFocus = sidebar.contains(document.activeElement);
        setOpen(false);
        if (mobile.matches && hadFocus) menu.focus();
    });
})();
</script>
@stack('scripts')
</body></html>
