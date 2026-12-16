# Implementation Progress

**FAMILY-02 · 15 Desember 2026 · COMPLETE untuk implementasi dan validasi terisolasi.** Laporan keselamatan pribadi, pesan, waktu konfirmasi, persetujuan berbagi nomor dan kontak keluarga terhubung kini didukung di API dan Android. Pemilik ikut dihitung. Data contoh menggunakan Rian Pratama. Migrasi family_reports hanya diuji pada SQLite dalam memori. Aktivasi penyimpanan dan persetujuan pada basis data aktif masih memerlukan persetujuan terpisah.

- Sebelumnya waktu konfirmasi tidak memuat pilihan keselamatan. API kini menambahkan participants tanpa mengubah members, catatan pemilik atau izin pengingat. Pengguna hanya dapat mengubah laporan dan persetujuannya sendiri. Penerimaan undangan ganda dalam satu grup dicegah. Nomor akun tidak disalin. Akses dibatasi pada akun aktif dalam grup yang sama dan diperiksa lagi sebelum tindakan. Laporan berlaku 24 jam sejak konfirmasi server. Pengingat biasa tidak memperpanjangnya.
- Berkas Laravel meliputi routes/api.php, app/Http/Controllers/Api/FamilyGroupController.php, app/Http/Controllers/Api/FamilyParticipantController.php, app/Services/FamilyParticipants.php, database/migrations/2026_12_15_230000_create_family_reports_table.php, app/Services/ResidentTraining.php, storage/app/private/resident-training.sha256, tests/Feature/FamilyParticipantTest.php, tests/Feature/ResidentTrainingTest.php, docs/API_CONTRACT.md, IMPLEMENTATION_STATUS.md, IMPLEMENTATION_PROGRESS.md dan CODEX_PROGRESS.md. Data bersama di ../SIAGANOW_CONTENT/siaganow.json dan cek.py. Rincian Flutter di ../SiagaNowMobile/IMPLEMENTATION_PROGRESS.md.
- Perintah `php vendor/bin/phpunit tests/Feature/FamilyParticipantTest.php tests/Feature/MobileFamilyRiskApiTest.php tests/Feature/FamilyGroupCreationConflictTest.php tests/Feature/ApiSecurityMatrixTest.php tests/Feature/ResidentTrainingTest.php` dengan APP_ENV testing, DB_CONNECTION sqlite, DB_DATABASE :memory:, DB_URL kosong dan sesi serta cache array lulus 23 tes dengan 551 asersi. Mencakup undangan, pembatasan akun, penerimaan laporan oleh anggota lain, kedaluwarsa, penggantian nomor, penarikan izin, penghapusan anggota, pengingat dan konten sintetis. `python ../SIAGANOW_CONTENT/cek.py` lulus 58 ID unik, pin SHA-256 cocok. Tidak mengubah situs, membuka MySQL aktif, menjalankan migrasi aktif atau membuat server. Contoh memakai bukti konfirmasi sementara untuk sesi terkait tanpa menyimpan laporan grup nyata.

**Peta interaktif · 15 Desember 2026 · COMPLETE.** Peta Cek Risiko menampilkan pusat 16 wilayah. Empat wilayah memiliki data skenario, sedangkan 12 lainnya menampilkan keterangan bahwa pengukuran belum tersedia. Enam penanda shelter S1–S6 memakai titik ilustrasi yang terpisah dari alamat rumah dan tujuan evakuasi. Pemilihan melalui kartu dan penanda tersinkron tanpa pindah halaman. Data berasal dari JSON yang sama dengan Android.

- Sebelumnya pilihan kecamatan menghapus penanda dan daftar shelter hanya mengganti isi hasil pencarian. Kini tampilan mengikuti ukuran wilayah, menolak respons lama dari pencarian, GPS, peringatan dan penyimpanan, serta memisahkan pusat wilayah dari data rumah. Pencarian manual, GPS, lapisan zona dan sumber data operasional tetap tersedia.
- Berkas yang diubah mencakup ../SIAGANOW_CONTENT/{siaganow.json,cek.py}, storage/app/private/resident-training.sha256, app/Services/ResidentTraining.php, resources/views/{maps,risk-check,partials/dashboard-home}.blade.php, public/css/map-previews.css, tests/Feature/ResidentTrainingTest.php, tests/browser/geocoder.test.cjs, docs/API_CONTRACT.md, IMPLEMENTATION_STATUS.md dan IMPLEMENTATION_PROGRESS.md.
- Validasi cek.py lulus untuk 58 ID. SHA-256 cocok. Semua pusat dan titik ilustrasi berada dalam poligon administrasi terkait. Pengunduhan awal lewat urllib mengalami kesalahan rantai sertifikat dan DNS. Empat respons geometri dikonfirmasi ulang lewat Invoke-WebRequest dengan pemeriksaan TLS. Hasil sama. Lihat kontrak API untuk metode.
- PHPUnit terisolasi memakai SQLite dalam memori, 61 tes dan 1.054 asersi lulus. Node lulus 53 tes. Chrome memakai respons Laravel terisolasi untuk tamu dan akun pengujian, tanpa server baru. Ukuran 1440×990, 1366×930, 1280×900 dan 390×844 mencakup dua tema. Semua 16 wilayah berpusat dalam toleransi satu piksel setelah animasi. Percobaan awal membaca popup lama sebelum transisi selesai. Pemeriksaan ulang mencakup penggantian cepat, respons terlambat, klik enam kartu, klik penanda, Enter, penyaringan, S1 tersisa 82 dan S5 penuh. Basemap OSM diblokir saat tangkapan awal dan diizinkan saat pemeriksaan akhir. Tidak ada perubahan otentikasi, admin, migrasi, commit atau deployment server.

**Navigasi web · 15 Desember 2026 · COMPLETE.** Berita menjadi menu utama setelah Lapor dan tetap aktif pada halaman artikel. Kesiapsiagaan kini menampilkan empat tautan dalam susunan 2×2 untuk banjir, longsor, statistik dan panduan. Kartu Statistik Kejadian memakai rute yang sama dengan Lihat kejadian di beranda. Tampilan tamu dan pengguna masuk lulus pemeriksaan Chrome pada lebar 320–1536 piksel dalam kedua tema. Pengujian memakai respons Laravel terisolasi tanpa akses ke basis data aktif.

- Permintaan terbaru menggantikan susunan delapan tujuan pada menu ini. Kartu statistik sebelumnya dinonaktifkan walaupun halaman sudah ada. Seluruh kartu kini berupa tautan, dengan penanda halaman aktif dan label Lihat Statistik. Empat entri rangkap dihapus hanya dari dropdown. Tautan dan fungsi asal tetap tersedia. Lebar menu, jarak antartautan, serta batas nama akun panjang disesuaikan mengikuti ruang layar.
- Berkas yang disesuaikan meliputi resources/views/partials/{site-navbar,other-menu,dashboard-home}.blade.php, resources/views/welcome.blade.php, public/css/siaganow-design.css, tests/Feature/{NewsNavigation,PreparednessMenuAccess,DemoNews,ResidentTraining}Test.php, IMPLEMENTATION_STATUS.md dan IMPLEMENTATION_PROGRESS.md.
- PHPUnit dengan SQLite dalam memori lulus 57 tes dan 954 asersi. Node lulus 52 tes. Pemeriksaan sintaks delapan berkas PHP/Blade dan git diff --check terfokus lulus. Chrome memeriksa 20 tampilan tamu dan pengguna masuk pada empat lebar (80 pemeriksaan), termasuk URL, status aktif, urutan Tab, Enter, Escape, pemulihan fokus dan klik di luar menu. Pemeriksaan beranda lulus 128 kombinasi dari 32 lebar, dua tema dan dua status akun.
- Pengujian awal Chrome memakai peristiwa Enter yang tidak lengkap. Setelah input dikoreksi, seluruh pemeriksaan interaksi lulus. Satu percobaan pengukuran terpisah melalui node - berakhir dengan kode 1 akibat timeout Target.getTargets. Pengukuran ulang mencakup batas layar 440/441 dan 560/561 piksel. Chrome membaca hasil render pengujian dan aset lokal tanpa server baru. Tidak ada akses basis data aktif, perubahan Android, logika backend, rute, commit atau deploy.

**CONTENT-01 · Konten pameran warga (15 Desember 2026), COMPLETE untuk latihan lokal.** Mode demo lama masih mengakses model dan layanan. Peluncur khusus memakai JSON eksternal, waktu WIB tetap, templat dan navigasi yang ada serta sesi sementara. Dashboard, cuaca, pemantauan, peringatan, denah, laporan, keluarga, berita dan kesiapsiagaan terhubung. Kontrak, akun, admin, integrasi resmi, desain dan basis data aktif dipertahankan. Lihat CONTENT_IMPLEMENTATION.md untuk daftar berkas dan cara menjalankan, CONTENT_PROGRESS.md untuk hasil, serta CONTENT_REMAINING.md untuk batas.
- Berkas. scripts/exhibition/{scenario.py,run.py,router.php,resident.php,resident.blade.php,verify.py,browser.mjs,regression.py,check_apk.py}, resources/views/welcome.blade.php, resources/views/partials/{dashboard-home,site-navbar,site-footer,other-menu}.blade.php, CONTENT_{AUDIT,IMPLEMENTATION,PROGRESS,REMAINING}.md serta IMPLEMENTATION_STATUS.md dan IMPLEMENTATION_PROGRESS.md.
- Verifikasi. cek.py 58 ID, 4 tes skenario, PHPUnit SQLite dalam memori 48/48 (679 asersi), Node 52/52, Chrome terang/gelap 1440×900 dan 390×844 80/80. S1 tersisa 82, 20 kejadian, 587 terdampak kumulatif, 4 wilayah dan 32 slot. Git diff --check terfokus lulus. Tidak ada akses basis data aktif, commit atau deploy. Sesi lokal terpisah, tanpa uji perangkat fisik.

**Homepage Bento Grid Restructure & Indonesian Weather Timestamp (15 Desember 2026), COMPLETE untuk demo terisolasi.**
- **Scope:** Halaman Beranda (`/`) pada `C:\College\SiagaNow` saja (tanpa mengubah sub-halaman lain, Admin Dashboard, backend/API, atau database aktif port `8000`).
- **Akar masalah:** Penghapusan kartu `AI Flood Detection` sebelumnya menyisakan tag `</article>` yatim dan slot kosong 50% di sebelah kanan `Kelembapan Tanah` pada `.dash-mid-pair`, sementara `Jumlah Provinsi Terdampak` dan `Buat Laporan Bencana` masih berada pada baris bawah 2 kolom terpisah serta timestamp cuaca BMKG menampilkan string ISO mentah.
- **Berkas berubah:** `resources/views/partials/dashboard-home.blade.php`, `public/css/siaganow-design.css`, `resources/js/app.js`, `public/build/*`.
- **Perilaku dipertahankan:** Seluruh kontrak DOM/ARIA/XPath (`<span class="dash-pin">`, `<span class="dash-stat-mark" aria-hidden="true"><svg viewBox="0 0 24 24"`, tautan tunggal `/berita-kebencanaan`, isolasi cuaca/peringatan/simulasi, Dual Light/Dark Mode, latar kontur topografi animasi, navbar sticky 3 zona, radius `12/8/6 px`, dan ketiadaan Donasi).
- **Verifikasi aktual:** `npm run build` exit 0 (`434 ms`); `node --test tests/browser/*.test.cjs` `52/52` lulus; PHPUnit (`HomepageDataIsolationTest`, `DemoNewsTest`, `NewsNavigationTest`) `14/14` lulus (`174` asersi); Chrome CDP headless pada `http://127.0.0.1:18712/` memeriksa Dark & Light Mode × `1920/1440/768/390 px` (0 console error, 0 overflow, `primaryBottom == asideBottom` di `1920px` [`1019 == 1019`] & `1440px` [`1043 == 1043`], `soilHeight == simStatsHeight`, dan seluruh kartu terlihat penuh pada `390px`).
- **Batasan & keamanan:** Verifikasi live dijalankan pada salinan demo terisolasi `demo11` (`http://127.0.0.1:18712`, mode cuaca simulasi). Database aktif port `8000` dan Git remote tidak disentuh.

**Audit penyimpanan, 14 Desember 2026 — cleanup COMPLETE, validasi PARTIAL.** Cache kompilasi Flutter/Gradle dan tes menumpuk. Dihapus 5.032 file regeneratif (3.513.110.782 byte), lalu 31 file tes ulang. Optimasi lossless 15 PNG menghemat 1.225.116 byte tanpa perubahan piksel. Lihat STORAGE_CLEANUP_REPORT.md dan STORAGE_CLEANUP_INVENTORY.zip. API, desain, DB aktif, AUD-15, APK dan snapshot dipertahankan. Vite, 68 tes Flutter dan 9 tes API banjir lulus. Laravel 59/61 sebelum dan sesudah, dua mock BMKG memakai URL lama. Debug cocok dengan emulator API 37 yang sudah aktif. Tanpa uji browser, perangkat fisik atau cold start.

