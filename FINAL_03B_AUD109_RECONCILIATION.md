# FINAL-03B · Rekonsiliasi AUD-109

Sumber kriteria dan status awal FINAL_03_AUD109_RECONCILIATION.md. Angka mengikuti seluruh kriteria tiap ID. Status dan catatan yang tidak tersentuh dibawa sebagai bukti historis. Pengujian ulang seluruh 109 lingkup tidak diklaim. Pekerjaan produk tambahan tercatat terpisah dalam matriks fitur.

| Status | FINAL-03 | FINAL-03B |
| --- | ---: | ---: |
| COMPLETE | 79 | 79 |
| PARTIAL | 9 | 9 |
| BLOCKED | 19 | 19 |
| WAITING_DEPENDENCY | 2 | 2 |
| NO_EVIDENCE | 0 | 0 |
| Total | 109 | 109 |

| ID | Lingkup awal | FINAL-03 | FINAL-03B | Bukti dan batas |
|---|---|---|---|---|
| IMP-00.01 | Browser startup | COMPLETE | COMPLETE | Bukti terdahulu · browser2.cjs |
| IMP-00.02 | Flutter runner | COMPLETE | COMPLETE | Bukti terdahulu · pubspec.lock feature_lifecycle_layout |
| IMP-00.03 | Live status summary and later design audit entries disagree on latest work | COMPLETE | COMPLETE | Bukti terdahulu · IMPLEMENTATION_STATUS.md IMPLEMENTATION_PROGRESS.md |
| IMP-00.04 | Metadata dan agregat MySQL aktif belum diotorisasi | BLOCKED | BLOCKED | Bukti terdahulu · Pemeriksaan metadata aktif sengaja tidak dijalankan. |
| IMP-00.90 | Initialize assigned task baseline and checkpoint | COMPLETE | COMPLETE | Bukti terdahulu · FINAL_QA_PROGRESS.md |
| IMP-01.01 | Pertahankan kosong sebagai unknown dan nol sebagai nilai eksplisit | COMPLETE | COMPLETE | Bukti terdahulu · report.blade.php DisasterReportTest |
| IMP-01.02 | Pertahankan provenance simulasi di notifikasi | COMPLETE | COMPLETE | Bukti terdahulu · FloodNotificationProvenance NotificationCenterTest notification_provenance |
| IMP-01.03 | Hero berita mengabaikan simulasi item | COMPLETE | COMPLETE | Bukti terdahulu · main.dart news_provenance |
| IMP-01.04 | Pisahkan foto profil menurut akun | COMPLETE | COMPLETE | Bukti terdahulu · profile_photo_service.dart profile_photo_isolation profile_page_photo |
| IMP-01.05 | Pertahankan pasangan metadata CAP dengan area | COMPLETE | COMPLETE | Bukti terdahulu · BmkgNowcast WeatherWarningTest |
| IMP-01.06 | Prakiraan kedaluwarsa tetap available | COMPLETE | COMPLETE | Bukti terdahulu · BmkgForecastService BmkgForecastTest |
| IMP-01.07 | Warning cache melewati expiry | COMPLETE | COMPLETE | Bukti terdahulu · BmkgNowcastSnapshot SharedNowcastTest |
| IMP-01.08 | XML non-RSS dapat diberi no_warning_found | COMPLETE | COMPLETE | Bukti terdahulu · BmkgNowcast WeatherWarningTest |
| IMP-01.09 | Expiry CAP malformed diperlakukan tidak berbatas | COMPLETE | COMPLETE | Bukti terdahulu · BmkgNowcast WeatherWarningTest |
| IMP-01.10 | Warning cocok menutupi detail yang gagal | COMPLETE | COMPLETE | Bukti terdahulu · BmkgNowcast WeatherWarningTest location_warning |
| IMP-01.11 | Weather lookup exception logging contains requested coordinates | COMPLETE | COMPLETE | Bukti terdahulu · WeatherWarningController WeatherWarningTest |
| IMP-01.12 | Jaga administrator aktif terakhir di HTTP dan CLI | COMPLETE | COMPLETE | Bukti terdahulu · AdminAccountMutations AdminDashboardTest |
| IMP-01.13 | Identitas telepon web dan API tidak konsisten | BLOCKED | BLOCKED | Validasi profil web dan Android sama pada endpoint baru. Identitas telepon saat registrasi dan kebijakan login lintas kanal belum diselaraskan. |
| IMP-01.14 | Throttle autentikasi berbeda antar kanal | COMPLETE | COMPLETE | Bukti terdahulu · AppServiceProvider AuthThrottleTest |
| IMP-01.15 | Respons 401 lama dapat menghapus sesi baru | COMPLETE | COMPLETE | Bukti terdahulu · main.dart auth_session_race |
| IMP-01.16 | Geocoder dapat menganggap koordinat malformed sebagai nol | COMPLETE | COMPLETE | Bukti terdahulu · risk-check.blade.php geocoder.test.cjs |
| IMP-01.17 | Status suspended tidak mencabut token | COMPLETE | COMPLETE | Suspend lewat dashboard, cookie lama ditolak dan bearer 401 setelah reaktivasi. |
| IMP-02.01 | Nowcast cold melakukan fan-out serial dan write | COMPLETE | COMPLETE | Bukti terdahulu · BmkgNowcast SharedNowcastTest |
| IMP-02.02 | Request keluar cuaca perlu kebijakan tujuan | COMPLETE | COMPLETE | Bukti terdahulu · BmkgNowcastDestination WeatherOutboundPolicyTest |
| IMP-02.03 | Opening notification switches read state through GET | COMPLETE | COMPLETE | Detail privat berhasil melalui GET. Tindakan POST pada dua klien menurunkan hitungan 4 → 3 → 2. Pengulangan tidak menggandakan tanda baca. |
| IMP-02.04 | Notification list caps at 100 while total unread counts all events | COMPLETE | COMPLETE | 33 event melalui cursor 30 + 3 dan read dua arah. Batas 100 berdasarkan tes regresi. |
| IMP-02.05 | Report history API caps records at 50 with no pagination | COMPLETE | COMPLETE | Bukti terdahulu · DisasterReportController ReportHistoryPaginationTest report_history_pagination |
| IMP-02.06 | Timestamp kejadian menerima waktu lokal tanpa offset | COMPLETE | COMPLETE | Bukti terdahulu · ReportEventTime ReportEventTimeTest |
| IMP-02.07 | Waktu laporan tanpa offset dan retry tanpa idempotency | COMPLETE | COMPLETE | Multipart nyata +07, respons terpotong, replay 200, konflik 409. |
| IMP-02.08 | Gagal menyimpan berkas bisa meninggalkan laporan tanpa bukti | COMPLETE | COMPLETE | PNG invalid 422 dan hash dua berkas valid cocok. |
| IMP-02.09 | Permintaan create dapat gagal setelah laporan tersimpan | COMPLETE | COMPLETE | 201 diputus, retry mengembalikan ID lama. |
| IMP-02.10 | Aturan satu grup memiliki cek lalu insert | COMPLETE | COMPLETE | Bukti terdahulu · FamilyGroupController FamilyGroupCreationConflictTest |
| IMP-02.11 | Dedup check-in menyimpan kunci terakhir | COMPLETE | COMPLETE | Bukti terdahulu · FamilyGroupController FamilyCheckInAtomicityTest |
| IMP-02.12 | Home web membaca flood event di luar fallback | COMPLETE | COMPLETE | Bukti terdahulu · web.php HomepageDataIsolationTest |
| IMP-02.13 | Budget analisis dan pemulihan job tidak sepadan | COMPLETE | COMPLETE | Bukti terdahulu · ReportAnalysisBudget ReportAiExecutionLifecycleTest |
| IMP-02.14 | Metadata banyak gambar hanya menyimpan model respons pertama | COMPLETE | COMPLETE | Bukti terdahulu · YoloReportAnalysisService ReportAiModelProvenanceTest |
| IMP-02.15 | Scheduler dapat kembali enqueue event pending | COMPLETE | COMPLETE | Bukti terdahulu · FloodAlertOutboxRecovery FloodAlertOutboxRecoveryTest |
| IMP-02.16 | File berita dan data dapat tidak sinkron | COMPLETE | COMPLETE | Bukti terdahulu · AdminNewsMutation AdminNewsFileIntegrityTest |
| IMP-02.17 | Rollback meninggalkan flood.simulate | PARTIAL | PARTIAL | Bukti terdahulu · Rollback memeriksa kepemilikan perubahan dan mempertahankan grant independen, berubah atau tanpa penanda. ManualFloodPermissionOwnershipTest. |
| IMP-02.18 | Cache per titik dan tanpa coalescing eksplisit | COMPLETE | COMPLETE | Bukti terdahulu · BmkgNowcastBudget WeatherCoordinationTest |
| IMP-02.19 | Outbox tidak memiliki indeks eksplisit untuk recovery berdasarkan status dan waktu | COMPLETE | COMPLETE | Bukti terdahulu · FloodAlertOutboxRecovery FloodAlertOutboxRecoveryTest |
| IMP-02.20 | Rollback migrasi admin dapat menghapus kolom yang sudah ada sebelumnya | COMPLETE | COMPLETE | Bukti terdahulu · AdminDashboardTest database/migrations |
| IMP-02.21 | Rollback manual event schema | COMPLETE | COMPLETE | Bukti terdahulu · ManualFloodPermissionOwnershipTest database/migrations |
| IMP-03.01 | GeoJSON belum memvalidasi struktur | COMPLETE | COMPLETE | Bukti terdahulu · HazardGeometryValidator HazardZoneGeometryTest |
| IMP-03.02 | Perubahan material mempertahankan verifikasi | COMPLETE | COMPLETE | Bukti terdahulu · VerificationRevision VerificationRevisionTest |
| IMP-03.03 | Verifikasi shelter tidak menulis kolom aktor | COMPLETE | COMPLETE | Bukti terdahulu · ShelterController VerificationRevisionTest |
| IMP-03.04 | Shelter cap diterapkan sebelum ranking jarak | COMPLETE | COMPLETE | Bukti terdahulu · ShelterDistanceRanking ShelterDistanceRankingTest |
| IMP-03.05 | Penolakan admin tidak memengaruhi status utama observasi | COMPLETE | COMPLETE | Bukti terdahulu · FloodDetectionService FloodObservationRejectionTest |
| IMP-03.06 | Status aktif admin dapat berbeda dari feed | COMPLETE | COMPLETE | Bukti terdahulu · AlertController AdminAlertEffectiveStatusTest |
| IMP-04.01 | Owner history exists; BRD vocabulary/transition and independent AI status still incomplete | COMPLETE | COMPLETE | Dua riwayat pemilik sesuai keputusan admin. |
| IMP-04.02 | Verified hazardZones passed but public renderer not found | COMPLETE | COMPLETE | Bukti terdahulu · PublicHazardOverlay PublicHazardOverlayTest hazard-overlay.test.cjs |
| IMP-04.03 | Entri menu adalah div aria-disabled | COMPLETE | COMPLETE | Bukti terdahulu · other-menu.blade.php PreparednessMenuAccessTest |
| IMP-04.04 | routeIs tidak mencakup news.show | COMPLETE | COMPLETE | Bukti terdahulu · site-navbar.blade.php NewsNavigationTest |
| IMP-05.01 | Review belum memiliki aturan transisi | COMPLETE | COMPLETE | Bukti terdahulu · ReportController AdminReportAuditConsistencyTest |
| IMP-05.02 | Status laporan belum memiliki graf transisi dan audit atomik | COMPLETE | COMPLETE | Dua transisi dan dua audit per laporan. Notifikasi privat terpisah. |
| IMP-05.03 | Audit dapat menghalangi logout | COMPLETE | COMPLETE | Bukti terdahulu · AdminAuthController AdminLogoutTest |
| IMP-05.04 | Kegagalan satu query dapat memutus dashboard | COMPLETE | COMPLETE | Bukti terdahulu · DashboardController AdminDashboardResilienceTest |
| IMP-05.05 | Admin cuaca tidak melihat expiry peringatan | COMPLETE | COMPLETE | Bukti terdahulu · AdminWeatherFreshnessTest resources/views/admin/weather.blade.php |
| IMP-05.06 | Visibilitas gambar draft berbeda dengan artikel | COMPLETE | COMPLETE | Draf dan media 404. Tampil setelah publish dan terlindungi lagi setelah ditarik. |
| IMP-05.07 | News CRUD exists; education static without traced editor | COMPLETE | COMPLETE | CRUD berita sesuai cakupan. Edukasi luring dibuka saat reverse dilepas. |
| IMP-06.01 | Flutter salah mengelompokkan tanggal BMKG berformat spasi | COMPLETE | COMPLETE | Bukti terdahulu · siaganow_formatters.dart api_models |
| IMP-06.02 | FCM tap suppresses read failure and lacks an explicit retry | COMPLETE | COMPLETE | Bukti terdahulu · flood_messaging.dart notification_read_reliability |
| IMP-06.03 | Bootstrap profil gagal setelah token disimpan | COMPLETE | COMPLETE | Bukti terdahulu · main.dart auth_bootstrap |
| IMP-06.04 | Receipt yang tidak lengkap diklaim submitted | COMPLETE | COMPLETE | Bukti terdahulu · main.dart report_receipt_integrity |
| IMP-06.05 | Risiko rumah hanya pending dan rawan receipt parsial | COMPLETE | COMPLETE | Bukti terdahulu · main.dart risk_report_batch05 |
| IMP-06.06 | Kegagalan check-in permanen dilabeli offline dan direplay | COMPLETE | COMPLETE | Bukti terdahulu · family_check_in_failure.dart family_check_in_retry |
| IMP-06.07 | Status pengingat server berbeda dari jadwal lokal | COMPLETE | COMPLETE | Bukti terdahulu · family_reminder_reconciler.dart family_reminder_reconciliation |
| IMP-06.08 | Timestamp check-in does not implement explicit Aman/Perlu Bantuan, checklist/meeting point or consented last location in this flow | PARTIAL | PARTIAL | Status eksplisit, kedaluwarsa, pesan, pertemuan, keluar, alih pemilik dan izin kontak tersedia. Kriteria asal masih mencakup checklist bersama dan lokasi terakhir dengan persetujuan. Tidak menambahkan pelacakan. |
| IMP-06.09 | Polling simulasi dapat terus berjalan pada tab tersembunyi | PARTIAL | PARTIAL | Bukti terdahulu · flood_polling_lifecycle_test membuktikan nol permintaan observasi warga saat pindah tab. Panel admin menghentikan video dan polling tersembunyi. |
| IMP-06.10 | Kegagalan polling flood mengubah provenance | PARTIAL | PARTIAL | Bukti terdahulu · Sumber privat tidak tampil di klien warga. Panel admin membatalkan nilai saat gagal, riwayat tetap terpisah. |
| IMP-06.11 | Confidence desimal string hilang di kartu Flutter | COMPLETE | COMPLETE | Bukti terdahulu · AiDetection ai_confidence_contract |
| IMP-06.12 | Malformed success dapat menjadi daftar kosong | COMPLETE | COMPLETE | Bukti terdahulu · api_read_contract.dart api_response_integrity |
| IMP-06.13 | Riwayat kehilangan alasan AI belum dikonfigurasi | BLOCKED | BLOCKED | Bukti terdahulu · Riwayat warga tidak memuat detail AI internal. Admin mempunyai status persiapan dan analisis. |
| IMP-06.14 | Rekomendasi shelter pascalapor tidak terhubung | BLOCKED | BLOCKED | Bukti terdahulu · Rekomendasi opsional dipahami klien. Belum ada sumber rekomendasi pascalapor yang disetujui. |
| IMP-06.15 | Pencarian shelter baru tidak selalu diproses | COMPLETE | COMPLETE | Pencarian web, marker, popup fasilitas dan 53 tempat tersisa diperiksa. API Android menerima data sama. Uji konsumen untuk jawaban terlambat lulus. |
| IMP-06.16 | Layar navigasi mengabaikan konfigurasi tile utama | COMPLETE | COMPLETE | Bukti terdahulu · map_tile_configuration.dart mapping_tile_configuration |
| IMP-06.17 | Public eligibility feeds without identified direct mobile consumer; route closure linkage absent | PARTIAL | PARTIAL | Bukti terdahulu · Menu Peringatan Dini meminta managed-alerts dan affected-roads. Tes baru memeriksa dua judul, sumber dan waktu verifikasi. Dokumentasi konsumen dikoreksi. |
| IMP-06.18 | Forgot Password in BRD; active reset flow not found and mechanism unresolved | BLOCKED | BLOCKED | Bukti terdahulu · Login tersedia tanpa alur pemulihan yang disepakati. |
| IMP-07.01 | Menu grup bergantung pada izin modul lain | COMPLETE | COMPLETE | Bukti terdahulu · resources/views/admin/layout.blade.php AdminDashboardTest admin-navigation.test.cjs |
| IMP-07.02 | Establish repeatable synthetic accessibility review | COMPLETE | COMPLETE | Bukti terdahulu · feature_lifecycle_layout browser2.cjs |
| IMP-07.03 | Admin sidebar | COMPLETE | COMPLETE | Bukti terdahulu · resources/views/admin/layout.blade.php admin-navigation.test.cjs |
| IMP-07.04 | Android icon actions | COMPLETE | COMPLETE | Bukti terdahulu · main.dart feature_lifecycle_layout |
| IMP-07.05 | Web report form | COMPLETE | COMPLETE | Bukti terdahulu · report-submission.js report.blade.php |
| IMP-07.06 | Web report/risk | COMPLETE | COMPLETE | Bukti terdahulu · other-menu.blade.php browser2.cjs |
| IMP-07.07 | Bottom bar | COMPLETE | COMPLETE | Bukti terdahulu · main.dart feature_lifecycle_layout |
| IMP-07.90 | Compare approved Figma frames on isolated build | BLOCKED | BLOCKED | Bukti terdahulu · Tangkapan lokal dan ukuran layar tersedia tanpa frame acuan yang disetujui. |
| IMP-08.01 | Tidak ada provider routing internal aktif | BLOCKED | BLOCKED | Bukti terdahulu · Intent arah eksternal tidak menjamin rute aman. |
| IMP-08.02 | FastAPI bawaan tidak menyediakan endpoint analisis foto | BLOCKED | BLOCKED | Bukti terdahulu · Klien analisis mengirim gambar ke endpoint terkonfigurasi. FastAPI webcam bukan model foto laporan. |
| IMP-08.03 | Satu kunci melayani dua trust boundary AI | PARTIAL | PARTIAL | AiCredentialScopesTest dan izin HTTP tersedia. Penerima eksternal belum diuji. |
| IMP-08.04 | Pengiriman gambar laporan ke analisis butuh kebijakan retensi | BLOCKED | BLOCKED | Bukti terdahulu · Jalur analisis privat tersedia. Pengujian hanya memakai berkas sintetis. |
| IMP-08.05 | Input toleransi gauge belum dinormalisasi defensif | PARTIAL | PARTIAL | Bukti terdahulu · Toleransi numerik finite nonnegatif dan default 15 px. Pengujian baru menolak bool, overflow dan nilai rusak pada input terkait tanpa mengubah ambang. |
| IMP-08.06 | Batas proses tidak menjadi batas global | COMPLETE | COMPLETE | Bukti terdahulu · ai-flood-service/app/main.py test_async_pipeline.py |
| IMP-08.07 | Stop tidak membuktikan cancellation inferensi yang sedang berjalan | COMPLETE | COMPLETE | Bukti terdahulu · flood-webcam.js flood-webcam.test.cjs |
| IMP-08.08 | Alamat mentah dikirim ke geocoder publik | BLOCKED | BLOCKED | Bukti terdahulu · Pencarian alamat dapat meneruskan teks ke penyedia eksternal. |
| IMP-08.90 | Verify BMKG contract in authorized staging | BLOCKED | BLOCKED | Provider dummy, belum staging. |
| IMP-08.91 | Verify FCM acceptance and Android delivery separately | BLOCKED | BLOCKED | Tanpa FCM nyata. |
| IMP-09.01 | Risk assessment retains pending and no calculated result | BLOCKED | BLOCKED | Android HTTP menyimpan pending dan hasil null. |
| IMP-09.02 | Interpolasi belum tervalidasi secara fisik | BLOCKED | BLOCKED | Bukti terdahulu · Interpolasi diuji sintetis. Akurasi lapangan belum diketahui. |
| IMP-09.03 | Bobot webcam tidak tersedia pada path yang ditinjau | BLOCKED | BLOCKED | Bukti terdahulu · Tanpa bobot terverifikasi sistem harus tetap UNKNOWN atau belum dikonfigurasi. |
| IMP-09.04 | Dataset dan provenance eksperimen belum tersedia | BLOCKED | BLOCKED | Bukti terdahulu · Provenance dan pemisahan eksperimen belum terbukti. |
| IMP-09.05 | Statistik aktual belum tersedia | BLOCKED | BLOCKED | Bukti terdahulu · Angka latihan terpisah dari statistik resmi. |
| IMP-09.06 | Nomor kontak perlu verifikasi terjadwal | PARTIAL | PARTIAL | Bukti terdahulu · Entri bawaan dan pribadi terpisah. Tidak ada panggilan uji. |
| IMP-09.90 | Onboard official hazard/shelter sources | BLOCKED | BLOCKED | Skema okupansi dan fasilitas tersedia. Tidak ada verifikasi lokasi lapangan atau sumber resmi baru. |
| IMP-10.01 | Build release menunjuk signing debug | BLOCKED | BLOCKED | Bukti terdahulu · Gradle release menggunakan signing debug. |
| IMP-10.02 | Transport perlu verifikasi konfigurasi release | WAITING_DEPENDENCY | WAITING_DEPENDENCY | HTTP debug lokal teruji, release HTTPS belum. |
| IMP-10.03 | Web CSS build inputs | COMPLETE | COMPLETE | Bukti terdahulu · resources/css/app.css vite.config.js |
| IMP-10.04 | Setup command has side effects | COMPLETE | COMPLETE | Bukti terdahulu · composer.json WORKFLOW_CHECKLIST.md |
| IMP-10.90 | Run target-engine migration and concurrency rehearsal | PARTIAL | PARTIAL | SQLite terisolasi berhasil naik, turun, naik dan menolak perubahan pemilik dengan hak kedaluwarsa. Belum ada beban tulis paralel di mesin target. |
| IMP-10.91 | Run integrated regression and staging release review | WAITING_DEPENDENCY | WAITING_DEPENDENCY | Regresi, browser, emulator dan HTTP terisolasi tersedia. Staging rilis dan perangkat fisik belum diuji. |
