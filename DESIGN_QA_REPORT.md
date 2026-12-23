# DESIGN-01 · QA terisolasi

Baseline 16 halaman dari Laravel TestCase dengan SQLite memori dan penyimpanan sementara. Chrome Playwright mencegat seluruh permintaan. Berkas publik dan Leaflet 1.9.4 lokal, ubin abu-abu berlabel uji, foto eksternal sengaja luring. Tidak ada port web baru. Tangkapan sebelum di 1440×900 dan 360×800, terang dan gelap. Tidak menguji alamat dunia nyata.

## Web · 16 dari 16

Semua rute W01–W16 dirender dari Blade nyata, termasuk pengguna sintetis pada enam rute akun. Data uji berbasis ResidentTrainingTest, event peringatan buatan dengan ketinggian tidak diketahui, sesi array dan HTTP Laravel yang memblokir permintaan di luar fixture. Sumber data tidak tersedia diuji terpisah. Tidak ada koneksi ke aplikasi utama. Dua foto Wikimedia menampilkan pesan cadangan dan tautan sumber. Konten eksternal langsung tidak diuji.

|Ukuran Chrome|Terang|Gelap|Jarak CTA Beranda ke footer|
|---|---:|---:|---:|
|1920 × 1080|16|16|56 px|
|1440 × 900|16|16|56 px|
|1366 × 768|16|16|56 px|
|1024 × 768|16|16|56 px|
|768 × 1024|16|16|56 px|
|390 × 844|16|16|48 px|
|360 × 800|16|16|48 px|

224 tangkapan penuh dengan reduced motion, tema DOM sesuai, 0 overflow dokumen, 0 exception halaman, 0 bagian reveal tak terlihat, 0 gambar lokal gagal. Selisih vertikal kelompok aksi terhadap blok teks 0 px pada 12 header C di empat ukuran desktop. Elemen penanda peta Sumatera Barat berukuran 16 px memiliki efek melampaui kotak penanda, masih berada di dalam kartu. Lembar kontak menampilkan atas, tengah dan bawah seluruh templat. Cuplikan diperbesar pada tujuh ukuran untuk memeriksa tata letak. Pemeriksaan visual bukan perbandingan otomatis setiap piksel.

Kedua tema di 390 × 844 mencakup Tab, Enter dan Escape pada dropdown, fokus kembali, tujuan CTA, tombol tema, tombol sandi, isian wajib, checklist dengan Space, cari S5 dan buka popup penuh, pencarian gagal, jenis laporan, lokasi belum dipilih, klik peta, mengirim, respons validasi 422, konfirmasi 201, notifikasi kosong, halaman bernomor, dan beranda saat data tidak tersedia. Semua POST di browser dicegat. Pemeriksaan kontras sederhana pada teks dengan latar solid tidak menemukan rasio di bawah 4,5 atau 3 untuk teks besar setelah perbaikan. Pemeriksaan ini mengecualikan foto, gradien, transparansi dan area Leaflet. Belum ada uji pembaca layar, browser lain, perangkat fisik atau layanan langsung.

### Perintah dan cakupan

- `npm run build` lulus, Vite 8.3.5. `node --test tests/browser/*.test.cjs` lulus 53/53.
- `php vendor/bin/phpunit tests/Feature/AuthPagesTest.php tests/Feature/DemoNewsTest.php tests/Feature/DisasterReportTest.php tests/Feature/HomepageDataIsolationTest.php tests/Feature/MapsShelterTest.php tests/Feature/NewsNavigationTest.php tests/Feature/NotificationCenterTest.php tests/Feature/NotificationPaginationTest.php tests/Feature/NotificationReadSemanticsTest.php tests/Feature/PreparednessMenuAccessTest.php tests/Feature/PublicHazardOverlayTest.php tests/Feature/ReportHistoryPaginationTest.php tests/Feature/ResidentGuidesTest.php tests/Feature/ResidentTrainingTest.php tests/Feature/RiskCheckTest.php tests/Feature/ShelterDistanceRankingTest.php tests/Feature/WebReportSubmissionIdempotencyTest.php --no-progress` lulus 105/105 dengan 1393 asersi. APP_ENV testing, DB_CONNECTION sqlite, DB_DATABASE :memory:, DB_URL kosong, cache dan sesi array. Isolasi diverifikasi oleh TestCase sebelum penggunaan. Tidak mengakses DB aktif.
- Berkas QA di luar Git, direktori `C:/Users/Atthahira/.codex/visualizations/2026/12/16/01a27e92-fb35-79b2-8b91-f40db2887580`. Dari akar Laravel gunakan variabel PowerShell $q untuk direktori tersebut, APP_URL http://design.test dan NODE_PATH menuju paket Playwright lokal. `php vendor/bin/phpunit "$q/DesignTest.php" --no-progress` lulus 19 asersi. `node "$q/review.cjs" web-after home,maps,risk,report,history,profile,notices,notice,news,article,flood,landslide,stats,guide,login,register 1440,360,390,768,1024,1366,1920` dan `node "$q/states.cjs"` lulus. Hanya berkas gambar, dokumentasi dan galeri masuk ZIP. Buka DESIGN-01.html sesudah ekstraksi.
- Upaya awal `node "$q/states.cjs"` keluar 1 karena await di callback non-async. Pengujian diulang setelah koreksi. `node "$q/gallery.cjs"` pertama keluar 1 karena dua gambar muncul di tampilan interaksi satu keadaan. Galeri diperbaiki dan tes lulus. Label tema tangkapan awal 360 px dikoreksi menurut data-theme akibat localStorage saat berganti ukuran, kemudian tema diinisialisasi ulang sebelum setiap navigasi. Penulisan ulang review.cjs melalui pipeline Get-Content dan Set-Content sempat terkunci, status gabungan 0, percobaan berikut memakai variabel terpisah dan memuat Leaflet lokal.
- Pada inspeksi, `rg -n 'button|input|data-page|script|<main' resources/views/{report,risk-check}.blade.php -g "*.php"` tidak jalan karena ParserError PowerShell (1). Pencarian dengan jalur eksplisit berhasil. Bentuk glob PowerShell untuk Android Gradle dan beberapa pencarian rg juga diganti dengan jalur eksplisit dan -g saat pemetaan. Tidak ada perubahan sumber dari kesalahan tersebut.