Berkas dalam public/images — figma-dashboard-bg.png, figma-education-photo-1.png, figma-education-photo-2.png, figma-indonesia-map.png, figma-landslide-action-heading.png, figma-landslide-banner.png, figma-landslide-bg.png, figma-landslide-hero.png, figma-landslide-info-art.png, figma-landslide-pre-disaster-art.png, figma-landslide-pre-disaster-heading.png, figma-landslide-tips-heading.png, siaganow-auth-background.png, siaganow-bg.png, siaganow-nature-emblem.png. Catatan diperbarui di IMPLEMENTATION_STATUS.md dan IMPLEMENTATION_PROGRESS.md.

**Sinkronisasi konten warga Android dan Laravel (14 Desember 2026) — COMPLETE untuk demo terisolasi, PARTIAL untuk validasi perangkat dan akun menyeluruh.**

- Penyebab dan cakupan. Panduan tersebar di Blade, menu Android belum lengkap, kontrak warga memuat observasi dan analisis internal. Konten bersama, daftar periksa lokal terenkripsi, tab Beranda/Peta/Darurat/Keluarga/Menu, sumber berita dan cuaca, kontak, peringatan serta peta kini terhubung. Akses observasi dan ringkasan admin memakai ai.manage. Tinjauan laporan tetap memakai reports.manage. Alur bukti, idempotensi, pekerjaan AI, kontrol layanan, audit, keanggotaan dan check-in dipertahankan.
- Berkas. Daftar lengkap sumber, pengujian dan catatan ada di C:/College/SiagaNow/BACKEND_CHANGE_REPORT.md. Lihat WEB_MOBILE_CONTENT_MATRIX.csv, CONTENT_SOURCE_MANIFEST.csv dan MOBILE_FEATURE_COMPLETION_TRACKER.csv di repositori Laravel.
- Verifikasi. PHPUnit SQLite in-memory 397 lulus dan pemeriksaan lanjutan 159 lulus dengan cakupan tumpang tindih. Flutter analyzer tanpa isu, 282 tes lulus, APK debug dibangun dan dipasang. Browser 1280×720 dan emulator API 37 1080×2400. Semua 15 tujuan Menu diperiksa termasuk gerbang masuk. Pengiriman foto, replay, riwayat privat, undangan dan check-in diuji melalui API demo 18712. Tidak ada migrasi, perubahan data aktif, commit atau deploy.
- Batas. Belum ada uji perangkat fisik atau alur Android masuk ujung ke ujung. Google Maps dibuka sampai layar sambutan. Data cuaca dan shelter simulasi. Tidak ada klaim kesiapan operasional. Rincian pengujian dan pemulihan di TEST_RESULTS.md serta RESUME_CONTEXT.md.

**Site-Wide Polish & Consistency Sweep — All 16 Public & Resident Routes (13 Desember 2026), COMPLETE untuk demo terisolasi.**
- **Scope:** (1) Eliminasi global seluruh `border-left: 3px–5px` menjadi border keliling `1px` seragam & penghapusan sisa latar gunung di CSS global, (2) Perapatan posisi vertikal `/login` & `/register` dengan overlay header bar atas, (3) Redesign penuh `/notifications`, `/notifications/{event}`, `/profil` (perbaikan kontras Dark Mode), dan `/report/status` ke sistem desain SiagaNow terpadu dengan latar kontur topografi animasi, (4) Audit menyeluruh seluruh 16 rute publik & warga pada Light & Dark Mode di 5 lebar viewport (`1920/1440/768/390/360 px`).
- **Berkas berubah:** `public/css/siaganow-design.css`, `public/css/auth-pages.css`, `resources/views/partials/other-menu.blade.php`, `resources/views/welcome.blade.php`, `resources/views/notifications/index.blade.php`, `resources/views/notifications/show.blade.php`, `resources/views/profil.blade.php`, `resources/views/report-status.blade.php`, `public/build/*`.
- **Verifikasi aktual:** `npm run build` exit 0 (395 ms); `node --test tests/browser/*.test.cjs` 52/52 lulus; PHPUnit 57/57 (831 asersi) lulus; Chrome CDP headless memverifikasi 16 rute × 2 tema × 5 lebar (160/160 lulus sesudah perbaikan lebar header 1920px pada detail notifikasi) dengan 0 console error, 0 overflow, 0 garis kiri tebal, 0 dither canvas, dan latar topografi aktif pada 16/16 rute. Database aktif, admin dashboard, dan `C:\College\SiagaNowMobile` tidak diubah.

**Topographic Background Restoration, Disaster News Thumbnail Fix & Real RSS Feed Upgrade (13 Desember 2026), COMPLETE untuk demo terisolasi.**
- **Scope:** (1) Menghapus `#siaganow-dither-canvas` dari `app.js`, CSS, dan 12 view publik/auth serta memulihkan latar **Topographic Map Contour + Hydrological Radar Pulse + Telemetry Nodes** (`partials/topo-background.blade.php`, GPU `@keyframes`, parallax, Light & Dark Mode), (2) Menghapus fallback thumbnail latar gunung berkabut pada berita dan menggantinya dengan foto bencana nyata (`news-fallback-banjir.jpg`, `news-fallback-longsor.jpg`, `figma-dashboard-news.jpeg`), (3) Mengupgrade `siaganow:sync-news` dengan `User-Agent` browser, `Http::timeout(15)`, feed RSS Indonesia berfoto (Antara Sumbar/Top/Terkini, SINDOnews Daerah, detikNews, CNN Indonesia, Okezone, Tempo, Republika, Google News), ekstraksi `og:image`, dan peningkatan resolusi gambar.
- **Berkas berubah/baru:** `resources/views/partials/topo-background.blade.php`, `resources/js/app.js`, `public/css/siaganow-design.css`, `public/css/auth-pages.css`, 12 Blade views (`welcome`, `maps`, `risk-check`, `report`, `informasi-banjir`, `informasi-longsor`, `panduan-kesiapsiagaan`, `statistik-kejadian`, `berita-kebencanaan`, `news/show`, `auth/login`, `auth/register`), `public/images/news-fallback-banjir.jpg`, `public/images/news-fallback-longsor.jpg`, `app/Models/NewsArticle.php`, `app/Services/NewsRssSyncService.php`, `config/news_sync.php`, `public/build/*`.
- **Verifikasi aktual:** `npm run build` exit 0 (372 ms); `php artisan siaganow:sync-news --limit=28` pada SQLite demo terisolasi menghasilkan 56 artikel terbit (36 `Banjir`, 6 `Tanah Longsor`, 14 `Kesiapsiagaan`; 24 foto asli penerbit terunduh lokal); Node browser tests 52/52 lulus; PHPUnit terfokus 60/60 (736 asersi) lulus; Chrome CDP headless memverifikasi `/`, `/berita-kebencanaan`, `/berita/{slug}`, `/login`, `/register` pada Light & Dark Mode (1920/1440/768/390/360 px) dengan 0 console error, 0 overflow, 0 dither canvas, 18 contour paths + 2 radar beacons + 5 telemetry nodes, dan 0 gambar latar gunung pada kartu berita. Database aktif port 8000 dan `C:\College\SiagaNowMobile` tidak disentuh.

**Automated Disaster News Aggregator, Editorial News & Auth Redesign (13 Desember 2026), COMPLETE untuk demo terisolasi.**
- **Scope:** (1) Agregasi RSS berita kebencanaan (`Banjir`, `Tanah Longsor`, `Kesiapsiagaan`) ke `news_articles` untuk Web dan API Flutter (`http://10.0.2.2:18712/api/news`), (2) Redesign editorial 2 kolom untuk `/berita-kebencanaan` dan `/berita/{slug}` lengkap dengan filter kategori, **Berita Terbaru**, **Berita Sejenis**, **Berita Lainnya**, dan **Kanal Publikasi Pemerintah**, (3) Redesign `/login` dan `/register` ke SiagaNow Design System terpadu (Light/Dark Mode + Atmospheric Wash + Live Dither Canvas `#siaganow-dither-canvas`).
- **Berkas berubah/baru:** `database/migrations/2026_12_13_000001_add_location_to_news_articles_table.php`, `config/news_sync.php`, `app/Models/NewsArticle.php`, `app/Services/NewsRssSyncService.php`, `app/Console/Commands/SyncDisasterNews.php`, `routes/console.php`, `app/Http/Controllers/NewsPublicController.php`, `app/Http/Controllers/Api/PublicInfoController.php`, `resources/views/berita-kebencanaan.blade.php`, `resources/views/news/show.blade.php`, `resources/views/auth/login.blade.php`, `resources/views/auth/register.blade.php`, `public/css/siaganow-design.css`, `public/css/auth-pages.css`, `tests/Feature/NewsRssSyncTest.php`, `public/build/*`.
- **Perilaku dipertahankan:** Kontrak tautan tunggal `/berita-kebencanaan` pada beranda (`DemoNewsTest`), navigasi `aria-current="page"` / `aria-current="location"` (`NewsNavigationTest`), 12 kunci kontrak `official_source` (`OfficialNewsTest`), isolasi beranda (`HomepageDataIsolationTest`), seluruh field & validasi/throttle autentikasi (`AuthPagesTest`, `AuthThrottleTest`), dan skema pembacaan Flutter (`api_read_contract.dart`, `NewsPage`, `NewsDetailPage`).
- **Verifikasi aktual:** `php artisan siaganow:sync-news` pada SQLite demo terisolasi mengisi 36 artikel terbit (25 `Banjir`, 3 `Tanah Longsor`, 8 `Kesiapsiagaan`) dengan gambar privat lokal + fallback terverifikasi; `/api/news` dengan `Host: 10.0.2.2:18712` mengembalikan URL gambar `http://10.0.2.2:18712/media/berita/{id}` (HTTP 200); `npm run build` exit 0; `node --test tests/browser/*.test.cjs` 52/52 lulus; PHPUnit terfokus (`NewsRssSyncTest`, `DemoNewsTest`, `NewsNavigationTest`, `HomepageDataIsolationTest`, `OfficialNewsTest`, `AdminNewsFileIntegrityTest`, `AuthPagesTest`, `AuthThrottleTest`, `MobileApiTest`) 60/60 lulus (736 asersi); Chrome CDP headless 40/40 render (`/login`, `/register`, `/berita-kebencanaan`, `/berita/{slug}` × Light/Dark × 1920/1440/768/390/360 px) lulus dengan 0 console error, 0 overflow, 100% gambar termuat, dan `#siaganow-dither-canvas` aktif.
- **Batasan & keamanan:** Migrasi dan sinkronisasi hanya dijalankan pada SQLite demo terisolasi (`%TEMP%\siaganow-demo11\demo.sqlite`, server `http://127.0.0.1:18712`). Database aktif, port 8000, dan `C:\College\SiagaNowMobile` tidak diubah. Pengujian perangkat fisik Android/screen-reader tidak dijalankan pada tugas ini.

**FE-01 — Pilot pemulihan visual (12 Desember 2026), PARTIAL.** Scope: beranda web, dashboard admin dan beranda Android. Akar regresi: hero duplikat mendorong peringatan ke bawah dan panel admin kurang membedakan tindak lanjut. Perubahan web terlingkup pada dua Blade dan dua CSS, dengan data/status/otorisasi tetap dari Batch 12. Chrome 1440 × 900 dan 390 × 844 lulus untuk navigasi peta, shortcut admin, Escape dan gulir tabel dengan keyboard. Laravel 62/832 serta rerun akhir 56/726, Node 52 dan build Vite lulus. SQLite demo terisolasi dipertahankan. Lihat [rekam FE-01](artifacts/FE01/FE01_PROGRESS.md), [hasil tes](artifacts/FE01/TEST_RESULTS.md) dan [Android](artifacts/FE01/ANDROID_ENVIRONMENT_REPORT.md).

**Backend Resume Batch 12 — Pembekuan backend demo (12 Desember 2026).** [Ledger implementasi](docs/IMPLEMENTATION_TRACKER.csv) mencatat 73 COMPLETE, 8 PARTIAL, 21 BLOCKED, 3 WAITING_DEPENDENCY, 4 NO_EVIDENCE dari 109 tugas. Laravel penuh 690 / 6942, fokus 174 / 1440, Node 52. Flutter penuh 278, fokus 178, analyzer tanpa isu. Python 33. Verifikasi runtime Batch 12 menggunakan SQLite demo terisolasi. Kriteria terbuka tercatat pada ledger dan paket Batch 12.

