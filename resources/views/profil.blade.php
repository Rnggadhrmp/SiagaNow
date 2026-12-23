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
                <p class="sn-op-sub">Kelola informasi akun Anda di SiagaNow.</p>
            </div>
            <div class="sn-op-actions">
                <span class="sn-op-chip">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19.5 20.5a7.5 7.5 0 0 0-15 0"/><circle cx="12" cy="8" r="3.75"/></svg>
                    Akun Aktif
                </span>
            </div>
        </section>

        <section class="sn-profile-card bento-card" aria-label="Detail akun pengguna">
            @php($account = auth()->user())
            <div class="sn-profile-identity">
                <div class="sn-profile-avatar">
                    @include('partials.account-avatar', ['account' => $account])
                </div>
                <div class="sn-profile-identity-copy">
                    <span class="edu-card-kicker">Informasi Akun</span>
                    <h2>{{ $account->name }}</h2>
                    <p>{{ $account->email }}</p>
                </div>
            </div>

            @if ($errors->any())
                <div role="alert" class="sn-profile-feedback">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @elseif (session('success'))
                <p role="status" class="sn-profile-feedback">{{ session('success') }}</p>
            @endif

            <form id="profile-form" action="{{ route('profil.update') }}" method="post" enctype="multipart/form-data" class="sn-profile-grid">
                @csrf
                <div class="sn-profile-field">
                    <label class="sn-profile-label" for="name">Nama tampilan</label>
                    <input class="sn-profile-value" id="name" name="name" required maxlength="255" autocomplete="name"
                           value="{{ old('name', $account->name) }}" @readonly(!$account->profileEditable())>
                </div>
                <div class="sn-profile-field">
                    <p class="sn-profile-label">Email</p>
                    <p class="sn-profile-value">{{ $account->email }}</p>
                </div>
                <div class="sn-profile-field">
                    <label class="sn-profile-label" for="phone">Nomor telepon</label>
                    <input class="sn-profile-value" id="phone" name="phone" type="tel" autocomplete="tel"
                           maxlength="25" aria-describedby="phone-help"
                           value="{{ old('phone', $account->phone) }}" @readonly(!$account->profileEditable())>
                    <small id="phone-help">Gunakan 8–15 angka tanpa spasi. Boleh diawali tanda +.</small>
                </div>
                <div class="sn-profile-field">
                    <p class="sn-profile-label">Domisili</p>
                    <p class="sn-profile-value {{ $account->address ? '' : 'sn-muted-value' }}">{{ $account->address ?: 'Belum diisi' }}</p>
                </div>
                @if ($account->profileEditable())
                    <div class="sn-profile-field sn-profile-photo">
                        <label class="sn-profile-label" for="avatar">{{ $account->avatarVersion() ? 'Ganti' : 'Unggah' }} foto profil</label>
                        <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="avatar-help">
                        <small id="avatar-help">JPG, PNG atau WebP hingga 2 MB. Lebar dan tinggi maksimal 4.096 piksel.</small>
                        @if ($account->avatarVersion())
                            <label><input type="checkbox" name="remove_avatar" value="1"> Hapus foto profil saat disimpan</label>
                        @endif
                    </div>
                    <button type="submit" class="sn-profile-btn sn-profile-btn--save">Simpan perubahan</button>
                @else
                    <p role="status">Penyuntingan profil belum tersedia.</p>
                @endif
            </form>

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
            <p>Perubahan profil tersimpan di akun Anda dan akan terlihat di aplikasi SiagaNow saat profil dimuat kembali.</p>
        </aside>
    </main>

    @include('partials.site-footer', ['footerContext' => 'Profil Akun'])
    <script>
        const profile = document.getElementById('profile-form');
        const save = profile.querySelector('button[type="submit"]');
        if (save) {
            const photo = profile.elements.avatar;
            const remove = profile.elements.remove_avatar;
            const phone = profile.elements.phone;
            const savedPhone = @js($account->phone ?? '');
            function validatePhone() {
                const valid = phone.value === savedPhone || /^\+?[0-9]{8,15}$/.test(phone.value);
                phone.setCustomValidity(valid ? '' : 'Gunakan 8–15 angka dengan awalan + jika perlu.');
            }
            phone.addEventListener('input', validatePhone);
            validatePhone();
            profile.addEventListener('formdata', ({formData}) => {
                if (phone.value === savedPhone) formData.delete('phone');
                if (!photo.files.length) formData.delete('avatar');
            });
            photo.addEventListener('change', () => {
                if (remove && photo.files.length) remove.checked = false;
                photo.setCustomValidity(photo.files[0]?.size > 2 * 1024 * 1024 ? 'Ukuran foto maksimal 2 MB.' : '');
                photo.reportValidity();
            });
            remove?.addEventListener('change', () => {
                if (remove.checked) {
                    photo.value = '';
                    photo.setCustomValidity('');
                }
            });
            profile.addEventListener('submit', () => {
                save.disabled = true;
                save.textContent = 'Menyimpan…';
                profile.setAttribute('aria-busy', 'true');
            });
            window.addEventListener('pageshow', () => {
                save.disabled = false;
                save.textContent = 'Simpan perubahan';
                profile.removeAttribute('aria-busy');
            });
        }
    </script>
</body>
</html>
