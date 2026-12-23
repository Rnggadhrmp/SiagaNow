# Perbandingan akun SiagaNow v4 · 18 Desember 2026

**PARTIAL** · Rilis pameran tersedia. [Galeri lokal 112 gambar](C:/Users/Atthahira/.codex/visualizations/2026/12/16/01a27e92-fb35-79b2-8b91-f40db2887580/weather-lan/parity-v4.html). Pilih platform, tema dan bagian, lalu klik gambar untuk ukuran penuh. Kolom sebelum merangkum alur kode v3. Perbandingan visual adalah reguler dan pengunjung v4.

Pada v3 tombol pengunjung memindahkan pengguna ke tampilan pameran tersendiri di Flutter dan Blade. API start/action hanya melayani sejumlah aksi dan mengembalikan satu objek state. Akibatnya tidak ada identitas untuk halaman berpelindung autentikasi, dan perbaikan Beranda maupun menu utama tidak terbawa. V4 membuat identitas sementara di sisi server. Flutter membuka aplikasi lewat ApiService dan penyimpanan sesi di memori. Web menggunakan guard web dan rute Blade yang sama. API memakai Sanctum dengan kemampuan mobile. Endpoint lama sudah dilepas.

| Fitur | Reguler | Pengunjung sebelum | Pengunjung sesudah | Status |
|---|---|---|---|---|
| Beranda | Dashboard sesuai platform | Ringkasan demo | Dashboard, akses cepat, informasi wilayah, berita dan prakiraan asli | Visual sepanjang halaman |
| Cuaca | Lokasi dan layanan BMKG | Terpisah dari dashboard | Alur wilayah dan prakiraan bersama | Data rekaman BMKG, GPS fisik belum diuji |
| Peta dan shelter | Pencarian, kontrol, penanda, detail | Daftar latihan | Peta asli dan shelter berlabel simulasi, kapasitas dan fasilitas | Visual dan API, peta dasar belum teruji |
| Darurat | Direktori, tombol bulat Android | Di luar navigasi utama | Direktori yang sama, panggilan disimulasikan | Visual |
| Keluarga | Anggota, status, titik kumpul | Aksi terbatas | Empat orang, waktu, status, pengelolaan grup dan titik kumpul | Visual, pembaruan dan isolasi diuji |
| Menu | Navigasi aplikasi dan situs | Menu demo | Tab utama dan navigasi situs normal | Visual |
| Profil dan pengaturan | Profil akun, tema, logout | Identitas ringkas | Pengunjung SiagaNow, PS, Kota Padang, akses pengaturan | Visual dan logout |
| Notifikasi | Kotak masuk | Daftar demo | Tiga peringatan latihan dan tiga pembaruan laporan | Visual dan regresi, tanpa kiriman eksternal |
| Berita | Daftar dan artikel | Di luar alur berita utama | Komponen berita reguler | Visual daftar |
| Cek risiko | Formulir lokasi, indikator, riwayat | Tiga jawaban | Formulir asli, dua asesmen tersimpan, simpan per sesi | Visual dan API, status pending bila data belum cukup |
| Laporan | Formulir, lokasi, foto, riwayat, detail | Kecamatan dan uraian | Alur laporan reguler, tiga status awal, laporan latihan terisolasi | Visual dan HTTP, kamera fisik belum diuji |
| Statistik | Halaman web dan bagian Beranda Android | Angka ringkas | Komponen regional yang sama | Visual, Android di bagian statistik Beranda |
| Edukasi | Materi, panduan evakuasi dan kesiapsiagaan | Konten terbatas | Halaman dan menu reguler | Visual halaman utama edukasi |
| Daftar periksa dan rencana | Progres, rencana keluarga | Daftar demo | Komponen produksi, progres per sesi | Visual daftar Android, kode penyimpanan web |
| Sesi dan pembatasan | Akun persisten | Cache demo | SQLite sementara, file per sesi, reset saat masuk baru | HTTP dan tes otomatis |

## Batas pembuktian

- Web pameran menambahkan halaman Keluarga dan Darurat bersama untuk kedua jenis akun. Keduanya sebelumnya tidak memiliki halaman web mandiri yang setara dengan tab Android. Menu web dibandingkan dalam keadaan terbuka. Navbar pengunjung memakai penanda simulasi. Teks penanda akun dipersingkat setelah pengambilan gambar.
- Chrome 1280 × 880 memakai Blade yang dirender pada akun reguler SQLite terisolasi dan sesi pengunjung. Beranda direkam satu halaman penuh. Uji klik terpisah memuat formulir login dari hasil render terisolasi, lalu memakai HTTP server pameran untuk login, Beranda, keluarga, profil dan logout.
- Flutter Test 390 × 844 memakai RepaintBoundary pada SiagaNowApp dan empat posisi gulir Beranda. Akun reguler sintetis memakai jalur autentikasi biasa dengan respons tiruan berbasis data yang sama agar tata letak dapat dibandingkan. Nama profil berbeda, data kelompok sama. Rekaman API awal mendahului koreksi status laporan pertama menjadi submitted. Tidak ada data pengguna asli.
- Penanda dan kontrol peta terlihat. Gambar jaringan, lapisan peta eksternal, lokasi perangkat, sensor, kamera, animasi saat berjalan, semua halaman detail dan seluruh aksi belum teruji secara langsung. Tampilan tidak membuktikan kelengkapan semua interaksi atau ketersediaan data peringatan, tinggi air dan kelembapan tanah secara langsung. Tidak ada nilai keselamatan yang direkayasa untuk mengisi data kosong.
- Pengunjung memakai salinan SQLite terpisah, file privat sementara, kontak latihan dan indikator simulasi. Tidak ada akses admin, pengiriman notifikasi operasional, panggilan keluarga asli atau arahan navigasi ke shelter latihan. Laporan baru sesi A menjadi laporan keempat. Sesi B tetap memiliki tiga laporan dan menerima 404 saat meminta laporan keempat. Setelah logout token ditolak dengan 401.

