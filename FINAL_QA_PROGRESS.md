# SiagaNow · QA gabungan dan kesiapan pameran

## FINAL-01A · 17 Desember 2026

PARTIAL · Tracker asli dan backlog AUD-15_20261207_043956 ditemukan, keduanya memuat 109 ID. Ledger docs/IMPLEMENTATION_TRACKER.csv menjadi pembanding historis. Bukti saat ini mencakup pemeriksaan dua cabang main, berkas kerja sebelumnya, rute, konsumen Flutter, guard test storage, manifest, build, pengujian dan catatan. Penilaian akhir per ID mengikuti hasil B–H. Konfigurasi efektif yang diperiksa menggunakan SQLite :memory: tanpa URL, sesi dan cache array serta penyimpanan terpisah. Tidak mengakses database aktif.

## FINAL-01B · 17 Desember 2026

PARTIAL untuk seluruh aksi pengguna. Chrome terisolasi menampilkan 16 halaman pada 1440 dan 390 px dalam dua tema tanpa kegagalan aset, exception atau luapan dokumen. Pemeriksaan tambahan atas 21 dokumen menemukan 682 instance kontrol, termasuk pengulangan header, footer dan dua halaman admin. Enam contoh notifikasi memang tidak memiliki rute detail. Leaflet memakai tautan aksi internal. Menu Kesiapsiagaan kini memakai satu penginisialisasi di Beranda, Lapor, Cek Risiko dan Peta. Tab, Enter dan Escape diverifikasi melalui interaksi keyboard. Build Vite lulus. Tautan luar tidak dibuka.

## FINAL-01C · 17 Desember 2026

COMPLETE untuk regresi Flutter dan instalasi debug. PARTIAL untuk pengalaman perangkat. lib/main.dart melindungi foto lokal dari ID akun sintetis, memberi aksi semantik pada navigasi serta label tombol refresh. test/profile_page_photo_test.dart dan test/feature_lifecycle_layout_test.dart meliputi isolasi dan lebar 320/360/412 dp pada teks 1,5×. 369 tes lulus, analyzer bersih. APK utama terpasang ulang dengan -r pada emulator-5554 API 37. SHA-256 cocok. Waktu peluncuran memerlukan perhatian. Tidak ada panggilan atau pesan nyata.

## FINAL-01D · 17 Desember 2026

PARTIAL untuk operasi lingkungan nyata. Jalur autentikasi, izin, persetujuan, riwayat audit, berita draf, peta, observasi, media, AI dan antrian dipetakan ke pengujian. Dashboard dan daftar laporan admin diuji dengan keyboard di Chrome. Node 55 dan Python 33 lulus. Inferensi langsung, layanan pihak ketiga, worker dan scheduler persisten tidak diaktifkan. Hasil PHPUnit penuh dicatat setelah selesai.

## FINAL-01E · 17 Desember 2026

COMPLETE untuk transaksi terisolasi yang dicoba. Klien Dart asli mengirim permintaan JSON dan field multipart melalui pipa ke kernel Laravel dengan SQLite memori. Pendaftaran, login, submit, verifikasi oleh admin, audit, riwayat pemilik dan isolasi akun kedua, anggota dan status keluarga, notifikasi, berita, shelter, zona, cuaca dan logout lulus. Tanpa endpoint server atau token nyata. Batasan transport dan alur yang belum lengkap dirinci di FINAL_INTEGRATION_REPORT.md.

## FINAL-01F · 17 Desember 2026

COMPLETE untuk koreksi aset yang teridentifikasi. Dua WebP edukasi proyek disalin utuh ke public/images. Konteks pada informasi-banjir.blade.php kini menyebut ilustrasi tanpa mengklaim wilayah kejadian. Peta laporan memakai resources/js/maps.js dari Vite. PreparednessMenuAccessTest menjaga jalur lokal. 64 tampilan web lolos pemeriksaan gambar. Di APK, 25 gambar raster dapat didekode termasuk tiga WebP onboarding. 34 berkas raw di luar daftar runtime. Tidak ada dukungan penuh untuk membuka situs dari nol tanpa akses server.

