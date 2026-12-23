# FINAL-03 · Validasi HTTP · 17 Desember 2026

Kedua repo main memiliki perubahan sebelumnya (55 web, 49 Android). Server utama loopback 8000 PID 13408. Emulator-5554, daftar reverse awal kosong. Lingkup hanya data buatan dan port loopback sementara. Tanpa perubahan .env, basis data aktif, tampilan, animasi, signing atau provider eksternal.

Jalur pemeriksaan routes/api.php dan routes/web.php → middleware Sanctum/akses aktif/izin admin → controller dan audit → halaman Blade dan ApiService Flutter. Kesenjangan awal di app/Http/Controllers/Admin/ReportController.php. Perubahan status hanya menulis audit, sedangkan FloodNotificationCenter mengirim simulasi publik. Kandidat perubahan berupa penyimpanan privat dalam transaksi yang sama, migrasi terpisah, akses terbatas pemilik di app/Http/Controllers/Api/ReportNotificationController.php serta tests/Feature/AdminReportAuditConsistencyTest.php. Tidak menggabungkan laporan ke aliran banjir. Flutter memakai entrypoint uji sementara di test dengan penyimpanan memori.

## Hasil akhir · 18 Desember 2026

**COMPLETE untuk alur laporan HTTP, persistensi privat, koreksi marker dan pemulihan. PARTIAL untuk keseluruhan matriks dan kesiapan rilis.** Laravel mencatat 231 respons termasuk 74 bertanda emulator. Pengujian dilakukan pada 17 Desember. Saat sesi dilanjutkan 18 Desember, server uji masih aktif pada loopback. Server itu dihentikan setelah pemeriksaan akhir.

1. app/Http/Controllers/Admin/ReportController.php menulis notifikasi privat di dalam transaksi perubahan status dan audit jika tabel tersedia. database/migrations/2026_12_17_230000_create_report_status_notifications_table.php diterapkan hanya pada basis data uji. app/Http/Controllers/Api/ReportNotificationController.php, routes/api.php dan docs/API_CONTRACT.md memisahkan feed pemilik dari simulasi banjir. tests/Feature/AdminReportAuditConsistencyTest.php mencakup rollback, duplikasi, isolasi dan baca berulang.
2. resources/js/maps.js mengimpor PNG Leaflet melalui Vite. Deteksi path berbasis nama sebelumnya meminta /marker-icon.png dan /marker-shadow.png yang mengembalikan 404. Browser sesudah build mendekode gambar 25 dan 41 px. Pencarian, pilihan marker dan popup kapasitas tetap berfungsi. Desain serta animasi dipertahankan.

## Verifikasi

- 20 kelas Laravel terpilih, 272 tes lulus dengan 2.728 asersi di SQLite dalam memori dan storage uji. Vite dan 59 tes JavaScript lulus. Sesudah harness dilepas 377 tes Flutter lulus. Pemberitahuan kebijakan tile flutter_map dan migrasi plugin Kotlin tetap muncul.
- Chrome 1360 × 920 dan emulator Android 1080 × 2400. Bukti 23 tangkapan dan rekaman admin-review.webm 13,04 detik serta android-workflows.mp4 25,16 detik, keduanya berhasil didekode. Tidak ada pengujian peranti fisik.
- 109 ID unik dengan 79 COMPLETE, 9 PARTIAL, 19 BLOCKED, 2 WAITING_DEPENDENCY dan 0 NO_EVIDENCE. Matriks dan laporan HTTP menjelaskan batas tiap alur. Detail upaya dan regresi tersedia dalam checks.md pada paket.

## Pemulihan

Pemetaan reverse, cache harness dan test/final03_692343430d.dart dilepas. APK utama lib/main.dart dipasang kembali dengan API asli dan SHA-256 identik. Aplikasi reguler tidak dijalankan ke server aktif. Hanya sesi terminal server uji dihentikan. 244 entri di direktori disposable diperiksa sebelum penghapusan. File SQLite, cookie, secret, media privat, log dan sesi sementara telah dihapus bersama direktori tersebut. Tidak ada perubahan permanen sumber Android, .env, signing, basis data aktif, commit, push atau deploy.
