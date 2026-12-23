# MOTION-05B · 17 Desember 2026

## A · Baseline dan ruang lingkup

Kedua repo main sudah memiliki perubahan sebelum sesi, 53 entri web dan 49 mobile. Dibaca ulang catatan MOTION-05, FINAL-02, gerak kedua platform, CODEX_PROGRESS dan konteks masing-masing. Tidak mengubah kontrak, admin, data, skala animasi atau identitas aplikasi. Pengukuran debug hanya lewat /review/weather pada emulator-5554. Aset dan HTML Blade terisolasi dari pengujian MOTION-05 dipakai untuk pembanding. SHA-256 awal cocok dengan pemasangan MOTION-05.

Investigasi mengikuti jalur route Blade beranda/statistik/panduan → partial dashboard dan kontur → Vite dan CSS, serta main → inisialisasi lokal → _restore dan HomePage → _AnimatedTabStack dan painter. Berkas kandidat web resources/js/app.js, resources/css/motion.css, public/css/siaganow-design.css, resources/views/partials/dashboard-home.blade.php dan tes. Kandidat Android lib/main.dart, lib/widgets/siaganow_page_background.dart, lib/widgets/motion/weather_art.dart, lib/widgets/motion/motion_viewport.dart dan tes lifecycle serta dynamic_motion. Perubahan dibatasi pada bukti. Tidak menambah dependensi.

Pengukuran lima cold 6601, 6428, 6824, 6641, 6365 ms. HOT 600, 1186, 575, 663, 616 ms. Dua lintasan berurutan menunjukkan variasi besar, terutama P95 build navigasi 100,59 lalu 19,16 ms. Catat terpisah kunjungan awal dan setelah pemanasan. Percobaan terisolasi dan pengukuran akhir menyusul.

## B–D · Pemisahan beban dan perubahan

- Trace VM service terpisah menemukan tiga build MaterialApp dan SiagaNowApp saat menuju Menu, Darurat dan kembali. Saat membuka Darurat, _ResidentMenu (106.897 µs inklusif) dan HomePage (42.068 µs inklusif) ikut dibangun. Angka trace mencakup overhead profil dan tidak dijumlahkan lintas widget. Kini ValueNotifier membatasi pemilihan tab ke stack dan navbar. Konfigurasi yang tidak berubah digunakan kembali. Keluarga menerima status aktif, Beranda menghitung ulang jendela waktu ketika kembali, widget peta mempertahankan state dan pengamatannya. Uji baru memeriksa identitas shell dan konfigurasi Beranda.
- Jalur awal memaksa dua tema dibuat sekaligus. Tema eksplisit kini membuat palet aktif dahulu. Tamu dengan onboarding yang telah dipastikan tetap menerbitkan revisi sesi dan menyelesaikan notifikasi setelah frame tanpa membangun ulang shell yang sama. Tidak ada perubahan pembacaan token, verifikasi, fallback atau proteksi login.
- Kontur sudah memiliki raster bersama. Uji B menghasilkan 18 frame dalam 4 detik, CPU 17,88% satu inti. Kontur sekarang menggunakan FlowDelegate agar pergeseran cukup melalui paint. Perpindahan di bawah 0,2 dp dikumpulkan di dekat titik balik, dan tick yang bertabrakan dengan gulir dilewatkan tanpa lompatan fase. Cuaca menggunakan dua lapisan pada area ikon yang sama. Haze, bulan, lingkaran dan halo matahari terpisah dari gerak sinar, bintang, awan dan hujan. Path sinar dan parameter tetes digunakan kembali.
- Chrome desktop menunjukkan LCP foto berita 136.573 px² di beranda dan H1 pada lebar 390. Foto diprioritaskan hanya pada tata letak dua kolom. Durasi gerak dibaca satu kali. Snapshot tema menyatukan perubahan kelas dan tema dalam callback yang sama. Penekanan transisi dibatasi ke komponen permukaan. Uji awal pada 4 konteks × 5 klik per konfigurasi menunjukkan manfaat paling jelas pada statistik, dengan hasil beranda campuran. Kontur CSS saat diam tidak memerlukan repaint berulang dalam probe, sehingga tidak diganti.

## Kandidat pertama · Build dan instalasi

Analisis Flutter tanpa temuan. 43 tes terarah lulus termasuk uji identitas shell. Build Vite dan 59 tes Node lulus. SQLite :memory: dan storage sementara diperiksa sebelum PHPUnit. Ekspor Blade lulus 21 asersi, 11 tes Laravel lulus 331 asersi. Pemasangan adb install -r pada emulator-5554 berhasil. Hash SHA-256 APK lib/main.dart lokal dan base.apk sama, a773a082cbd6f49521a7482d6fe2c856c449bd8ea3b670b23e098cd4da16b211. Profil hardware terpisah tidak tersedia. Tidak ada perubahan skala sistem.

## Anomali pengukuran · HOT

Pada kandidat pertama, peluncuran ulang keempat berstatus ok dengan PID sama dan LaunchState UNKNOWN. ADB melaporkan WaitTime 21.738 ms tanpa TotalTime. Buffer events tidak menampilkan am_anr atau am_crash untuk paket tersebut. Tidak memasukkan durasi tunggu sebagai nilai HOT. Semua sampel tetap tersimpan. Pengulangan tambahan dilaporkan tersendiri.