## Verifikasi dan rilis

PHPUnit terisolasi lulus 15 tes dengan 249 asersi. Flutter analyze bersih, 72 tes regresi, 11 tes konfigurasi pameran dan empat skenario render lulus dalam rangkaian terpisah. Chrome menguji login pengunjung, perubahan status dan logout. HTTP mengonfirmasi isolasi laporan dua sesi, reset, penolakan akses admin dan pencabutan sesi. Perbandingan terang dan gelap mencakup 48 gambar Chrome dan 64 render Flutter Test memakai data uji. Belum menguji pemasangan APK, GPS fisik, peta dasar eksternal, setiap tombol atau koneksi HP. Tidak mengubah database aktif, firewall, ID aplikasi, kunci, port 8000 atau konfigurasi server dinamis. Tanpa commit atau push.

- Laravel menjalankan VisitorTest, AuthPagesTest, RegionalWeatherTest, FamilyParticipantTest, MobileFamilyRiskApiTest dan ReportInboxTest. Pemeriksaan dilakukan dengan konfigurasi tes SQLite memori dan direktori sementara.
- Flutter menguji visitor, auth_bootstrap, auth_session_race, profile_family_management, family_participant, risk_report_batch05, shelter_navigation dan notification_center. Pengujian pameran mencakup visitor, regional_weather dan exhibition_server. Render visitor_parity_test memerlukan PARITY_DIR berisi vis4.json dan padang.json serta SIAGANOW_EXHIBITION=true. Tidak menjumlahkan suite yang beririsan.
- Pada percobaan awal flutter analyze --no-pub keluar 1 sebelum pembenahan impor dan lint. Uji render awal gagal pada pencarian tombol kembali dan dialog, lalu diperbaiki dan dijalankan ulang per akun dan tema. Pengambilan ulang data uji sempat timeout sehingga render memakai respons yang sudah direkam. Skrip pembanding lokal sempat gagal pada impor Request di regular4.php dan pemilih header di sheets.cjs. Keduanya diperbaiki. Pemeriksaan visual menemukan latar menutupi Keluarga dan Darurat web. Urutan lapisan diperbaiki dan gambar web dibuat ulang.
- Rilis com.example.siaga_now_mobile 1.0.0+4, 70.909.425 byte. aapt dan apksigner memeriksa versi dan kesamaan identitas dengan v3. GET /SiagaNow.apk dari laptop menghasilkan HTTP 200 dan SHA-256 `850d3a3bca49f9beb38c492c6818abf5e0402b1c4a80ad1aa22f89f382402850`. [Berkas v4](C:/College/SiagaNowMobile/build/app/outputs/flutter-apk/app-release.apk) dan [cadangan v3](C:/College/SiagaNowMobile/build/exhibition/SiagaNow-v3.apk).
- Alamat saat pemeriksaan 192.168.18.7, berbeda dari hotspot saat aturan firewall dibuat. Gunakan hotspot pribadi yang dipercaya dan jalankan start-exhibition.bat kembali jika jaringan berubah. Jangan membuka port untuk seluruh jaringan. Lihat [petunjuk](EXHIBITION_WIRELESS.md).

## Cakupan berkas

Laravel — app/Http/Middleware/{ExhibitionScope,EnsureCurrentWebSession}.php, app/Services/VisitorFixture.php, app/Http/Controllers/{Api/VisitorController,MapsController}.php, bootstrap/app.php, routes/{api,web}.php, resources/views/{auth/login,visitor,panduan-kesiapsiagaan,partials/other-menu,partials/site-navbar,partials/regional-weather}.blade.php, public/css/visitor.css, public/js/{visitor,local-weather}.js, scripts/exhibition/{prepare-visitors.php,router.php,start.ps1}, tests/Feature/VisitorTest.php, docs/API_CONTRACT.md, EXHIBITION_WIRELESS.md, VISITOR_PARITY_V4.md.

Flutter — lib/main.dart, lib/screens/{visitor,regional_weather,emergency_contacts_page}.dart, lib/services/emergency_contacts_store.dart, lib/widgets/family_sheets.dart, test/{visitor_test,visitor_parity_test}.dart.

Catatan kerja Laravel diperbarui di IMPLEMENTATION_STATUS.md, IMPLEMENTATION_PROGRESS.md dan CODEX_PROGRESS.md. Catatan Flutter diperbarui di STATUS_IMPLEMENTASI.md, IMPLEMENTATION_PROGRESS.md dan CODEX_PROGRESS.md.