**Backend Resume Batch 11 — Integrasi demo fungsional (12 Desember 2026).** [Ledger implementasi](docs/IMPLEMENTATION_TRACKER.csv) mencatat 73 COMPLETE, 8 PARTIAL, 21 BLOCKED, 3 WAITING_DEPENDENCY, 4 NO_EVIDENCE dari 109 tugas. Laravel penuh 690 / 6942, fokus 121 / 1120, Node 52. Flutter penuh 278, fokus 178, analyzer tanpa isu. Python 33. Verifikasi runtime Batch 11 menggunakan SQLite demo terisolasi. Kriteria terbuka tercatat pada ledger dan paket Batch 11.

**Backend Resume Batch 10 — Kontrol akses dan kebijakan produk (12 Desember 2026).** [Ledger implementasi](docs/IMPLEMENTATION_TRACKER.csv) mencatat 73 COMPLETE, 8 PARTIAL, 21 BLOCKED, 3 WAITING_DEPENDENCY, 4 NO_EVIDENCE dari 109 tugas. Laravel penuh 688 / 6921, fokus 122 / 1497, Node 52. Flutter penuh 276, fokus 176, analyzer tanpa isu. Python 33. Bukti MySQL hanya berlaku untuk instance disposable. Kriteria terbuka tercatat pada ledger dan paket Batch 10.

**Backend Resume Batch 09 — Pemulihan database dan migrasi (12 Desember 2026).** [Ledger implementasi](docs/IMPLEMENTATION_TRACKER.csv) mencatat 69 COMPLETE, 6 PARTIAL, 27 BLOCKED, 3 WAITING_DEPENDENCY, 4 NO_EVIDENCE dari 109 tugas. Laravel penuh 675 / 6757, fokus 87 / 914, Node 52. Baseline Flutter Batch 08 adalah 276 tes dengan analyzer bersih. Bukti MySQL hanya berlaku untuk instance disposable. Kriteria terbuka tercatat pada ledger dan paket Batch 09.

**Backend Resume Batch 08 — MySQL dan lifecycle laporan (12 Desember 2026).** [Ledger implementasi](docs/IMPLEMENTATION_TRACKER.csv) mencatat 67 COMPLETE, 7 PARTIAL, 27 BLOCKED, 4 WAITING_DEPENDENCY, 4 NO_EVIDENCE dari 109 tugas. Laravel penuh 671 / 6740, fokus 150 / 1412, Node 52, Flutter penuh 276, fokus 74, analyzer tanpa isu. Bukti MySQL hanya berlaku untuk instance disposable. Kriteria terbuka tercatat pada ledger dan paket Batch 08.

## Backend Resume Batch 06 — Konfigurasi dan build (12 Desember 2026)

- Status dan bukti 109 tugas tercatat pada [ledger implementasi](docs/IMPLEMENTATION_TRACKER.csv). Rekonsiliasi Batch 06 menghasilkan 58 COMPLETE, 10 PARTIAL, 33 BLOCKED, 4 WAITING_DEPENDENCY, 4 NO_EVIDENCE.
- Laravel penuh 638 / 6439, fokus 72 / 789, Node 52, Flutter penuh 275, fokus 175, analyzer tanpa isu. Batch 05 tetap menjadi baseline historis yang diterima. Bukti emulator API 37 Batch 04 hanya berlaku untuk skenario sintetis yang dicatat pada batch tersebut.
- Tile Flutter memakai konfigurasi bersama. Build Vite diperiksa dalam workspace disposable. Status tiap tugas, batas build/setup, dan integritas status laporan tersedia di paket BACKEND_RESUME_BATCH06_20261212_083139. G-MYSQL dan kebijakan transisi/disclosure tetap terbuka. Tidak ada validasi produksi atau perangkat fisik baru.

## Backend Resume Batch 05 — Integritas AI dan analisis laporan (12 Desember 2026)

- Toleransi gauge divalidasi sebelum inferensi. Admission satu worker membatasi pembacaan frame dan mempertahankan slot selama thread inferensi masih berjalan. Browser membatasi callback pada generasi aktif dan ingest Laravel mengecek operator grant. SQLite dan Python memakai fixture sintetis.
- RiskCheckController menambahkan koordinat pada receipt pending terkonfirmasi. DisasterReportController memisahkan konfigurasi AI dari status tersimpan. Kontrak lama, cursor, idempotensi, model dan ambang ilmiah tetap berlaku. File lengkap tercatat dalam CHANGED_FILES.csv.
- Laravel penuh 636 tes/6404 asersi, fokus 122/1320, Node 52, Flutter penuh 268, fokus 164, analyzer tanpa isu, Python penuh 31 dan fokus gauge 10/pipeline 8. Tidak ada inspeksi kamera nyata, uji native, FCM, penyedia model live atau MySQL aktif. Batch PARTIAL untuk batas toleransi dan kebijakan health live. Paket checkpoint BACKEND_RESUME_BATCH05_20261212_004834 siap untuk review.

## Backend Resume Batch 03 — Kontrak API dan reliabilitas Android (11 Desember 2026)

- COMPLETE untuk kriteria sintetis AUD-15; siap untuk tinjauan independen. API berita menyertakan tanggal asli, jenis arsip dan tautan resmi pada item katalog terverifikasi. Timestamp editorial serta properti respons lama tetap berlaku. Detail web dan Android memperjelas bahwa verifikasi mencakup sumber dan tautan, sementara redaksi SiagaNow mengelola ringkasan.
- Perubahan Laravel pada PublicInfoController, tests/Feature/OfficialNewsTest.php, news/show.blade.php dan docs/API_CONTRACT.md. Perubahan Flutter mencakup parser respons per endpoint, confidence rasio nullable, replay check-in yang dibatasi dan dipisah per akun, serta pembacaan notifikasi dengan retry eksplisit dan penanganan respons sesi lama.
- Laravel 631 tes/6363 asersi, Laravel fokus 53/809, Node 48/48, Flutter penuh 246, fokus 118, analyzer tanpa isu. Smoke APK fixture lolos pada emulator API 37 untuk parsing respons berita cacat dan tampilan arsip resmi. Family dan notifikasi diuji dengan fixture host. APK sintetis memiliki package ID terpisah dan telah dihapus. Tindakan buka URL diuji dengan channel mock; tidak ada pengiriman FCM, uji perangkat fisik, koneksi MySQL, impor aktif, commit, push atau deployment. ZIP BACKEND_RESUME_BATCH03_20261211_231511 berisi daftar file dan batas lengkap.

## Backend Resume Batch 02 — Berita resmi dan rekonsiliasi tracker (11 Desember 2026)

- Ruang lingkup COMPLETE untuk implementasi dan verifikasi Laravel/SQLite terisolasi. Katalog berita resmi memakai tabel dan kontrak yang ada. Sebelumnya sumber bebas tidak membedakan penerbit terverifikasi dan publikasi langsung bisa tersimpan tanpa audit. Katalog offline memvalidasi identitas penerbit, mempertahankan tanggal sumber dan perubahan editorial, serta memisahkan arsip sumber dari status arsip SiagaNow.
- File sumber: config/official_news.php, app/Services/OfficialNewsCatalog.php, app/Console/Commands/ImportOfficialNews.php, app/Models/NewsArticle.php, controller berita admin/publik/API, tampilan daftar/detail dan copy beranda, docs/API_CONTRACT.md, serta tests/Feature/OfficialNewsTest.php. Rute, izin admin, lifecycle file, bentuk API, dan fallback demo tanpa katalog tetap berlaku.
- Verifikasi Laravel 631 tes/6359 asersi, fokus 69 tes/841 asersi, Node 48/48, lint dan diff check. Flutter provenance 10/10 pada salinan terisolasi; baseline penuh 212 tes dan analyzer bersih bersifat historis.
- Tidak ada migrasi atau impor aktif, browser interaktif, emulator, perangkat fisik atau penyedia operasional. G-MYSQL, IMP-02.19 dan dependensi Batch 01 tetap terbuka. Tracker terpulihkan mencakup 109 tugas tanpa menimpa template. Paket bukti BACKEND_RESUME_BATCH02_20261211_194342 siap untuk review independen.

## Redesign Batch 02 — Phase 09 (11 Desember 2026)

- Status COMPLETE untuk cakupan redesign dan verifikasi fixture terisolasi. Browser end-to-end, kamera fisik, dan provider sengaja di luar pengujian.
- CSS admin sebelumnya tertanam di layout, login memakai tema terpisah, dan pemantauan webcam memakai grid lokal. CSS admin bersama, pengelompokan sidebar, akses cepat berbasis izin, pola tabel dan filter, status laporan serta navigasi detail telah diperbarui.
- Berkas: public/css/siaganow-admin.css, resources/views/admin/layout.blade.php, resources/views/admin/dashboard.blade.php, resources/views/admin/auth/login.blade.php, resources/views/admin/partials/nav.blade.php, resources/views/admin/partials/simple-index.blade.php, resources/views/admin/partials/report-status.blade.php, resources/views/admin/reports/index.blade.php, resources/views/admin/reports/show.blade.php, resources/views/admin/ai/webcam.blade.php.
- Chrome 158 rendered 28 baseline and 124 redesigned cases. 56 screenshots cover the dashboard, report list and detail, news list, news create form, user list, mobile drawer, and selected final states. Laravel fokus {"tool":"phpunit","result":"passed","tests":247,"passed":247,"assertions":2372,"duration_ms":101695} Laravel penuh {"tool":"phpunit","result":"passed","tests":627,"passed":627,"assertions":6281,"duration_ms":181311} Node tests 48 / pass 48 / fail 0. Build Vite Passed.
- Rute, izin, CSRF, form, audit dan penanganan webcam dipertahankan. SQLite memori, storage tes dan build eksternal. Website publik diperiksa dengan smoke check. Menunggu review independen.

## Redesign Batch 01 — Phase 07/08 (11 Desember 2026)

- Status PARTIAL — Figma and browser end-to-end forms remain unverified.
- CSS sebelumnya mendefinisikan token di empat tempat. Dashboard sekarang memiliki judul dan aksi utama. Figma tidak tersedia.
- Berkas desain: public/css/siaganow-design.css, public/css/auth-pages.css, resources/views/partials/dashboard-home.blade.php, resources/views/partials/site-navbar.blade.php, resources/views/partials/other-menu.blade.php, resources/views/maps.blade.php, resources/views/informasi-banjir.blade.php, resources/views/report-status.blade.php, docs/SIAGANOW_DESIGN_SYSTEM.md.
- Chrome 158, 35 baseline and 90 redesigned renders, 70 full-page screenshots. Requested widths 1440, 1024, 768, 390 and 360 CSS px. Laravel fokus: {"tool":"phpunit","result":"passed","tests":51,"passed":51,"assertions":555,"duration_ms":26876} Laravel penuh: {"tool":"phpunit","result":"passed","tests":627,"passed":627,"assertions":6281,"duration_ms":282682} Node: tests 48 / pass 48 / fail 0. Vite: Passed.
- Rute, autentikasi, validasi, logika laporan, dan provenans dipertahankan. SQLite dan storage pengujian terisolasi. Admin dan Flutter di luar cakupan. Menunggu review independen.

Seluruh riwayat task-by-task (Phase 27C → B-05) dipindahkan — bukan dihapus — ke `docs/archive/IMPLEMENTATION_PROGRESS.archive.md`. Baca arsip itu hanya ketika detail sebuah task lama diperlukan. Tambahkan entri progress baru langsung di file ini.

## IMP-01.01 — Integritas data korban laporan web (8 Desember 2026)

- Status COMPLETE untuk implementasi dan verifikasi. Menunggu review independen.
- IMP-00.90 mencatat HEAD aktual `15453b804aea8b430d62201915c87702ed244777` dan perubahan awal. Hash aktual berbeda dari referensi historis yang diberikan. Atribut `value="0"` pada kedua input menyebabkan browser mengirim dan meresetnya ke nol.
- `resources/views/report.blade.php` menghapus kedua nilai awal dan memperbarui petunjuk. `tests/Feature/DisasterReportTest.php` menguji markup serta pengiriman web dengan data sintetis melalui route terautentikasi. FormData, batas 0–100.000, otorisasi, respons 201, dan penyimpanan nullable tetap.
- Regresi sebelum perbaikan gagal pada atribut `value`. Sesudah perbaikan, tes terfokus 16/16 (84 asersi) dan suite penuh 112/112 (1110 asersi) pada SQLite memory. Percobaan awal suite penuh terkena dua galat direktori sementara PHP. Pengujian ulang menggunakan direktori sementara terisolasi.
- Chrome headless 158 pada 1280×900 mengonfirmasi nilai awal, FormData, dan tombol Batal dari HTML hasil render Laravel dengan jaringan diblokir. Percobaan pertama gagal saat startup GPU. Tidak ada pengujian perangkat fisik atau alur browser pada server aktif.

## IMP-01.02 — Provenans simulasi notifikasi banjir (8 Desember 2026)