## E · Pemasangan kedua pada paket utama yang sama

Pengulangan HOT terpisah kandidat pertama mencatat 975, 1137, 986, 1458 dan 1134 ms. Dua lintasan memberi P95 build navigasi 35,43 dan 17,50 ms. Raster median saat gulir memburuk menjadi 48,40 dan 49,12 ms. CPU beranda 84,65 dan 97,09% satu inti. Kontur saja 10,75%, namun cuaca saja 87,23% dengan 85 frame selama 4 detik. Semua JSON kandidat pertama tetap disertakan di metrics/candidate1, termasuk sampel UNKNOWN.

Berdasarkan pengukuran ini, pada canvas yang sudah terdeteksi lambat oleh logika adaptif sebelumnya, langit cerah mengambil sampel tiap 80 ms. Pergeseran nominal ujung sinar pada lebar 88 dp sekitar 0,35 dp per langkah. Durasi siklus tetap 12 detik. Hujan, awan, gerak di perangkat lancar dan reduced motion tidak berubah. Perubahan berada di lib/widgets/motion/weather_art.dart. APK utama dibangun dan dipasang kembali dengan opsi yang sama. SHA-256 lokal dan terpasang ff52af0ae0c9c0769c1027246599227c0256ba0ec2784c19e9603d51a003c4ae.

## Berkas implementasi yang berubah

- Web di resources/js/app.js, resources/css/motion.css, resources/views/welcome.blade.php dan tests/browser/resident-motion.test.cjs. Bundle Vite dibangun kembali.
- Flutter di lib/main.dart, lib/widgets/siaganow_page_background.dart, lib/widgets/motion/weather_art.dart, test/feature_lifecycle_layout_test.dart dan test/dynamic_motion_test.dart.
- Catatan web di MOTION_05B_PROGRESS.md, MOTION_05B_PERFORMANCE.md, CODEX_PROGRESS.md, IMPLEMENTATION_PROGRESS.md dan IMPLEMENTATION_STATUS.md. Catatan Android di CODEX_PROGRESS.md, IMPLEMENTATION_PROGRESS.md dan STATUS_IMPLEMENTASI.md.

## Perbandingan akhir

- Lima cold sejak penghentian proses dan lima HOT dengan PID sama. Median A → E adalah 6601 → 7442 ms dan 616 → 1177 ms. Lima HOT terpisah memberi median 1182 ms. Tabel fase dan sampel lengkap ada dalam MOTION_05B_PERFORMANCE.md. Waktu awal dan raster masih di atas target. PSS setelah lima putaran naik dari 311,3 ke 327,3 MiB dengan puncak 327,8 MiB.
- Dua lintasan digabung menunjukkan P95 build navigasi 51,68 → 32,83 ms dan P95 raster beranda 80,43 → 51,26 ms. P95 raster gulir memburuk 47,37 → 73,04 ms dan proporsi raster di atas 16,67 ms naik dari 79,4% ke 92,1%. Navigasi naik dari 74,6% ke 82,7% di atas ambang raster. CPU beranda pada kedua lintasan turun dari 81,80 / 57,89 ke 31,65 / 46,02% satu inti.
- Web beranda 1440 / 390 mencatat proksi klik tema 94 / 82 → 25,2 / 26,7 ms. LCP 1760 / 212 → 1740 / 196 ms, CLS tetap nol. TaskDuration saat muat desktop naik dan LCP statistik seluler memburuk 8 ms. Uji Chrome headless dengan fixture lokal tidak mengukur jaringan nyata.

## Penutupan

**COMPLETE untuk implementasi dan verifikasi terisolasi. PARTIAL untuk sasaran performa.** Analisis penuh dan pemeriksaan ulang file terakhir bersih. Percobaan awal suite gagal pada satu uji kontur baru karena viewport belum dirender sebelum jam dimajukan. Setelah memperbaiki urutan pump pada tes, delapan tes terarah dan seluruh 377 tes Flutter lulus. Kode aplikasi tetap sama seperti APK akhir. Pemeriksaan ulang hash cocok setelah perekaman.

Chrome lulus 8 skenario interaksi dan 12 kondisi cuaca. Dibandingkan 24 pasangan tangkapan dan lima pasang rekaman navigasi Android, cuaca dan kontur web, cakupan, sentuhan serta statistik. Perbedaan sementara kartu provinsi 390 px tidak menetap pada pemeriksaan ulang. Rekaman Android akhir memuat frame lebih sedikit. Tidak ada klaim kelancaran 60 Hz atau kinerja release. Cakupan perilaku pengguna masuk terbatas pada tes otomatis.

SIAGANOW_MOTION_05B_OPTIMIZATION.zip memuat dua laporan, diff sumber dan tes dari awal sesi, JSON terpilih, ringkasan tes, tangkapan serta rekaman. Tidak ada perubahan admin, kontrak backend, database aktif, port, kredensial, identitas aplikasi, skala 1×, reset data atau uninstall. Tidak ada server tambahan, commit atau push. Perubahan pengguna sebelumnya dipertahankan.