## FINAL-01G · 17 Desember 2026

PARTIAL · Chrome 1440×900 diuji dalam enam proses baru dengan dan tanpa bundle JavaScript aplikasi. Jeda awal juga terlihat tanpa bundle. Uji hangat pada 1440 dan 390 px, 0 layout shift, tidak ada permintaan URL berulang dalam sampel. Android debug API 37 selalu melewati waktu tunggu am start -W. Dua median waktu tampilan aktivitas 17.112 dan 17.370 ms. Tidak ada ANR atau crash paket yang terlihat dalam buffer sampel. Frame Flutter pertama belum diukur terpisah. Lihat data mentah ringkas dalam arsip.

## FINAL-01H · 17 Desember 2026

COMPLETE untuk penyiapan bahan pameran, PARTIAL untuk operasi langsung. Semua 109 ID direkonsiliasi. Hasil 74 COMPLETE, 14 PARTIAL, 19 BLOCKED, 2 WAITING_DEPENDENCY, 0 NO_EVIDENCE. Ketersediaan fixture dan keterbatasan demo di EXHIBITION_READINESS.md. FINAL_FEATURE_MATRIX.md dan FINAL_INTEGRATION_REPORT.md membedakan hasil komponen, transaksi dan tampilan. Galeri dan bukti dikemas di luar Git. Tidak ada perubahan server utama, admin, kontrak API, signing, port, basis data aktif atau ID aplikasi.

## Hasil, perintah dan batas eksekusi

`$q` di perintah merujuk ke folder verifikasi final01 di luar Git. Branch main di masing-masing repositori sudah memiliki perubahan sebelum FINAL-01. Tidak ada commit, push, reset, uninstall, pembersihan data atau perubahan .env. Pengujian PHP memakai guard lingkungan efektif dan storage uji bawaan. Perintah pengujian dijalankan dari akar proyek yang bersangkutan.

| Pemeriksaan | Hasil akhir |
|---|---|
| `npm run build` | Vite lulus. app.js 8,47 kB dan app.css 23,72 kB, gzip 3,32 dan 6,27 kB. Bundle peta terpisah 149,09 kB sebelum gzip. |
| `node --check public/js/report-submission.js` dan `node --test tests/browser/*.test.cjs` | Lulus 55/55 setelah perbaikan fokus. |
| `php vendor/bin/phpunit --no-progress` | 697/697, 7.278 asersi. Setelah perubahan terakhir pada validasi dan penguatan asersi, pengulangan terfokus di bawah. |
| `php vendor/bin/phpunit tests/Feature/PreparednessMenuAccessTest.php tests/Feature/DisasterReportTest.php tests/Feature/WebReportSubmissionIdempotencyTest.php --no-progress` | 25/25, 199 asersi. Subset ini tidak dijumlahkan ke pengujian penuh. |
| `php vendor/bin/phpunit "$q/DesignTest.php" --no-progress` | 1 tes, 23 asersi. Ekspor Blade lokal untuk Chrome termasuk dashboard dan laporan admin. |
| `flutter analyze --no-pub`, `flutter test --no-pub -r expanded` | Tidak ada masalah analyzer. Sebelum koreksi 368 tes, sesudahnya 369/369. Peringatan pustaka flutter_map tentang ketentuan penggunaan tile terlihat. |
| `flutter test --no-pub -r expanded "$q/bridge_test.dart"` | 1/1 lintas Dart dan kernel PHP. Batas koneksi dijelaskan pada laporan integrasi. |
| `.venv/Scripts/python.exe -m unittest discover -s tests -v` di ai-flood-service | 33/33, tanpa kamera atau layanan AI nyata. |
| `flutter build apk --debug --no-pub --dart-define=SIAGANOW_API_URL=http://10.0.2.2:8000/api -t lib/main.dart` | Lulus dengan direktori sementara proses yang pendek. Peringatan akses native JDK dan kompatibilitas Kotlin plugin flutter_timezone. |
| `adb -s emulator-5554 install -r build/app/outputs/flutter-apk/app-debug.apk` | Success. com.example.siaga_now_mobile, 200.352.591 byte, SHA-256 lokal dan terpasang f1416c7ebbd2e13ab14c3ab6df1056daa7abe109d7bd8c687cf1c224fe636b4f. |
| `git diff --check` pada kedua repo | Exit 0. Ada peringatan normalisasi CRLF. |