- Status COMPLETE untuk cakupan Laravel. Menunggu review independen. SN-FIND-0002 terjadi karena serializer memberi flag simulasi hanya pada sumber manual, sedangkan payload push juga memberi flag simulasi pada webcam.
- `FloodNotificationProvenance.php`, `FloodAlertEvent.php`, `FloodNotificationCenter.php`, dan `FloodPushService.php` menyelaraskan klasifikasi. Default migrasi `ai_webcam` membutuhkan deteksi terkait dengan flag simulasi untuk klasifikasi positif. Nilai lama tanpa bukti tetap tampil dengan sumber belum terverifikasi dan tidak dikirim ke FCM.
- `notifications/show.blade.php` menampilkan penjelasan bahwa notifikasi bukan peringatan resmi dari serializer tanpa pengulangan. Daftar web memakai body serializer. `docs/API_CONTRACT.md` mencatat perbedaan label sumber, flag REST boolean, dan flag FCM string. Rute, ID event, status, penanda baca, dan struktur payload tetap.
- `NotificationCenterTest.php` memeriksa satu event sintetis per sumber di tiga kanal sekaligus dan membuktikan cakupan sumber legacy. Sebelum patch, lima dari delapan tes gagal sesuai temuan. Setelah patch, tes terfokus 52/52 (398 asersi) dan suite 117/117 (1201 asersi) di SQLite memory dengan FCM dipalsukan.
- Verifikasi web berupa respons Blade yang dirender Laravel. Flutter diperiksa baca saja. Aplikasi masih menebak nilai pada baris metadata sumber di layar detail untuk event lama. Browser, Android, kamera, provider, dan basis data aktif tidak digunakan.

## IMP-01.05 — Asosiasi metadata dan area BMKG CAP (8 Desember 2026)

- Status COMPLETE untuk cakupan Laravel. Menunggu review independen. SN-FIND-0005 mencampur masa berlaku info pertama dengan poligon dari seluruh dokumen, sehingga area yang belum efektif dapat menghasilkan peringatan aktif.
- `WeatherWarningController.php` memakai XPath relatif pada struktur alert, info, area, dan poligon. Hasil mengembalikan deskripsi area dan waktu dari info yang sama, mempertahankan ID alert, dan menghapus hanya entri keluaran yang identik. Struktur tanpa geometri yang dapat diperiksa tetap menghasilkan `unknown` jika tidak ada kecocokan terverifikasi.
- Penyimpanan tetap satu baris per ID untuk satu pasangan info dan area yang dapat direpresentasikan. CAP multikelompok tetap dievaluasi di memori. Baris lama, skema, rute, format respons, kebijakan waktu kosong, dan cache tetap. `docs/API_CONTRACT.md` mencatat semantik hasil ganda dan keterbatasan penyimpanan.
- `WeatherWarningTest.php` mereproduksi cacat AUD-11 dan menguji waktu, beberapa area, poligon ganda, namespace, hasil yang bertumpang tindih, struktur yang tidak didukung, dan penyimpanan lama. Sebelum patch, 7/9 gagal sesuai regresi. Sesudah patch, tes terfokus 9/9 (80 asersi) dan suite 126/126 (1281 asersi).
- Tes memakai SQLite memory, waktu beku, dan respons HTTP sintetis. Web dan Flutter diperiksa baca saja. Tidak ada pemeriksaan browser, perangkat, CAP live, atau database aktif.

## IMP-01.09 — Validasi timestamp CAP BMKG (8 Desember 2026)

- Status COMPLETE untuk cakupan Laravel. Menunggu review independen. SN-FIND-0009 terjadi ketika expiry CAP rusak dianggap tidak memiliki batas akhir dan dapat memicu peringatan aktif.
- `WeatherWarningController.php` memvalidasi kedua batas waktu pada info masing-masing. Parser CAP memerlukan tanggal kalender, waktu dengan presisi detik, serta zona atau offset eksplisit. Batas awal dan akhir inklusif. Data invalid membuat hasil belum lengkap, menghasilkan `unknown` jika tidak ada kecocokan terverifikasi. Validitas tersimpan dalam UTC. Offset respons dan parsing RSS tetap.
- `WeatherWarningTest.php` menambah fixture AUD-10, waktu absen/malformed/terbalik, offset UTC/+07/+08/+09, batas interval, campuran informasi valid dan invalid, RSS, serta riwayat yang tidak ditimpa. Sebelum patch, 19 dari 32 tes gagal. Sesudah patch, 32/32 (208 asersi), suite 149/149 (1409 asersi). Sembilan kasus asosiasi IMP-01.05 tetap lulus.
- `docs/API_CONTRACT.md` mencatat aturan validitas. Tes memakai SQLite memory, waktu beku dan HTTP palsu. Browser, Android, MySQL dan BMKG live tidak diuji. Penanganan expiry cache dan kelengkapan hasil parsial tetap terpisah.

## IMP-01.07 — Validitas cache peringatan BMKG (8 Desember 2026)

- Status COMPLETE untuk cakupan Laravel. Menunggu review independen. SN-FIND-0007 terjadi karena cache dua menit menyimpan hasil akhir, sehingga warning kedaluwarsa tetap aktif dan kandidat mendatang tidak dapat menjadi aktif.
- `WeatherWarningController.php` menyimpan kandidat spasial dan informasi kelengkapan pada kunci titik versi baru. Pemeriksaan waktu inklusif berjalan per permintaan. Struktur cache invalid menghasilkan `unknown`. TTL, validasi CAP per info, aturan penyimpanan, dan UTC tetap.
- `docs/API_CONTRACT.md` menjelaskan `checked_at` sebagai waktu evaluasi serta `fetched_at` sebagai waktu RSS yang berhasil diambil dan diurai. Kegagalan snapshot menghasilkan `fetched_at: null`. Konsumen web dan Flutter diperiksa baca saja.
- `WeatherWarningTest.php` mereproduksi cacat AUD-08 di detik 60 dan menambah tes batas waktu, pergantian kandidat, kelengkapan, TTL, format cache, kegagalan sumber, offset, serta timestamp CAP berulang. Sebelum patch, 10/42 tes gagal. Sesudah patch, 42/42 (306 asersi), suite 159/159 (1507 asersi).
- Pengukuran cache hit memisahkan peristiwa HTTP dan penulisan SQL. Pengujian memakai SQLite memory, cache array, waktu beku, dan respons sintetis. Browser, Android, cache produksi, MySQL, dan BMKG live tidak diuji.

## IMP-01.08 — Validasi struktur RSS BMKG (8 Desember 2026)

- Status COMPLETE untuk cakupan Laravel. Menunggu review independen. SN-FIND-0008 berasal dari XPath global yang menganggap XML non-RSS tanpa item sebagai feed kosong.
- `WeatherWarningController.php` memvalidasi root RSS dan satu channel asli, lalu mengambil hanya item inti di bawahnya. Ekstensi namespace tidak menggantikan field inti. Item salah posisi atau tautan tidak dapat dipakai menandai cakupan belum lengkap. Kunci cache versi baru mengabaikan snapshot lama. TTL, pemeriksaan masa berlaku CAP, dan aturan persistensi tidak berubah.
- `WeatherWarningTest.php` mengadaptasi fixture AUD-08 dan menguji XML lain, HTML/XHTML, namespace, item tidak lengkap, cache lama, serta retry sesudah penolakan. Sebelum patch, 18 dari 69 tes gagal. Sesudah patch, 69/69 (546 asersi), suite 186/186 (1747 asersi).
- `docs/API_CONTRACT.md` mendokumentasikan profil RSS dan perbedaan hasil kosong, tidak lengkap, serta envelope invalid. Verifikasi memakai SQLite memory, cache array, dan HTTP tiruan. Web dan Flutter diperiksa dari kode. Kebijakan kepercayaan URL dan redirect tetap di luar cakupan.

## IMP-01.10 — Kelengkapan dan hasil parsial peringatan BMKG (8 Desember 2026)

- Status COMPLETE untuk cakupan Laravel. Menunggu review independen. SN-FIND-0010 terjadi karena hasil positif yang sah menutupi informasi bahwa detail lain gagal diperiksa.
- `WeatherWarningController.php` menambahkan `completeness`, daftar `failures` dengan kode dan hitungan, serta pesan peringatan parsial. Cache v4 mempertahankan alasan dan kandidat sah sambil mengevaluasi waktu pada setiap request. Status, kode HTTP, urutan warning, TTL dua menit, dan batas 30 detail tetap.
- `WeatherWarningTest.php` menguji hasil lengkap, detail gagal, metadata/geometry invalid, truncation, cache invalid, unavailable, serta batas waktu pada cache parsial. Sebelum patch, 16/85 gagal; sesudah patch, 85/85 (722 asersi), suite 202/202 (1923 asersi). Cache hit transisi melakukan nol HTTP dan nol penulisan SQL.
- `docs/API_CONTRACT.md` mencatat kombinasi status dan satuan alasan. Flutter menampilkan pesan backend untuk peringatan aktif. Risk Check web memakai teks tetap untuk kondisi aktif, dan admin membaca row tersimpan. Ketiga konsumen diperiksa dari kode. Browser, Android, MySQL aktif dan BMKG live tidak diuji.

## IMP-01.06 — Kesegaran periode prakiraan BMKG (8 Desember 2026)

- Status COMPLETE untuk cakupan Laravel. Menunggu review independen. SN-FIND-0006 terjadi karena pemilihan kembali ke periode pertama ketika semuanya kedaluwarsa, parsing permisif, dan cache menyimpan hasil pemilihan lama.
- `BmkgForecastService.php` memvalidasi timestamp, menyimpan periode terurut pada cache file v2, dan memilih ulang maksimum delapan periode pada atau setelah waktu evaluasi. `current` sama dengan entri pertama. Zona lokal perlu offset yang diketahui, dengan pengecualian ADM4 default Padang. `updated_at` hanya diambil dari analysis period terpilih, terpisah dari `fetched_at` dan `checked_at`. TTL 45 menit dan demo berlabel saat pengambilan gagal tetap.
- `BmkgForecastTest.php` mereproduksi expiry dan menguji waktu invalid, offset, urutan, pergantian cache, provider failure dan Home. `MobileApiTest.php` hanya menyesuaikan kunci cache fixture. Tes terfokus termasuk admin dan tes Home existing lulus 22/22 (181 asersi). Suite 219/219 (2058 asersi).
- `docs/API_CONTRACT.md` mencatat zona waktu, status dan metadata freshness. Flutter, web dan admin ditinjau melalui kode dan tes Laravel yang relevan. Android, browser, database aktif dan endpoint BMKG live tidak diuji. Pengelompokan tanggal Flutter dan kebijakan usia publikasi tetap terpisah.

## IMP-01.11 — Privasi lokasi dan log kegagalan cuaca (8 Desember 2026)

- Status COMPLETE untuk cakupan Laravel. Menunggu review independen. SN-FIND-0013 terkonfirmasi saat log lama menyertakan koordinat, teks exception dan URL detail CAP pada kegagalan sintetis.
- `WeatherWarningController.php` mengeluarkan pesan tetap, tahap, dan kode alasan. Status 4xx/5xx diambil dari respons HTTP client saat tersedia. Severity warning/notice dipertahankan. Tidak ada perubahan endpoint, respons, CAP/RSS, cache, atau persistensi.
- `WeatherWarningTest.php` menangkap pesan dan konteks Monolog di memori untuk feed, koneksi, RSS rusak, detail CAP, validitas, cache, hasil parsial dan sukses. Sebelum patch, 9/95 gagal. Sesudah patch 95/95 (847 asersi), suite 229/229 (2183 asersi). Bukti baseline disanitasi sebelum ekspor.
- `docs/API_CONTRACT.md` mencatat minimisasi aplikasi dan batas verifikasi. Access log/proxy, telemetry, dan retensi deployment tetap belum diperiksa. Tidak ada akses atau perubahan log historis.

## IMP-01.12 — Perlindungan Super Admin aktif terakhir (8 Desember 2026)

- Status PARTIAL karena AC-11 menunggu verifikasi target engine. Sebelum patch, CLI dapat mencabut role administrator aktif terakhir dan aturan wildcard HTTP tidak konsisten dengan aturan slug.
- `AdminAccountMutations.php`, `UserController.php`, dan `routes/console.php` menyatukan mutasi HTTP dan CLI. Super Admin operasional adalah akun aktif (termasuk null jika ada data lama) dengan role kanonis `super-admin` dan wildcard. Role wildcard nonkanonis tetap berwenang sesuai model yang ada. Status suspended tidak dihitung. Lock role kanonis mendahului pembacaan ulang aktor, status dan membership. Mutasi dan audit berada pada transaksi yang sama.
- `AdminDashboardTest.php` menguji CLI konfirmasi/batal, penolakan HTTP, backup suspended, recovery, no-op, model stale, otorisasi dan rollback saat audit gagal. Tes terfokus 27/27 (384 asersi), suite 238/238 (2242 asersi), SQLite memory. `docs/API_CONTRACT.md` mencatat semantik dan status verifikasi.
- Harness dua koneksi HTTP/HTTP, CLI/CLI dan HTTP/CLI disiapkan dan lulus pemeriksaan sintaks. MySQL disposable terotorisasi belum tersedia. Database aktif tidak diakses dan tidak ada operasi schema.