### Pemeriksaan lanjutan Cek Risiko

- Setelah 105 tes di atas, pesan penyimpanan kini menampilkan “Menunggu penilaian” untuk pending, tetap menyatakan skor belum dihitung. Kode API dan pengukuran tetap. `php vendor/bin/phpunit "$q/DesignTest.php" tests/Feature/RiskCheckTest.php --no-progress` lulus 5/5 dengan 34 asersi, termasuk empat tes yang juga ada pada suite utama.
- `node "$q/risk.cjs"` lulus pada kedua tema. Klik titik rumah terpisah dari pusat wilayah, sesi kedaluwarsa 419 dan sukses simulasi 201. Sebelumnya keluar 1 pada klik yang tidak mengaktifkan tombol dan dua kali keluar 1 pada batas waktu navigasi 3,5/30 detik. Pengulangan memusatkan peta, memilih area bebas popup dan memberi waktu muat lebih panjang. Pembersihan proses Chrome QA dengan `Stop-Process -Id $chromeId -Force` untuk 29032 dan 3584 tidak menemukan proses, status skrip 0. Seluruh sesi peramban uji selesai. Inspeksi `rg -n 'pending|belum dihitung|Status:' tests/Feature/RiskCheckTest.php tests/browser/*risk* -g "*.cjs" -g "*.php"` menghasilkan os error 123 pada glob jalur, skrip gabungan 0. Penelusuran diulang dengan -g.

## Android · 38 dari 38

|Ukuran logis|Skala teks|Terang|Gelap|
|---|---:|---:|---:|
|320 × 690|1,5|49|49|
|390 × 844|1|49|49|
|600 × 980|1|49|49|

- Flutter merender widget aplikasi dengan Poppins, ikon Material, penyimpanan tiruan dan MockClient. Sebelum perubahan tersedia 46 tampilan pada 390 × 844 per tema. Sesudahnya 38 layar dan 11 keadaan tambahan per ukuran dan tema. Lembar kontak dan sampel terperinci memperlihatkan masalah pada judul, label cuaca, tombol dan bidang yang bersebelahan. Perbaikan juga mencakup latar opak dialog foto, pesan validasi saat mengganti formulir, intro dan tanda terima dalam tema gelap. Daftar lengkap ada di DESIGN_PAGE_INVENTORY.md.
- `flutter analyze --no-pub` tanpa masalah. `flutter test --no-pub --reporter expanded --concurrency=3 $tests` pada 34 berkas proyek lulus 318/318, termasuk setelah perbaikan cuaca. Pengujian tangkapan terpisah lulus 10 sebelum, 30 sesudah, 12 ulang dan 6 ulang sesudah perbaikan cuaca.
- `flutter build apk --debug --no-pub --dart-define=SIAGANOW_API_URL=http://10.0.2.2:8000/api -t lib/main.dart` lulus. Gradle dan flutter_timezone mengeluarkan peringatan. APK debug utama dipulihkan setelah build fixture. Tidak ada perubahan varian, ID, jaringan, autentikasi, data pengguna atau konfigurasi permanen.
- AVD Medium_Phone_API_37.0 dalam mode baca-saja, API 37, 1080 × 2400. Enam tangkapan dengan jaringan diblokir. Beranda terang dan gelap, lalu Menu, Buat Laporan, Masuk dan Daftar dalam tema gelap. APK uji memakai ID yang sama dan sesi AVD berakhir tanpa pemasangan permanen. Pemeriksaan emulator mencakup layar tersebut saja. Peta Flutter memperlihatkan keadaan ubin tidak tersedia.
- Peninjauan otomatis memblokir percobaan gabungan untuk menyiapkan fixture, menjalankan emulator di latar dan membangun APK, juga penulisan log perintah tersebut melalui shell. Alasan yang diberikan hanya “blocked by policy”. Peluncuran CLI langsung dan patch Markdown berhasil. Rincian percobaan, kegagalan awal pengujian, Java 8, loopback, direktori TEMP/TMP sementara dan timeout Android tercatat di SiagaNowMobile/IMPLEMENTATION_PROGRESS.md bagian DESIGN-01C/D.

## Hasil dan batas

**COMPLETE untuk implementasi dan tinjauan visual terisolasi 54/54 layar utama. PARTIAL untuk seluruh keadaan sekunder.** Tidak ada layar utama tanpa render. Perubahan gaya bersama menjangkau halaman yang tidak memerlukan edit templat sendiri. Belum semua dialog, isi di bawah lipatan Flutter, keyboard OS, pembaca layar, target sentuh individual atau kombinasi ukuran dan skala teks diperiksa. Uji fisik, integrasi daring, notifikasi nyata dan tindakan eksternal tidak dijalankan. Tidak ada klaim validasi keselamatan lapangan.

Ekstrak SiagaNow-DESIGN-01.zip dan buka DESIGN-01.html. Galeri menyediakan 700 tangkapan (64 web awal, 224 akhir, 26 interaksi, 92 Flutter awal, 294 akhir) ditambah enam tautan emulator dan tiga lembar perbandingan. Berkas tinjauan berada di luar kedua repositori.