## Kinerja dan reliabilitas

- Pada enam proses Chrome baru 1440×900, FCP dengan app.js adalah 4.220, 2.232 dan 1.264 ms. Dengan respons kosong untuk app.js saja, FCP 1.304, 1.316 dan 2.284 ms. Jeda frame maksimum 917–1.396 ms dan satu tugas panjang 146–361 ms per proses. Lonjakan juga terjadi tanpa app.js. Itu menyingkirkan dugaan bahwa hanya animasi JS yang diperlukan untuk mereproduksinya. Render awal browser, font, CSS, rasterisasi dan beban host belum dipisahkan sepenuhnya. Tidak ada dasar untuk mengorbankan animasi yang sudah disetujui.
- Pengulangan dalam browser yang sama pada dua ukuran mencatat FCP 432/344 ms sesudah pembukaan desktop pertama dan 344/296/344 ms pada 390×844 dengan gerak biasa. Jeda frame p95 sekitar 7,1–7,3 ms untuk sampel hangat. Masing-masing 14 dan 11 jalur sumber tanpa pengulangan, CLS yang diamati 0. Penjajakan pertama saat host sibuk menghasilkan satu sampel satu frame tanpa FCP terukur. Nilai null tersebut tidak dianggap nol. Lihat JSON di bukti. Hanya Chrome headless di komputer ini.
- Android sdk_gphone64_x86_64 API 37, 1080×2400, tiga skala 1×. `adb -s emulator-5554 shell am start -S -W -n com.example.siaga_now_mobile/.MainActivity --es route /review/weather` melampaui ambang tunggu. Percobaan awal saat beban tinggi tercatat 53.133 ms pada event peluncuran Android, tidak dimasukkan ke median. Tiga pengulangan berikutnya 17.112, 15.256 dan 17.430 ms. Setelah tes utama selesai 17.370, 14.586 dan 18.177 ms. PSS kedua seri 319.665–323.873 KiB. Choreographer mencatat 637, 556 dan 730 frame terlewat pada tiga pengulangan terakhir. Tidak ada ANR dalam buffer event yang diperiksa atau FATAL EXCEPTION pada proses sampel. Timeout ADB bukan bukti ANR.
- Median MOTION-03 historis 7.310 ms lebih pendek. Kondisi host berbeda, penyebab perubahan belum terisolasi. Rute debug ini melewati I/O akun nyata dan pengingat, sehingga keterlambatan dapat muncul tanpa verifikasi API. Event wm_activity_launch_time mengukur tampilan aktivitas, bukan waktu raster Flutter murni. Kode menunggu waitUntilFirstFrameRasterized untuk animasi intro, tidak ada pengukuran khusus frame raster pada APK ini. PSS sampel tidak cukup untuk menyimpulkan kebocoran. Profil perangkat fisik dan release belum diuji. Periksa ulang dengan profiler pada perangkat uji sebelum pameran langsung.
- Seluruh sampel cold start akhirnya menampilkan halaman. Rute weather, intro, offline dan motion dikonfirmasi melalui penanda debug per proses. Perubahan tema, navigasi ke detail cuaca, tombol Back dan pengembalian tema awal diperiksa dengan tangkapan layar. Tidak ada kontak luar, pengubahan akun, atau pembacaan profil riil.

