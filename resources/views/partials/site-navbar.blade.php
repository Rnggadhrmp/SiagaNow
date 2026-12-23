@php
    $isHome = request()->routeIs('home');
    $isMaps = request()->routeIs('maps*');
    $isRisk = request()->routeIs('risk-check*');
    $isReport = request()->routeIs('report*');
    $isNotifications = request()->routeIs('notifications.*');
    $isProfile = request()->routeIs('profil*');
    $isNewsListing = request()->routeIs('berita-kebencanaan');
    $isNewsSection = $isNewsListing || request()->routeIs('news.show');
    $isOther = request()->routeIs('informasi-banjir', 'informasi-longsor', 'statistik-kejadian', 'panduan-kesiapsiagaan');
@endphp

<header class="sn-site-header">
    <div class="sn-site-header-inner">
        <a class="sn-site-brand {{ $isHome ? 'sn-site-brand--home' : '' }}" href="{{ route('home') }}" aria-labelledby="sn-brand-name sn-brand-tagline">
            <img src="{{ asset('images/siaganow-nature-emblem.png') }}" alt="Lambang SiagaNow">
            <span class="sn-site-brand-copy">
            @if ($isHome)
                <span class="sn-site-brand-welcome">{{ request()->attributes->has('visitor_scope') ? 'Pengunjung · Simulasi' : 'Selamat Datang di' }}</span>
            @endif
                <span id="sn-brand-name" class="sn-site-brand-name">SiagaNow</span>
                <span id="sn-brand-tagline" class="sn-site-brand-tagline">Siaga Bencana, Selamat Bersama</span>
            </span>
        </a>

        <nav class="sn-site-navigation" aria-label="Navigasi utama">
            <a class="sn-site-nav-link {{ $isHome ? 'is-active' : '' }}" href="{{ route('home') }}" @if($isHome) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>Beranda
            </a>
            <a class="sn-site-nav-link {{ $isMaps ? 'is-active' : '' }}" href="{{ route('maps') }}" @if($isMaps) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6.5 9 3.5l6 3 6-3v14l-6 3-6-3-6 3v-14Z"/><path d="M9 3.5v14"/><path d="M15 6.5v14"/></svg>Peta
            </a>
            <a class="sn-site-nav-link {{ $isRisk ? 'is-active' : '' }}" href="{{ route('risk-check') }}" @if($isRisk) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4.5 6.25v5.25c0 4.85 3.2 8.95 7.5 10.5 4.3-1.55 7.5-5.65 7.5-10.5V6.25L12 3Z"/><path d="M12 8.5v4"/><path d="M12 15.75h.01"/></svg>Cek Risiko
            </a>
            <a class="sn-site-nav-link {{ $isReport ? 'is-active' : '' }}" href="{{ route('report') }}" @if($isReport) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 21V4.5"/><path d="M5 5.5c3.5-1.6 6.5 1.6 10 0 1.4-.65 2.7-.85 4-.45v9.8c-1.3-.4-2.6-.2-4 .45-3.5 1.6-6.5-1.6-10 0"/></svg>Lapor
            </a>
            <a class="sn-site-nav-link {{ $isNewsSection ? 'is-active' : '' }}" href="{{ route('berita-kebencanaan') }}" @if($isNewsSection) aria-current="{{ $isNewsListing ? 'page' : 'location' }}" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 21h14a2 2 0 0 0 2-2V3H7v16a2 2 0 0 1-4 0V7h4"/><path d="M11 7h6M11 11h6M11 15h4"/></svg>Berita
            </a>
            <div class="sn-site-other {{ $isOther ? 'is-active' : '' }}">
                @include('partials.other-menu')
            </div>
        </nav>

        <div class="sn-site-actions" aria-label="Tema dan akun">
            <button
                type="button"
                class="sn-theme-toggle"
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
            <span class="sn-site-divider" aria-hidden="true"></span>
            @auth
                <a class="sn-site-nav-link {{ $isNotifications ? 'is-active' : '' }}" href="{{ route('notifications.index') }}" @if($isNotifications) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8.5a6 6 0 0 0-12 0c0 6-2.5 7.75-2.5 7.75h17S18 14.5 18 8.5Z"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>Notifikasi
                </a>
                <a class="sn-site-nav-link sn-site-nav-link--account {{ $isProfile ? 'is-active' : '' }}" href="{{ route('profil') }}" aria-label="Profil" title="Profil" @if($isProfile) aria-current="page" @endif>
                    @include('partials.account-avatar', ['account' => auth()->user()])
                    <span class="sn-site-account-name">{{ request()->attributes->has('visitor_scope') ? 'Simulasi' : (auth()->user()->name ?: 'Profil') }}</span>
                    <span class="sn-site-account-label">{{ request()->attributes->has('visitor_scope') ? 'Simulasi' : 'Profil' }}</span>
                </a>
            @else
                <a class="sn-site-nav-link sn-site-nav-link--auth {{ request()->routeIs('login') ? 'is-active' : '' }}" href="{{ route('login') }}">Masuk</a>
                <a class="sn-site-nav-link sn-site-nav-link--cta {{ request()->routeIs('register') ? 'is-active' : '' }}" href="{{ route('register') }}">Daftar</a>
            @endauth
        </div>
    </div>
</header>
<script>
(function(){if(window.__snThemeFallback)return;window.__snThemeFallback=true;document.addEventListener('DOMContentLoaded',function(){if(window.__snThemeBound)return;window.__snThemeBound=true;var r=document.documentElement,k='siaganow-theme';var s=null;try{s=localStorage.getItem(k);}catch(e){}var t=(s==='dark'||s==='light')?s:(r.getAttribute('data-theme')||(window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'));function apply(v,p){r.setAttribute('data-theme',v);if(p){try{localStorage.setItem(k,v);}catch(e){}}document.querySelectorAll('[data-sn-theme-toggle]').forEach(function(b){var d=v==='dark';b.setAttribute('aria-pressed',String(d));b.setAttribute('aria-label',d?'Beralih ke mode terang':'Beralih ke mode gelap');b.setAttribute('title',d?'Mode terang':'Mode gelap');});}apply(t,false);document.addEventListener('click',function(ev){if(!ev.target.closest('[data-sn-theme-toggle]'))return;apply(r.getAttribute('data-theme')==='dark'?'light':'dark',true);});var h=document.querySelector('header.sn-site-header');if(h){var onS=function(){h.classList.toggle('is-scrolled',(window.scrollY||0)>12);};onS();window.addEventListener('scroll',onS,{passive:true});}});})();
</script>