## IMP-01.14 — Pembatasan autentikasi (8 Desember 2026)

- COMPLETE untuk Laravel terisolasi. SN-FIND-0029 direproduksi pada POST login web tanpa limiter dan anggaran lintas kanal yang tidak konsisten.
- AppServiceProvider.php dan routes/web.php serta routes/api.php memasang limiter terpisah untuk login dan pendaftaran. Kunci HMAC, batas IP 6 dan pasangan 5 per 60 detik, status 429, Retry-After dan pesan Indonesia. Controller, lookup, sesi dan token tetap.
- AuthThrottleTest.php dan docs/API_CONTRACT.md mencatat regresi dan kontrak. Sebelum patch 0/4, terfokus 43/43 (548), suite 242/242 (2302). SQLite memory dan cache array terisolasi. Browser, Android, proxy dan cache deployment tidak diuji. Gate MySQL IMP-01.12 tetap pending.
- Menunggu review independen.

## IMP-01.16 — Validasi respons geocoder (8 Desember 2026)

- COMPLETE untuk cakupan sintetis. AUD-10 mereproduksi null/blank menjadi nol dan envelope salah menjadi not-found.
- risk-check.blade.php memvalidasi struktur hasil, koordinat finite dan rentang, serta label teks nonblank. Kesalahan memberi umpan balik dan fallback peta tanpa memperbarui lokasi atau menjalankan cek cuaca. Query provider, tampilan peta dan endpoint Laravel tetap.
- geocoder.test.cjs menjalankan blok produksi dengan fetch dan DOM tiruan. Sebelum patch 7/32 lulus. Sesudah patch geocoder 32/32, Node seluruhnya 40/40, Laravel 242/242 (2302 asersi). Browser runtime belum diverifikasi; geocoder/tile/routing live dan DB aktif tidak diakses.
- Menunggu review independen.

## IMP-02.02 — Kebijakan tujuan outbound cuaca (8 Desember 2026)

- COMPLETE untuk kontrol aplikasi. Baseline SN-FIND-0014 mengirim detail sintetis ke origin tidak disetujui melalui HTTP fake.
- BmkgNowcastDestination.php dan WeatherWarningController.php memvalidasi origin HTTPS www.bmkg.go.id, menolak redirect, mempertahankan verifikasi TLS dan timeout, dan menaikkan kunci cache ke v5. Detail yang ditolak tetap dihitung belum terselesaikan.
- WeatherOutboundPolicyTest.php mencatat dispatch dan opsi HTTP. Fixture WeatherWarningTest.php memakai origin sintetis yang disetujui melalui fake. Outbound 17/17 (112), cuaca 112/112 (959), Laravel 259/259 (2414), Node 40/40.
- docs/API_CONTRACT.md mencatat kompatibilitas. Tidak ada provider live atau database aktif yang diakses. DNS, proxy, egress dan kompatibilitas CAP deployment UNVERIFIED. Menunggu review independen.

## IMP-02.01 — Ingest nowcast bersama dan lookup hanya-baca (9 Desember 2026)

- COMPLETE untuk cakupan Laravel terisolasi. SN-FIND-0011 terjadi ketika cache per titik kosong. Dengan 10 detail, tiap cold GET terukur 11 HTTP, 20 SQL dan 10 mutasi tabel cuaca.
- WeatherWarningController.php membaca BmkgNowcastSnapshot.php dan mengevaluasi kandidat melalui BmkgNowcast.php. routes/console.php mendaftarkan refresh tiap menit. Penyimpanan refresh menggunakan file JSON privat dengan publikasi melalui rename dan lock lokal. Kedaluwarsa 120 detik dihitung dari validasi RSS, sebelum detail CAP diminta.
- Refresh mempertahankan kebijakan outbound, metadata CAP per grup, kegagalan parsial, dan upsert satu grup kompatibel untuk admin. GET missing/stale mengembalikan unknown/unavailable, dan GET segar menghitung ulang geometri serta validitas. Tidak ada akses ke cache titik lama.
- WeatherWarningTest.php dan WeatherOutboundPolicyTest.php memakai refresh eksplisit. SharedNowcastTest.php dan UsesIsolatedNowcastStorage.php menguji command, scheduler, overlap, kegagalan publikasi dan pengukuran. docs/API_CONTRACT.md mencatat semantik. Cuaca 117/117 (1053), Laravel 264/264 (2508), Node 40/40.
- Pemeriksaan web dan Flutter dari sumber. Tidak ada browser runtime, perangkat, provider live atau database aktif. Penyimpanan lintas host, cron deployment, dan kompatibilitas provider live UNVERIFIED. Menunggu review independen.

## IMP-02.18 — Koordinasi cache dan refresh cuaca (9 Desember 2026)

- COMPLETE untuk Laravel dan filesystem lokal yang diuji. SN-FIND-0075 pada nowcast telah dipisah oleh IMP-02.01; baseline IMP-02.18 mereproduksi forecast cache miss ganda dan budget serial nowcast 252 detik.
- BmkgNowcastBudget.php dan BmkgNowcast.php menambahkan deadline 110 detik, timeout yang menyusut, failure count budget, serta penolakan snapshot expired atau lebih lama. BmkgNowcastSnapshot.php mengulang rename atomik secara terbatas jika Windows menahan file.
- BmkgForecastService.php mengunci per ADM4 pada cache file, mengecek ulang cache, dan membatasi wait monotonik dua detik. TTL 45 menit dan fallback demo eksplisit saat kegagalan provider tetap. Pada timeout lock tanpa data tersedia, status unavailable.
- WeatherCoordinationTest.php dan docs/API_CONTRACT.md mencatat pengujian dan kontrak. Enam skenario dua proses PHP lokal lulus. Fokus 142/142 (1240), Laravel 269/269 (2538), Node 40/40. Cold/warm GET tetap nol HTTP dan nol SQL.
- Tidak ada browser runtime, emulator, perangkat, provider live atau database aktif. Cron dan filesystem deployment lintas host UNVERIFIED. Menunggu review independen.

## IMP-02.03 — Semantik HTTP status baca notifikasi (9 Desember 2026)

- COMPLETE untuk cakupan Laravel terisolasi. SN-FIND-0015 direproduksi pada dua event sintetis. GET dan HEAD detail masing-masing membuat satu marker dan menurunkan unread; daftar GET sudah read-only.
- NotificationCenterController.php mengambil status baca milik pengguna dengan loadExists. routes/web.php dan notifications/show.blade.php menambahkan POST sesi aktif dengan token CSRF serta redirect 303. Visibilitas sumber, marker per pengguna dan timestamp asli tetap melalui service yang sama.
- NotificationCenterTest.php mempertahankan cakupan provenance manual/YOLO/AI; NotificationReadSemanticsTest.php mencakup GET/HEAD, POST, CSRF middleware, user_id payload, otorisasi, invalid event dan idempotensi lintas web/API. docs/API_CONTRACT.md mencatat semantik. Fokus 30/30 (444), Laravel 273/273 (2606), Node 40/40.
- Flutter ditelusuri dari sumber. Browser runtime, perangkat dan konkurensi MySQL deployment belum diverifikasi. Tidak ada akses DB aktif, migrasi, push live, commit atau deployment. Menunggu review independen.

## IMP-02.04.1 — Paginasi notifikasi Laravel dan web (9 Desember 2026)

- COMPLETE untuk cakupan Laravel terisolasi. SN-FIND-0016 direproduksi sebagai 100 item dari 150 unread tanpa cursor. AUD-08 mencatat pola sama pada 101.
- FloodNotificationCenter.php memakai cursor waktu/UUID dan batas query. Controller API menambah cursor dan mempertahankan kontrak lama. NotificationCenterController.php dan Blade index/detail memakai halaman 30 dan mempertahankan konteks saat baca. Filter sumber, unread global, status baca per pengguna dan POST eksplisit dipertahankan.
- NotificationPaginationTest.php menelusuri 450 event bertimestamp identik dan mengukur dua sampai tiga kueri per halaman. Pinjaman tabel SQLite temporer memverifikasi corner case waktu null tanpa mengubah skema aplikasi. docs/API_CONTRACT.md mencatat kontrak dan hasil. Fokus 37/37 (677), Laravel 280/280 (2839), Node 40/40.
- Hash IMP-02.03 terkonfirmasi berbeda hanya karena normalisasi CRLF ke LF pada dua salinan ZIP. Bukti baru menyertakan salinan sumber byte identik dengan manifest. Tidak ada provider live, DB aktif, migrasi, perubahan Flutter, commit atau deployment. Browser, Android dan query plan MySQL UNVERIFIED. Parent IMP-02.04 PARTIAL sampai IMP-02.04.2 terverifikasi. Menunggu review independen.

## IMP-02.05.1 — Paginasi riwayat laporan Laravel (9 Desember 2026)

- COMPLETE pada Laravel terisolasi. SN-FIND-0017 direproduksi sebagai 50 dari 120 laporan milik akun aktif tanpa navigasi lanjutan. Laporan akun kedua sudah tersaring pada baseline.
- DisasterReportController.php menambahkan pagination API per_page 1–100, default 50, keyset created_at/ID, dan penanganan waktu null. Filter owner, jumlah korban null/zero, dan proyeksi AI/no-evidence tetap. Web report/status, admin detail, dan POST receipt tetap melalui alur yang sama.
- ReportHistoryPaginationTest.php menguji 120 dan 365 laporan, cursor tampered/lintas pengguna, GET/HEAD dan query materialization. docs/API_CONTRACT.md mencatat kontrak. Fokus 75/75 (1125), Laravel 287/287 (3011), Node 40/40. Query plan MySQL, browser dan emulator/perangkat belum diverifikasi.
- Tidak ada DB aktif, migrasi, perubahan Flutter, commit, push, atau deployment. Parent IMP-02.05 PARTIAL sampai Flutter IMP-02.05.2 terverifikasi. Menunggu review independen.

## IMP-02.06 — Zona waktu kejadian laporan (9 Desember 2026)

- PARTIAL. SN-FIND-0019 direproduksi: parser lama mengabaikan offset dan memakai default PHP. Submit 09:00 WIB pada baseline aplikasi UTC tersimpan sebagai 09:00 UTC.
- DisasterReportController.php dan ReportEventTime.php memvalidasi offset eksplisit dan menormalisasi kejadian pada presisi menit. DisasterReport.php memastikan cast occurred_at memakai UTC. Omission lama mempertahankan UTC sebagai kompatibilitas, tanpa klaim zona kejadian. Tidak ada rewrite historis, perubahan skema, perubahan created_at/updated_at atau konfigurasi global.
- Blade report menambahkan WIB/WITA/WIT. Riwayat dan detail admin menampilkan UTC. Direktif Blade yang berdempetan pada baseline admin dipisah agar tampilan detail dapat diverifikasi.
- ReportEventTimeTest.php dan docs/API_CONTRACT.md mencatat kontrak dan bukti. Fokus 89/89 (1020), Laravel 308/308 (3139), Node 40/40. Zona waktu legacy tidak dapat direkonstruksi, MySQL dan browser/perangkat UNVERIFIED. Tidak ada DB aktif, migrasi, perubahan Flutter, commit, push atau deployment. Menunggu review independen.

## IMP-02.08 — Integritas penyimpanan bukti laporan (9 Desember 2026)

- COMPLETE untuk Laravel terisolasi. SN-FIND-0021 / SN-REG-0021 direproduksi sebagai HTTP 201, laporan dan AI row dibuat, evidence_paths berisi boolean false dan tidak ada file.
- ReportEvidenceStorage.php memberi direktori privat eksklusif per percobaan, memeriksa return path dan keberadaan file, serta melakukan kompensasi terukur pada kegagalan sebelum commit. DisasterReportController.php menyiapkan file sebelum transaksi laporan/AI, mempertahankan bukti setelah batas commit, dan memakai diagnosis aman.
- ReportEvidenceIntegrityTest.php mencakup false, exception, partial write, collision, cleanup gagal, rollback SQL dan dispatch failure. docs/API_CONTRACT.md mendokumentasikan semantik receipt. Fokus 108/108 (1189), Laravel 325/325 (3303), Node 40/40.
- Tidak ada DB aktif, migrasi, akses bukti nyata, provider live, perubahan Flutter, commit, push atau deployment. MySQL/storage deployment, browser dan perangkat UNVERIFIED. HTTP 500 setelah commit dapat tetap terjadi; handoff IMP-02.09 dan IMP-02.07. Menunggu review independen.

## IMP-02.09 — Receipt laporan dan dispatch pascacommit (9 Desember 2026)