## Percobaan yang perlu diketahui saat mengulang

- Perintah build Android di atas pertama kali keluar 1 karena JDK gagal membuat koneksi loopback. TEMP dan TMP sementara khusus proses ke direktori pendek C:\College\sn-final01-tmp menyelesaikannya. Tidak mengubah konfigurasi mesin.
- `flutter test --no-pub -r expanded test/profile_page_photo_test.dart test/feature_lifecycle_layout_test.dart` awal keluar 1 karena SemanticsHandle tambahan masih aktif. Handle berlebih dihapus, asersi aksi semantik tetap diuji pada suite penuh.
- `node "$q/review.cjs" web home,maps,risk,report,history,profile,notices,notice,news,article,flood,landslide,stats,guide,login,register 1440,390 1440,390`, `node "$q/states.cjs"` dan `node "$q/browser.cjs" check` mengalami penutupan Chrome yang macet. Dua proses Node awal dihentikan setelah hasil tersimpan, rangkaian pertama keluar -2 dan browser awal -1. Pemeriksaan pengganti `node "$q/browser2.cjs" rerun` dan `node "$q/states2.cjs" sel` menggunakan penutupan berbatas waktu, masing-masing 18 dan 38 pemeriksaan lulus. Peringatan awalan PowerShell tidak valid pada dua pemanggilan browser tidak memengaruhi data karena hanya membaca HTML lokal dan tidak menjalankan Laravel. Pengujian form akhir `node "$q/form.cjs" control` lulus termasuk 422 sintetis dan 201. Tidak ada exception JS yang ditemukan pada 64 render utama.
- Tiga kegagalan awal bridge dicatat di laporan integrasi. Skrip pengukur Android pertama keluar 1 sebab mensyaratkan Status ok. Pengulangan mengukur event peluncuran, memeriksa PID dan memotret hasil. Pemeriksaan fokus awal memakai dumpsys window windows yang tidak memberikan baris fokus yang dibutuhkan. Guard menghentikan aksi sebelum tap. Pengulangan dengan dumpsys window mengonfirmasi paket dan penanda isolasi.
- Tidak melakukan perbaikan yang memerlukan kebijakan identitas, perubahan API, pemulihan akun, kalibrasi, penggantian kredensial, tanda tangan rilis, pembersihan data, atau koneksi provider. Daftar 35 item di luar COMPLETE ada pada rekonsiliasi.

## Berkas implementasi FINAL-01

Laravel — resources/views/informasi-banjir.blade.php, public/images/banjir.webp, public/images/cuaca_ekstrem.webp, resources/views/welcome.blade.php, resources/views/maps.blade.php, resources/views/risk-check.blade.php, resources/views/report.blade.php, public/js/report-submission.js dan tests/Feature/PreparednessMenuAccessTest.php. Berkas WebP bersumber dari assets/images/edukasi pada proyek Android. Jalur galeri tidak lagi bergantung pada unduhan Wikimedia. Tautan cadangan ke dokumentasi lain dipertahankan. Form mengaitkan aria-errormessage dan fokus ke bidang yang sesuai saat invalid, termasuk lokasi, dan membersihkan kaitan itu pada pengiriman ulang. Tidak ada perubahan aturan server.

Android — lib/main.dart, test/feature_lifecycle_layout_test.dart, test/profile_page_photo_test.dart. Rekaman pekerjaan di CODEX_PROGRESS.md, IMPLEMENTATION_PROGRESS.md dan STATUS_IMPLEMENTASI.md. Rekaman Laravel di CODEX_PROGRESS.md, IMPLEMENTATION_PROGRESS.md dan IMPLEMENTATION_STATUS.md serta lima dokumen FINAL-01. Berkas tes sementara dan ZIP berada di luar repositori.
