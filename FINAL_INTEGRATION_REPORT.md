# FINAL-01 · Bukti integrasi Laravel, web dan Flutter

17 Desember 2026 · **Lulus untuk transaksi sintetis yang disebutkan. PARTIAL untuk koneksi jaringan Android dan operasi produksi.**

## Jalur yang dijalankan

`flutter test --no-pub -r expanded "$q/bridge_test.dart"` menjalankan ApiService asli dari lib/main.dart di Flutter host. BaseClient pengujian mengganti transport dengan pipa stdin/stdout menuju proses `php vendor/bin/phpunit "$q/BridgeTest.php" --no-progress`. Kernel Laravel menjalankan rute, middleware, validasi, Sanctum dan model yang sama dalam satu proses. Setiap permintaan memakai ulang SQLite memori yang sama dengan guard sesi dibersihkan. Kredensial sintetis hanya lewat memori. Tidak menyimpan isi respons dan header sensitif di arsip.

TestCase dan IsolatedTestStorage memeriksa konfigurasi efektif sebelum koneksi. SQLite :memory:, tanpa URL atau pemisahan read/write, cache dan sesi array, mail array, antrean sinkron serta storage uji terpisah. Queue dan Notification dipalsukan, HTTP provider dicegah atau diberi respons lokal. Tidak menjalankan seeder pada database yang sudah ada. Server 8000 tidak dikunjungi. APK tetap mengarah ke 10.0.2.2:8000/api saat peluncuran normal. Rute review menggunakan transport internal.

## Jejak transaksi lintas kanal

| Alur | Eksekusi dan hasil | Batas bukti |
|---|---|---|
| Identitas | POST /api/register 201, GET /api/user 200, POST /api/login 200, profil kedua kali 200 dan POST /api/logout 200 | Dua identitas sintetis. Pengisian form GUI Android dan jaringan TCP tidak dilalui oleh bridge. |
| Laporan masuk | ApiService.uploadReport mengirim field multipart termasuk nol eksplisit dan waktu lokal dengan offset +08. POST /api/reports 201 dengan ID dan submitted. | Transport menyalin fields ke kernel. Tidak menguji encoding multipart biner, lampiran atau kunci dari UI lewat pipa. |
| Admin | Akun dengan peran admin sintetis membaca daftar dan detail melalui rute web, lalu PATCH submitted → under_review → verified. Status database dan baris audit diperiksa. | actingAs untuk akses web admin. Login admin diuji terpisah. AI tidak berperan dalam konfirmasi. |
| Pemilik | Riwayat web memuat judul dan tidak memuat alasan internal. GET /api/reports?per_page=1 mengembalikan ID yang sama dengan verified. Akun kedua menerima daftar kosong. | Refresh diperlukan. Perubahan laporan tidak otomatis memicu push. Status diperiksa pada JSON yang diterima Dart, bukan piksel layar perangkat yang tersambung. |
| Keluarga | POST /api/family-groups, anggota, undangan dan penerimaan oleh akun kedua. PUT participants/{member}/safety dan GET /api/family-groups oleh pemilik mengonfirmasi safe. | Daftar grup adalah sumber roster, bukan respons detail. Tidak ada halaman warga web untuk mengelola keluarga. Tidak mengirim pesan. |
| Peringatan | Event sintetis dibuat di memori. GET /api/flood-notifications, POST {event}/read, GET ulang menghasilkan is_read=true. Halaman web pemilik menampilkan Sudah dibaca. | Tidak ada pengiriman FCM. |
| Berita | Draf tidak muncul di GET /api/news. PUT admin menerbitkan artikel uji. Daftar web dan GET ulang memuat judul sama. | RSS tidak dipanggil. |
| Shelter dan zona | Record terverifikasi sintetis dimasukkan ke memori. Web /maps dan GET /api/shelters?q=QC menemukan nama shelter yang sama. GET /api/hazard-zones memuat zona QC. | Geometri dan renderer diuji lagi secara komponen. Kecocokan piksel zona Android dengan web dan sumber resmi belum terbukti. |
| Cuaca dan panduan | GET /api/preparedness 200. GET /api/weather-forecast tanpa wilayah 503 ditangani ApiException. Saat mode demo diaktifkan terbatas pada tes, provider dipalsukan gagal. Blade menandai Data contoh dan Flutter menerima data_type simulation dengan suhu yang sama. | Kegagalan dan contoh sintetis, tanpa klaim data BMKG saat ini. |

Satu tes bridge selesai sukses dan proses PHPUnit turun dengan kode 0. Tahapan perbaikan harness sebelumnya gagal dengan kode 1 pada ekspektasi roster di endpoint detail, status 503 tanpa wilayah, lalu teks sumber yang tidak sama dengan label Blade. Perbaikan diarahkan pada cara pengujian sesuai kontrak aktual. Tidak ada perubahan kontrak API.

## Kontrak dan bukti pelengkap

- Acuan routes/api.php, routes/web.php, docs/API_CONTRACT.md, ApiService, api_read_contract.dart, siaganow_formatters.dart dan model Flutter. Daftar API publik tidak memerlukan token. Laporan, keluarga dan notifikasi membutuhkan Sanctum, kemampuan mobile dan akun aktif. Data deteksi AI dan catatan tinjauan internal dibatasi ke admin berizin. Catatan YOLO lama bukan dasar membuka akses baru.
- ReportHistoryPaginationTest, NotificationPaginationTest dan pasangan tes Flutter memeriksa cursor, akhir daftar, kesalahan serta pergantian akun. Default riwayat laporan 50, notifikasi klien 30. ApiErrorContractTest, api_response_integrity dan api_reliability memeriksa respons rusak, null, 401, 422, kegagalan sementara dan respons parsial. Waktu kejadian, zona, pengelompokan dan nol tidak boleh disamakan dengan nilai hilang.
- ReportSubmissionIdempotencyTest, WebReportSubmissionIdempotencyTest, ReportEvidenceIntegrityTest, report_receipt_integrity dan report-submission.test.cjs melengkapi cakupan pengiriman ulang, dokumen bukti dan konfirmasi. Chrome memeriksa 422, fokus, percobaan berikutnya dan sukses setelah 201. theme_and_media_url dan AdminNewsFileIntegrityTest memeriksa URL media dan privasi draf. Pemeriksaan tersebut terpisah dari bridge.
- Tidak ada bukti DNS, TLS, browser cookie lintas jaringan, kondisi perangkat fisik, multipart melalui reverse proxy, pengiriman provider, scheduler atau eksekusi worker jangka panjang. Lingkungan integrasi penuh membutuhkan target staging terpisah yang diizinkan, konfigurasi transport serta data uji nonproduksi. Tidak diperlukan server baru untuk bukti lokal ini.