- COMPLETE untuk Laravel terisolasi. SN-FIND-0022 / SN-REG-0022 direproduksi dengan dispatcher exception dan committed observer exception setelah commit top-level SQLite. Kedua baseline memberi 500 meski report, analysis dan file tersedia.
- DisasterReportController.php menggunakan callback afterCommit sebagai konfirmasi, dan ReportAnalysisPreparation.php memisahkan kesiapan/dispatch dari receipt 201. Commit tak terkonfirmasi memberi 503 aman dan mempertahankan bukti. Analysis processing/completed tidak ditimpa saat outcome dispatch tidak diketahui. Report Blade memberi umpan balik singkat tentang review manual.
- ReportPostCommitReceiptTest.php mencakup transaksi top-level, nested commit/rollback, stale callback, worker sync dan persiapan gagal. ReportEvidenceIntegrityTest.php mempertahankan cek bukti dan mengubah ekspektasi receipt pada dua kasus yang sudah committed. docs/API_CONTRACT.md mendokumentasikan kontrak.
- Fokus 124/124 (1397), Laravel 341/341 (3511), storage 17/17 (164), Node 40/40. MySQL, broker/queue/provider live, browser dan perangkat UNVERIFIED. Tidak ada DB aktif, migrasi, real evidence, perubahan Flutter, commit, push atau deployment. Menunggu review independen.

## IMP-02.07.1 — Idempotensi laporan durable (10 Desember 2026)

- COMPLETE untuk Laravel/SQLite terisolasi yang diotorisasi. SN-FIND-0020 / SN-REG-0020 baseline IMP-02.07 menghasilkan dua report/AI/file/dispatch untuk retry identik.
- Migrasi report_submission_keys dan service fingerprint/idempotency menambah claim unik owner/operation/key, HMAC berversi dengan key ring terpisah, replay 200, konflik 409 dan tombstone 410. Controller mengklaim sebelum storage dan mengikat report/analysis dalam transaksi, mempertahankan proteksi evidence dan receipt afterCommit.
- ReportSubmissionIdempotencyTest.php mencakup 13 skenario, termasuk bukti hilang/commit ambiguity, rotation, konflik file, tombstone, migration rollback dan unrelated SQL error. docs/API_CONTRACT.md mencatat kontrak. Fokus 137/137 (1611), Laravel 354/354 (3725), Node 40/40.
- Tidak ada DB aktif, MySQL, kredensial aktif, real evidence, provider live, migrasi deployment, perubahan Blade/Flutter, commit, push atau deployment. AC-06 dan MySQL UNVERIFIED. Parent IMP-02.07 PARTIAL sampai integrasi konsumen dan konkurensi target terverifikasi. Menunggu review independen.

## IMP-02.10 — Konflik pembuatan grup keluarga (10 Desember 2026)

- COMPLETE untuk cakupan Laravel terisolasi. SN-FIND-0042 / SN-REG-0042 direproduksi dengan insert pemenang pada event creating setelah cek ownership. SQLite menghasilkan pelanggaran unique owner dan HTTP 500 baseline.
- FamilyGroupController.php mengembalikan 409 dengan pesan lama hanya untuk unique owner yang tepat. SQL lain tetap 500 dengan diagnostik bounded tanpa bindings. Winning row, kebijakan owner dan keanggotaan/invite/check-in/reminder terjaga.
- FamilyGroupCreationConflictTest.php membuktikan interleave SQLite, kemenangan utuh, owner terpisah, deletion/recreation, auth/validasi dan kegagalan unrelated. docs/API_CONTRACT.md mencatat 409. Fokus 33/33 (383), Laravel 359/359 (3776), Node 40/40.
- Tidak ada akses database aktif, migration baru, perubahan Flutter, commit, push atau deployment. MySQL/disposable dua koneksi, browser dan perangkat UNVERIFIED. IMP-02.11 tetap terpisah. Menunggu review independen.

## IMP-02.11 — Deduplikasi atomik check-in keluarga (10 Desember 2026)

- COMPLETE untuk Laravel terisolasi. SN-FIND-0043 / SN-REG-0043 direproduksi dengan snapshot anggota yang diambil sebelum check-in pertama. Retry identik menggeser check-in dan pengingat pada baseline.
- FamilyGroupController.php memuat dan mengunci baris anggota pada write connection dalam transaksi sebelum validasi akses dan perbandingan ID terakhir. PATCH pengingat memakai lock yang sama. Kontrak HTTP, aturan akses, dan jadwal UTC 24/168 jam tetap.
- FamilyCheckInAtomicityTest.php mencakup retry segera/tertunda, snapshot usang, A → B → A, konfigurasi pengingat, otorisasi, validasi, dan rollback setelah write. docs/API_CONTRACT.md mendokumentasikan batas replay ID terakhir.
- Fokus 40/40 (456 asersi), Laravel 366/366 (3849 asersi), Node 40/40. Konkurensi MySQL dua koneksi UNVERIFIED pada IMP-10.90. Browser dan perangkat tidak diuji. Database aktif, migrasi baru, Flutter, commit, push dan deployment di luar cakupan. Menunggu review independen.

## IMP-02.12 — Isolasi kegagalan data homepage (10 Desember 2026)

- COMPLETE untuk Laravel terisolasi. SN-FIND-0047 / SN-REG-0047 direproduksi dengan rename flood_alert_events pada SQLite memory. Homepage baseline 500 dan hasil patch 200 dengan pesan ketersediaan.
- routes/web.php mengisolasi QueryException pada lookup simulasi. Koleksi kosong dan query gagal memiliki state berbeda. Kolom render dicek melalui satu query dan provenance admin diverifikasi. Warning simulasi dan shelter memakai pesan tetap. dashboard-home.blade.php menampilkan pesan saat retrieval gagal dan menjelaskan tinggi air null.
- HomepageDataIsolationTest.php mencakup data valid, empty, tabel/kolom hilang, exception query dan aplikasi, prakiraan kedaluwarsa, provenance, guest/signed-in, berita dan link kesiapsiagaan. API mobile dan layanan BMKG/AI tetap.
- Fokus 188/188 (1490 asersi), Laravel 373/373 (3913 asersi), Node 40/40. Skema MySQL target dan browser/perangkat UNVERIFIED. Database aktif, migrasi baru, Flutter, visual redesign, commit, push dan deployment di luar cakupan. Menunggu review independen.

## IMP-02.13 — Budget dan pemulihan job AI laporan (10 Desember 2026)

- COMPLETE untuk Laravel terisolasi. SN-FIND-0049 / SN-REG-0049 dibuktikan lewat fake HTTP yang mencatat 625 detik budget teoretis versus timeout 150 detik. Fixture snapshot processing dan job duplikat menghasilkan tiga panggilan provider baseline.
- AnalyzeReportEvidence.php mengklaim pending/unverified dengan conditional update. Marker internal berbasis identitas delivery menjaga transisi retry, success, failure dan callback. ReportAnalysisBudget.php dan YoloReportAnalysisService.php membatasi HTTP dengan clock monotonik, sampai 20 detik per foto dan connect sampai 5 detik dalam budget 120 detik dengan 10 detik cadangan. Kegagalan parsial tidak memublikasikan deteksi.
- ReportAiAnalysis.php dan routes/console.php merekonsiliasi sampai 100 klaim terputus setelah 10 menit. config/queue.php menyamakan default visibility Database/Redis/Beanstalkd ke 180 detik. docs/YOLO_REPORT_ANALYSIS.md dan docs/API_CONTRACT.md mencatat kontrak, deployment dan batas legacy.
- ReportAiExecutionLifecycleTest.php mencakup worker queue database SQLite dan fixture callback Laravel. ReportPostCommitReceiptTest.php mempertahankan verification after-commit dan mengharapkan status failed saat kegagalan sync yang tidak dapat retry. Fokus 157/157 (1617 asersi), Laravel 386/386 (4016 asersi), Node 40/40.
- Skema baru, data historis, Flutter, database aktif, provider dan broker live, browser/perangkat, commit, push dan deployment di luar cakupan. MySQL, kill/timeout worker nyata dan deployment UNVERIFIED. Menunggu review independen.

## IMP-02.14 — Konsistensi provenance model AI per laporan (10 Desember 2026)

- COMPLETE untuk Laravel terisolasi. SN-FIND-0050 / SN-REG-0050 direproduksi dengan fake model campuran, metadata hilang, dan prefix identik. Baseline menyimpan status completed serta hanya identitas respons pertama.
- YoloReportAnalysisService.php memvalidasi string asli nama/versi tanpa truncation. AnalyzeReportEvidence.php membandingkan pasangan tepat sebelum merge dan memakai analysis_model_metadata_invalid atau analysis_model_mismatch sebagai alasan failure terminal tanpa retry. Budget, atomic claim, fencing dan recovery IMP-02.13 tetap berlaku.
- ReportAiModelProvenanceTest.php mencakup 25 fixture, termasuk mixed queue tanpa retry, admin/API, indeks nonberurutan, zero detection dan stale terminal. Fixture lama memasok model valid dan mempertahankan perilaku service, lifecycle dan receipt yang diuji. docs/YOLO_REPORT_ANALYSIS.md dan docs/API_CONTRACT.md mendokumentasikan kontrak.
- Fokus 182/182 (1883 asersi), Laravel 411/411 (4282 asersi), Node 40/40. Provider, bobot model dan validasi ilmiah UNVERIFIED. Database aktif, schema baru, koreksi historis, Flutter, browser/perangkat, commit, push dan deployment di luar cakupan. Menunggu review independen.

## IMP-02.16 — Integritas file dan database berita admin (10 Desember 2026)

- COMPLETE untuk Laravel terisolasi. SN-FIND-0058 / SN-REG-0058 menunjukkan replacement false menghasilkan redirect sukses dengan path 0, exception merusak referensi file lama, dan delete gagal meninggalkan audit sukses.
- NewsController.php dan AdminNewsMutation.php menyimpan gambar pada path unik sebelum transaksi, memuat row terkini dengan lock, mengikat audit keberhasilan pada mutasi, dan membersihkan file terkelola tanpa referensi setelah commit. AdminAuditLogger.php menyediakan pemeriksaan persistensi yang dipakai pada mutasi berita ini. Outcome ambigu memberi 503 dan mempertahankan kedua file. Form admin menegaskan penghapusan artikel tanpa menjanjikan penghapusan file yang mungkin masih dipakai.
- AdminNewsFileIntegrityTest.php mencakup commit SQLite nyata, simulasi storage/DB/audit failure, referensi bersama, commit ambigu, perubahan bersaing, otorisasi dan kontrak publik. Fokus 95/95 (1054 asersi), Laravel 433/433 (4507 asersi), Node 40/40.
- Cleanup konservatif mempertahankan file legacy yang kepemilikannya tidak terbukti. MySQL dua koneksi dan browser/perangkat UNVERIFIED. Tidak ada akses database/gambar aktif, migrasi baru, koreksi historis, Flutter, commit, push atau deployment. Menunggu review independen.

## IMP-03.01 — Validasi geometri zona bahaya admin (10 Desember 2026)

- COMPLETE untuk Laravel terisolasi. SN-FIND-0036 / SN-REG-0036 menunjukkan empat GeoJSON invalid masuk database dan menghasilkan zone.created.
- HazardGeometryValidator.php memvalidasi struktur Polygon/MultiPolygon, koordinat finite, closure, orientasi fleksibel, hole containment, self-intersection, dan overlap komponen. HazardZoneController.php memakai validator sebelum create/update dan audit. Tidak ada koordinat yang diperbaiki. Validation tidak mengubah scientific verification atau jalur verifikasi terpisah.
- Batas 64 KiB, 16 polygon, 32 cincin, 1024 posisi, dan 150000 pemeriksaan topologi. Kebijakan planar menolak kontak batas dan geometri kutub atau antimeridian yang ambigu. HazardZoneGeometryTest.php memeriksa 65 kasus, termasuk fitur valid, resource bound, admin, map view data dan invalid update. Fixture admin positif memakai Polygon yang valid.
- Fokus 124/124 (1131 asersi), Laravel 498/498 (4903 asersi), Node 40/40. Benchmark sintetis dekat cap mencatat median sekitar 57 ms ketika diterima dan 68 ms ketika cap menghentikan kerja. Topologi sferis, data aktif, browser/perangkat UNVERIFIED. Tidak ada migrasi baru, Flutter, dependency baru, commit, push atau deploy. Menunggu review independen.

## IMP-03.02 — Integritas verifikasi per revisi (10 Desember 2026)

- COMPLETE untuk Laravel terisolasi. SN-FIND-0037 / SN-REG-0037 mereproduksi empat entitas yang tetap terverifikasi dan terlihat setelah perubahan material.
- VerificationRevision.php mengunci row di write connection, membandingkan field material yang dinormalisasi, dan memvalidasi fingerprint isi pada verify. HazardZoneController.php, ShelterController.php, AlertController.php dan AffectedRoadController.php mengikat mutasi serta audit dan menerapkan eligibility masing-masing. Form admin memasukkan token yang merepresentasikan isi tersimpan dan menjaga presisi detik. Geometri legacy diverifikasi ulang melalui validator IMP-03.01. Shelter memakai verified_by yang sudah ada dalam source migration.
- VerificationRevisionTest.php menguji no-op, update/verification, rollback audit, visibility, stale review pada detik yang sama, dan fixture interleave sebelum lock. Fixture existing diperbarui untuk prasyarat token. Fokus 155/155 (1516 asersi), Laravel 529/529 (5288 asersi), Node 40/40.
- MySQL/InnoDB, status aktif, browser/perangkat UNVERIFIED. Fingerprint isi tidak membedakan kejadian A→B→A. Tidak ada migrasi baru, perubahan historis, Flutter, commit, push atau deploy. Menunggu review independen.

## IMP-03.03 — Penutupan formal verifikasi aktor shelter (10 Desember 2026)

- COMPLETE untuk Laravel terisolasi. SN-FIND-0038 / SN-REG-0038 ditutup dengan uji tambahan dua admin, spoof rejection dan FK nullable. VerificationRevisionTest.php memakai kembali coverage invalidasi, no-op, stale, rollback, revoke dan authorization dari IMP-03.02. Skema aktif dan aktor historis UNVERIFIED.

## IMP-03.04 — Ranking jarak shelter (10 Desember 2026)

- COMPLETE untuk backend Laravel terisolasi. SN-FIND-0041 / SN-REG-0041 menunjukkan ID 21 hilang pada baseline dan kembali sebagai hasil pertama setelah ranking.
- MapsController.php dan ShelterDistanceRanking.php memvalidasi pasangan latitude/longitude, memindai batch 500 eligible dan menyimpan heap top 20. Haversine memakai km, ID sebagai tie-break. Browse tekstual dan simulasi berlabel tetap untuk request tanpa origin.
- ShelterDistanceRankingTest.php memeriksa ranking, koordinat, filter, privasi dan beban 21/100/1000/10000 kandidat. VerificationRevisionTest.php menguji invalidasi eligibility dan pemulihan melalui re-verifikasi. Fokus 180/180 (1672 asersi), Laravel 554/554 (5426 asersi), Node 40/40.
- Flutter PARTIAL menunggu integrasi pasangan origin dan konsumsi urutan. MySQL, schema aktif, browser dan perangkat UNVERIFIED. Tidak ada migrasi, Flutter source, data aktif, commit, push atau deploy. Menunggu review independen.

## IMP-03.06 — Status efektif peringatan admin

- IMP-03.06 — Status efektif peringatan admin (10 Desember 2026), COMPLETE untuk Laravel terisolasi. SN-FIND-0064 / SN-REG-0064. Status tersimpan dan kelayakan publik tampil terpisah. Batas inklusif dan aktivasi terjadwal tetap. Fokus 112/112 (1294 asersi), Laravel 557/557 (5481 asersi), Node 40/40. MySQL, browser dan perangkat UNVERIFIED.
- AdminAlert, controller daftar/detail, API, Blade status dan dashboard memakai status efektif dengan presisi detik. AdminAlertEffectiveStatusTest membuktikan kondisi temporal, verifikasi, read-only GET dan aktivasi. Tidak ada akses database aktif, migrasi, Flutter, commit, push atau deploy. Menunggu review independen.

## IMP-04.02 — Layer zona bahaya publik (10 Desember 2026)

- COMPLETE untuk Laravel SQLite dan Chrome offline. Baseline SN-REG-0039 memilih zona sintetis terverifikasi dan mengirimkannya ke Blade tanpa menggambar layer. PublicHazardOverlay.php membatasi evaluasi pada 40 kandidat dan menyaring geometri legacy melalui validator IMP-03.01. MapsController.php mengisolasi query zona dari shelter. maps.blade.php dan public/js/hazard-overlay.js menggambar layer GeoJSON, menampilkan provenance dan status cakupan, serta menyediakan toggle.
- Eligibility memakai verified_at. Invalidasi pada edit material dan re-verifikasi tetap melalui IMP-03.02. Demo mode tidak membuat zona contoh. Sumber tercatat tampil apa adanya, URL dibatasi HTTP(S), dan popup memakai textContent. Severity mengikuti kategori admin. Peta tidak menetapkan kondisi aman atau akses evakuasi.
- PublicHazardOverlayTest.php, hazard-overlay.test.cjs dan suite terkait memverifikasi seleksi, batas, provenance, XSS, dan kompatibilitas shelter. Fokus SQLite 171/171 (1470 asersi), penuh 561/561 (5521 asersi), Node 42/42. Chrome offline dengan Leaflet 1.9.4 lulus pada 1280×900 dan 390×844.
- MySQL target, Flutter/Android, provider live dan validasi ilmiah UNVERIFIED. Paritas Flutter dan validasi ilmiah tetap terpisah. Tidak ada perubahan skema aplikasi, akses database aktif, commit, push atau deployment. Menunggu review independen.

## IMP-04.04 — Konsistensi navigasi berita (10 Desember 2026)

- COMPLETE untuk Laravel SQLite dan Chrome offline. Baseline SN-REG-0083 mengonfirmasi bahwa `news.show` belum mengaktifkan Other. Tautan menuju daftar pada detail juga memiliki `aria-current="page"`.
- `site-navbar.blade.php` menghitung status bagian bersama untuk daftar dan detail. `other-menu.blade.php` memakai status itu untuk kelas aktif dan membedakan `aria-current="page"` pada daftar dari `aria-current="location"` pada detail. Kontrak rute, autentikasi, publikasi, interaksi menu, serta CSS tetap.
- `NewsNavigationTest.php` mencakup daftar, detail terbit, draf, artikel terjadwal, slug hilang, homepage, dan empat halaman kesiapsiagaan. Laravel fokus 34/34 (426 asersi), penuh 564/564 (5602 asersi), Node 42/42. Chrome 158 offline memeriksa layout desktop dan mobile, warna aktif, disclosure, Escape dan fokus, klik luar, serta aktivasi tautan pada viewport aktual 1262 dan 504 px.
- Perangkat fisik, pembaca layar, dan browser lain UNVERIFIED. Tidak ada akses database aktif, perubahan skema aplikasi, perubahan Flutter, commit, push atau deployment. Menunggu review independen.

## IMP-05.03 — Reliabilitas logout admin (10 Desember 2026)

- Status COMPLETE untuk Laravel terisolasi. SN-FIND-0027 / SN-REG-0027, menunggu review independen. Trigger SQLite menggagalkan INSERT audit. Logout awal memberi HTTP 500 dan cookie lama masih membuka dashboard dengan HTTP 200.
- `app/Http/Controllers/Admin/AdminAuthController.php` menyimpan ID aktor sebelum logout guard, invalidasi sesi dan rotasi CSRF. `app/Services/AdminAuditLogger.php` menerima ID eksplisit. Setelah operasi keamanan, kegagalan audit mencoba satu warning konstan. Bila fallback juga gagal, logout tetap berhasil dan diagnostik tidak terjamin.
- `tests/Feature/AdminLogoutTest.php` menguji audit normal, kegagalan audit dan fallback, pengecualian guard/handler, remember-me, token API, middleware CSRF dan akses dengan cookie lama. Redirect, pesan sukses, metode rute, dan pemeriksaan akun tetap kompatibel.
- Baseline terisolasi gagal sesuai reproduksi (exit 1, 1 tes, 7 asersi). Fokus 104/104 (1451 asersi), penuh 571/571 (5709 asersi), Node 42/42 (exit 0). Pengujian menggunakan SQLite in-memory dengan sesi array. Store deployment, browser dan perangkat fisik belum diverifikasi. IMP-05.01 dan IMP-05.02 tetap merupakan pekerjaan terpisah.

## IMP-05.04 — Ketahanan dashboard dan integritas metrik (10 Desember 2026)

- Status COMPLETE untuk Laravel terisolasi dan Chrome offline. SN-FIND-0048 / SN-REG-0048. Kegagalan SELECT berita sintetis membuat alur lama mengembalikan HTTP 500.
- DashboardController.php mengisolasi QueryException per sumber dan menghapus kueri latestDetection yang tidak dipakai. dashboard.blade.php membedakan angka nol, hasil kosong dan data tidak tersedia serta mempertahankan label simulasi AI. Total inventaris, scope alert, autentikasi, izin, rute dan GET baca-saja dipertahankan.
- AdminDashboardResilienceTest.php mencakup skenario sehat, kosong, 11 injeksi luaran mandiri, tiga kegagalan simultan, exception tak terduga dan akses. Fokus 176/176 (1978 asersi), penuh 587/587 (5940 asersi), Node 42/42. SQLite in-memory merekam sehat 14 → 12 percobaan, tanpa operasi tulis domain atau panggilan provider pada dashboard.
- Chrome offline menguji sembilan render sintetis, dengan viewport aktual 1262×748 dan 504×748. MySQL, sesi produksi dan perangkat fisik belum diverifikasi. IMP-05.01 dan IMP-05.05 tetap pekerjaan terpisah. Menunggu review independen.

## IMP-05.05 — Kesegaran cuaca admin dan kedaluwarsa peringatan (10 Desember 2026)

- Status PARTIAL pada integritas storage pra-tes. Implementasi dan verifikasi Laravel terisolasi serta Chrome offline lulus. SN-FIND-0073 / SN-REG-0073. Fixture awal memberi HTTP 200 tetapi Blade hanya menampilkan waktu efektif. Prakiraan expired-only sebelumnya sudah diperbaiki melalui IMP-01.06; aturan lama digunakan kembali.
- DashboardController.php, admin/weather.blade.php, BmkgNowcast.php dan BmkgForecastService.php menampilkan validitas, umur dan kelengkapan snapshot, provenance prakiraan dan fallback independen. Tetap GET baca-saja untuk data domain, izin alerts.manage, dan 15 baris per halaman. Scheduler dan API publik mempertahankan kontrak.
- AdminWeatherFreshnessTest.php menguji batas inklusif, UTC, snapshot segar/parsial/kedaluwarsa/rusak, persistensi multi-area, cache prakiraan, diagnostik, izin dan paginasi. Fokus 218/218 (2173 asersi), penuh 606/606 (6087 asersi), Node 42/42 dan sembilan render Chrome offline pada 1262×748 dan 504×748.
- Percobaan awal salah memanggil setup trait dan menulis fixture sintetis ke path snapshot dan cache lokal repositori. Snapshot yang teridentifikasi sebagai fixture, file lock kosong yang baru, serta cache fixture dipindahkan secara reversibel ke direktori karantina workspace yang berada di luar paket bukti. Hash snapshot lokal pra-tes tidak tersedia, sehingga keberadaan atau isi snapshot sebelum percobaan pertama tidak bisa dikonfirmasi. Pengulangan mengisolasi ulang storage Laravel dan cache forecast. Pemeriksaan akhir memastikan ketiga path fixture lokal tidak muncul kembali. Seluruh SQL memakai SQLite in-memory.
- Provider live, MySQL, penjadwal deployment, dan perangkat fisik belum diverifikasi. Menunggu review independen.

## IMP-05.05.1 — Integritas runtime storage dan isolasi tes (10 Desember 2026)

- COMPLETE untuk containment dan hardening. Snapshot, lock nowcast dan cache forecast karantina tidak berubah. Jalur operasional yang diperiksa bersih dari file fixture, dengan residu direktori lock kosong yang dipertahankan. Snapshot asli pra-insiden tidak dapat direkonstruksi dari bukti yang tersedia. Parent IMP-05.05 tetap PARTIAL untuk AC-19 historis.
- Override setUp melewati hook trait; hook lama pun baru mengalihkan root setelah Laravel memuat konfigurasi. Perubahan pada TestCase.php, IsolatedTestStorage.php dan UsesIsolatedNowcastStorage.php memindahkan isolasi ke bootstrap, memvalidasi koneksi SQLite in-memory, cache, lock dan ownership. AdminWeatherFreshnessTest.php dan WeatherCoordinationTest.php memakai bootstrap bersama. RuntimeStorageIsolationTest.php menguji guard, sentinel disposable serta dua proses bersamaan.
- Isolasi 7/7 (39 asersi), fokus 234/234 (2258 asersi), penuh 613/613 (6126 asersi), Node 42/42. Reproduksi trait lama di root disposable lulus. Manifest runtime sama setelah tiap tahap. Kode cuaca produksi cocok dengan parent. Chrome parent tidak dijalankan ulang. Tidak ada pemulihan storage, proses yang dihentikan, atau akses database/provider live. Menunggu review independen.

## IMP-02.07.2 — Integrasi idempotensi pengiriman laporan web (11 Desember 2026)

- **COMPLETE untuk Laravel SQLite terisolasi dan Chrome fixture loopback.** SN-FIND-0020 / SN-REG-0020. Dua POST formulir identik sebelumnya menghasilkan dua laporan, dua file dan dua dispatch AI tiruan. Integrasi memakai key UUID v4 pada multipart serta guard konteks akun form; URL, CSRF, ownership, offset, null dan nol korban, fingerprint, HMAC, retensi, dan API legacy dipertahankan.
- File scoped `resources/views/report.blade.php`, `app/Http/Controllers/DisasterReportController.php`, `public/js/report-submission.js`, dua file regresi dan catatan implementasi. Browser menyimpan UUID saja per akun/tab dan menggunakan kembali key setelah timeout atau reload. Mulai laporan baru mereset key atas tindakan eksplisit. Receipt 201/200 dibedakan dari hasil ambigu dan status AI. Chrome diverifikasi pada 1280×900 dan 390×844. Pada pemutusan soket dini, Chrome dapat mengirim ulang di tingkat transport dengan key yang sama; tidak ada retry aplikasi setelah timeout.
- Fokus Laravel 97/97 (923 asersi), penuh 620/620 (6212 asersi), Node 45/45. Replay SQLite menyisakan satu laporan, satu klaim dan satu bukti/dispatch. Manifest storage runtime tetap sama. Flutter tetap hanya-baca. Konkurensi MySQL, integrasi konsumen Android, provider live dan deployment berada di luar verifikasi. Menunggu review independen.

## Accelerated Batch 01 — Integrasi konsumen API inti

**11 Desember 2026 (Asia/Bangkok), COMPLETE pada host.** Review independen masih tertunda. Verifikasi Android ditunda sesuai catatan ADB IMP-06.03.

- A IMP-02.06 / SN-REG-0019. Android meminta zona WIB, WITA atau WIT untuk laporan baru. Key mengikat pilihan zona tanpa menyimpan isian atau lampiran. Retry lama mempertahankan mode tanpa offset beserta key awal. Uji lintas tengah malam mencocokkan tiga offset pada satu instant UTC.
- B IMP-01.10.1 / SN-REG-0010. Web dan Android menampilkan cakupan peringatan BMKG, sumber dan timestamp. Peringatan valid tetap terlihat saat cakupan parsial. Hanya hasil lengkap dapat menyatakan peringatan tidak ditemukan.
- C IMP-06.01 / SN-REG-0012. Prakiraan dikelompokkan menurut tanggal lokal sumber. Laravel menambahkan utc_datetime dari instant yang telah diterima sebelumnya agar Flutter dapat mengurutkan dan menyaring masa berlaku tanpa zona perangkat.
- D IMP-03.04.2 / SN-REG-0041 dan E IMP-06.15 / SN-REG-0084. Tab shelter mengirim koordinat valid, memakai urutan dan jarak garis lurus dari API, mempertahankan mode tanpa lokasi dan memakai generasi untuk mengabaikan hasil pencarian lama.
- Fokus Flutter 89/89, keseluruhan Flutter 212/212, analyzer bersih. Laravel 620 tes dan 6222 asersi. Node 47/47. Akun, HTTP dan lokasi sintetis. TestCase Laravel memakai SQLite memory dan storage terisolasi. Android dan MySQL belum diverifikasi.


## Accelerated Batch 02 — Admin dan kesiapan demo akademik

**11 Desember 2026 (Asia/Bangkok), PARTIAL untuk backlog produk, lulus untuk demo host terisolasi.** Menunggu review independen.

- IMP-05.01 / SN-REG-0023 menunggu keputusan graf dan alasan transisi. Validasi dan kontrol akses lama diperiksa. IMP-05.02 / SN-REG-0025 membungkus dua mutasi laporan yang sudah berlaku dalam transaksi bersama audit wajib. Fixture audit veto memastikan rollback status serta status, catatan dan atribusi review AI.
- IMP-04.01 / SN-REG-0024 melokalkan kelima status resmi riwayat web pemilik dan menetapkan fallback unknown. Disclosure AI dan status lifecycle baru menunggu persetujuan. IMP-07.01 / SN-REG-0067 menurunkan visibilitas setiap menu dari izin yang ada dan memperbaiki fokus drawer mobile.
- Smoke test mencakup dashboard, laporan, berita, zona, shelter, peringatan, jalan, cuaca dan pengguna/role. Partial filter kini mengirim GET ke URL route yang berlaku. Sumber scoped di ReportController admin, Blade riwayat/layout/partial, dan tiga fixture baru. Flutter read-only.
- Fokus admin 191 tes/1908 asersi, Laravel penuh 627 tes/6281 asersi, Node penuh 48/48. SQLite dan storage fixture terisolasi. Runtime Android dan MySQL di luar verifikasi batch.


## Finalization Batch 01 — Phase 11

**Finalization Batch 01 — Phase 11 (11 Desember 2026), PARTIAL.** Demo lintas platform menggunakan SQLite dan storage terisolasi. Website dan Android menyimpan laporan sintetis #1 dan #2, keduanya terlihat di admin. Akun warga ditolak oleh rute admin. Android API 37 memverifikasi bootstrap, login, pemulihan sesi, label navigasi, laporan dan logout. Navigasi publik pada 390 px turun dari 144 menjadi 94 px dengan target 44 px. Laravel 627 tes (6.281 asersi), Node 48 tes, Flutter 212 tes, analyzer bersih, Vite dan APK debug lulus. Tile live, FCM, perangkat fisik, pengurutan lampiran dan mutasi admin tidak diverifikasi dalam sesi demo. Menunggu tinjauan independen.

Perubahan presentasi: public/css/siaganow-design.css. Chrome: 360, 390, dan 1440 px. Akun sintetis, penyimpanan demo, dan bukti berada di direktori sementara. Perubahan CSS tidak mengubah rute, kontrak, atau kebijakan otorisasi.


## Full Article Content Extraction Upgrade (`siaganow:sync-news`) — 13 Desember 2026

- **COMPLETE untuk cakupan backend demo terisolasi.** Sebelum pembaruan, `NewsRssSyncService` hanya menyimpan cuplikan RSS `<description>` 1–2 kalimat ditambah dua paragraf boilerplate repetitif.
- **Perubahan file:** `app/Services/NewsRssSyncService.php` (ekstraksi HTML penuh sekali-ambil per artikel untuk body & `og:image`, parsing `DOMDocument` + `DOMXPath` dengan penghapusan node bising, selector prioritas portal Indonesia termasuk pemecahan `<br><br>` pada `detail-desc` SINDOnews, filter paragraf `< 40` karakter dan pola boilerplate/iklan, penghapusan filler repetitif, fallback aman ke `<content:encoded>`/`<description>`, serta proteksi retensi isi multi-paragraf saat rate-limit sementara), `config/news_sync.php` (`article_timeout_seconds`, `max_paragraphs`, `fetch_full_article`), `app/Http/Controllers/Api/PublicInfoController.php` (menyertakan kunci `body` bersama `content` pada artikel non-resmi sambil menjaga 12 kunci `official_source`), dan `tests/Feature/NewsRssSyncTest.php`.
- **Verifikasi:** Live `php artisan siaganow:sync-news --limit=28` pada SQLite demo terisolasi (`%TEMP%\siaganow-demo11\demo.sqlite`) keluar 0 (`Terambil: 28 | Baru: 0 | Diperbarui: 28`), memverifikasi 22/30 artikel terbaru berisi 2–10 paragraf bersih lintas CNN Indonesia, detikNews, Antara News, Okezone, SINDOnews, Tempo.co, dan Republika dengan 0 boilerplate dan 0 junk; `/api/news` pada `http://127.0.0.1:18712` menyajikan `content` dan `body` penuh; PHPUnit terfokus lulus 20/20 (315 asersi: `NewsRssSyncTest`, `DemoNewsTest`, `NewsNavigationTest`, `HomepageDataIsolationTest`, `OfficialNewsTest`); `git diff --check` bersih.
- **Batasan & keamanan:** Tidak ada perubahan frontend CSS/Blade, autentikasi, admin dashboard, `C:\College\SiagaNowMobile`, ataupun penulisan ke database aktif lokal `siaganow` (siap dijalankan pengguna dengan `php artisan siaganow:sync-news`).


## Sticky-Bottom Footer, Notification Pagination & LocalDemoSyncSeeder — 13 Desember 2026

- **COMPLETE untuk cakupan demo terisolasi.**
- **Perubahan file:** `public/css/siaganow-design.css` (sticky-bottom flex column global pada `body[data-page]`, `padding-bottom: 64px` pada `<main>` halaman warga, serta gaya bilah paginasi bernomor Light & Dark Mode), `app/Services/FloodNotificationCenter.php` (`webPaginateFor($user, 6)` tanpa mengubah `pageFor()` API), `app/Http/Controllers/NotificationCenterController.php` (paginasi `6`/halaman + pelestarian `?page=`/`?cursor=` pada detail & `markRead`), `resources/views/notifications/index.blade.php`, `resources/views/notifications/show.blade.php`, `database/seeders/LocalDemoSyncSeeder.php` (seeder non-destruktif idempoten untuk 4 akun demo, 3 peran admin, 10 notifikasi simulasi Sumbar, status baca/belum dibaca awal, 3 shelter simulasi, dan 2 laporan simulasi), `tests/Feature/NotificationPaginationTest.php`, dan `tests/Feature/LocalDemoSyncSeederTest.php`.
- **Verifikasi:** `npm run build` exit 0 (357 ms); Node browser tests 52/52 lulus; PHPUnit terfokus 36/36 (687 asersi) lulus; `php artisan db:seed --class=LocalDemoSyncSeeder` lulus 2× berturut-turut secara idempoten pada `%TEMP%\siaganow-demo11\demo.sqlite`; Chrome CDP lulus 42/42 cek (`/notifications` Page 1 & 2, simulasi 1-item `1920×1080`, `/notifications/{id}`, `/profil` × Light & Dark × 1920/1440/768/390/360 px; 0 console error, 0 horizontal overflow, footer selalu menempel di dasar viewport); `git diff --check` bersih.
- **Keamanan DB & batasan:** Database MySQL aktif lokal `siaganow` tidak dimodifikasi langsung (sesuai aturan keamanan DB); pengguna dapat menjalankannya langsung dengan `php artisan db:seed --class=LocalDemoSyncSeeder`.


## Green SiagaNow Favicon & Simulation Shelter Photos — 14 Desember 2026

- **COMPLETE untuk cakupan demo terisolasi.**
- **Perubahan file:** `public/favicon.ico`, `public/favicon-32x32.png`, `public/apple-touch-icon.png` (dibuat dari emblem hijau asli `public/images/siaganow-nature-emblem.png`), `resources/views/partials/favicons.blade.php` (disertakan di 18 template Publik, Auth, dan Admin), `public/images/shelters/shelter-{alfa,beta,gamma}.jpg`, `config/siaganow.php` (`image_path` untuk `demo_shelters`), dan `app/Http/Controllers/MapsController.php` (`simulationShelterImageUrl()` untuk `/api/shelters` pada shelter simulasi).
- **Verifikasi:** `npm run build` exit 0 (683 ms), Node browser tests 52/52 lulus, PHPUnit terfokus 54/54 (517 asersi) lulus, serta pemeriksaan HTTP live pada demo terisolasi `http://127.0.0.1:18712` mengonfirmasi HTTP 200 pada seluruh favicon dan 3 foto shelter simulasi serta `image_url` pada `/api/shelters`. Database aktif dan port 8000 tidak disentuh.

## Figma `node-id=1-4` Harmonization & Low-Spec Performance Pass — 15 Desember 2026

- **COMPLETE untuk cakupan demo terisolasi.**
- **Perubahan file:** `resources/views/partials/topo-background.blade.php` (penyederhanaan ke 10 jalur kontur SVG + 2 cincin radar + 3 node telemetri), `resources/js/app.js` (penghapusan parallax `--scroll-y` dan `mousemove` cursor spotlight), `public/js/admin-dither-canvas.js` (throttle `18 FPS` + batas `DPR <= 1.5`), `resources/views/partials/dashboard-home.blade.php` (thumbnail shelter simulasi `48×36` sambil mempertahankan `<span class="dash-pin">`), `public/css/siaganow-design.css` (penghapusan `backdrop-filter` pada kartu/panel bergulir, `blur(4px)` khusus navbar sticky, kartu Deep Forest Weather Hero ber kontras tinggi Light & Dark Mode), `public/css/auth-pages.css` (penghapusan `backdrop-filter` berat), dan `public/css/siaganow-admin.css` (`blur(4px)` khusus topbar).
- **Verifikasi:** `npm run build` exit 0 (`264ms`), Node browser tests `52/52` lulus, PHPUnit terfokus `57/57` (`575` asersi: `DemoNewsTest`, `NewsNavigationTest`, `HomepageDataIsolationTest`, `ShelterDistanceRankingTest`, `AdminDashboardResilienceTest`, `AuthPagesTest`), Chrome CDP `24/24` cek (`1440/768/360px` × Light/Dark: `0` horizontal overflow, `0` heavy-blur card, `0` JS exception). Database aktif port 8000 tidak disentuh.




