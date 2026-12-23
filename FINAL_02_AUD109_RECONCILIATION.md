# FINAL-02 · Rekonsiliasi 109 tugas

| Status | FINAL-01 | FINAL-02 |
|---|---:|---:|
| COMPLETE | 74 | 79 |
| PARTIAL | 14 | 9 |
| BLOCKED | 19 | 19 |
| WAITING_DEPENDENCY | 2 | 2 |
| NO_EVIDENCE | 0 | 0 |
| Total | 109 | 109 |

Lima ID selesai pada kriteria asal, IMP-05.06, IMP-06.11, IMP-07.02, IMP-07.04, IMP-10.03. Sebanyak 30 ID tetap terbuka. Penilaian ini berlaku untuk lingkup teknis setiap ID. Persetujuan operasi, staging dan rilis tetap terpisah.

**PARTIAL** — IMP-02.17, IMP-06.08, IMP-06.09, IMP-06.10, IMP-06.17, IMP-08.03, IMP-08.05, IMP-09.06, IMP-10.90

**BLOCKED** — IMP-00.04, IMP-01.13, IMP-06.13, IMP-06.14, IMP-06.18, IMP-07.90, IMP-08.01, IMP-08.02, IMP-08.04, IMP-08.08, IMP-08.90, IMP-08.91, IMP-09.01, IMP-09.02, IMP-09.03, IMP-09.04, IMP-09.05, IMP-09.90, IMP-10.01

**WAITING_DEPENDENCY** — IMP-10.02, IMP-10.91

Sumber acuan adalah master_implementation_backlog.csv dan master_regression_test_matrix.csv AUD-15_20261207_043956, docs/IMPLEMENTATION_TRACKER.csv, FINAL_AUD109_RECONCILIATION.md dan kode saat ini. AC disalin dari kolom Acceptance. Ledger historis dan FINAL-01 tidak diubah. Bila batas keduanya berbeda, bukti berikut menjelaskan keputusan.

- IMP-05.06 memenuhi SN-REG-0087 melalui kebijakan privat yang sudah diterapkan dan tes konflik, kompensasi serta hak akses. Ledger membedakan cutover lama sebagai izin terpisah. Tidak ada klaim migrasi media aktif.
- IMP-06.11 memenuhi SN-REG-0079 melalui parser toleran dan bentuk kanonis yang terdokumentasi. Kartu lama sudah privat. Tidak disyaratkan membuka data deteksi warga.
- IMP-07.02 memenuhi SN-REG-0070 dalam cakupan sintetis HOME dan EDU. Langkah, fixture, ukuran dan hasil ada di FINAL_02_INTEGRATION.md. Belum ada sertifikasi aksesibilitas atau uji pembaca layar manusia.
- IMP-07.04 memenuhi SN-REG-0097 dengan tujuh target ikon yang diukur pada tema aplikasi, termasuk dua lokasi riwayat.
- IMP-10.03 memenuhi SN-REG-0101 berdasarkan konteks build terdokumentasi dan hash identik dari dua salinan bersih. Ini bukan persetujuan baseline rilis.
- Gate yang tetap dipertahankan mencakup asal grant historis (02.17), keputusan paritas (06.17), otorisasi di sisi penerima eksternal (08.03), batas override (08.05) dan metode risiko (09.01). Status pending saja belum memenuhi gate sains.

74 ID yang sudah selesai dibawa dari baseline. Kolom sumber awal tidak berarti seluruh tes historis diulang. Untuk 35 ID lain lihat FINAL_02_REMAINING_TASKS.md dan FINAL_02_INTEGRATION.md.

| ID | Temuan | Ledger | FINAL-01 | FINAL-02 | Sumber awal | Bukti atau batas FINAL-02 |
|---|---|---|---|---|---|---|
| IMP-00.01 | Browser startup | PARTIAL | COMPLETE | COMPLETE | browser2.cjs | Dibawa dari FINAL-01 |
| IMP-00.02 | Flutter runner | COMPLETE | COMPLETE | COMPLETE | pubspec.lock feature_lifecycle_layout | Dibawa dari FINAL-01 |
| IMP-00.03 | Live status summary and later design audit entries disagree on latest work | COMPLETE | COMPLETE | COMPLETE | IMPLEMENTATION_STATUS.md IMPLEMENTATION_PROGRESS.md | Dibawa dari FINAL-01 |
| IMP-00.04 | Metadata dan agregat MySQL aktif belum diotorisasi | BLOCKED_AUTHORIZATION | BLOCKED | BLOCKED | phpunit.xml IsolatedTestStorage | Pemeriksaan metadata aktif sengaja tidak dijalankan. |
| IMP-00.90 | Initialize assigned task baseline and checkpoint | COMPLETE | COMPLETE | COMPLETE | FINAL_QA_PROGRESS.md | Dibawa dari FINAL-01 |
| IMP-01.01 | Pertahankan kosong sebagai unknown dan nol sebagai nilai eksplisit | COMPLETE | COMPLETE | COMPLETE | report.blade.php DisasterReportTest | Dibawa dari FINAL-01 |
| IMP-01.02 | Pertahankan provenance simulasi di notifikasi | COMPLETE | COMPLETE | COMPLETE | FloodNotificationProvenance NotificationCenterTest notification_provenance | Dibawa dari FINAL-01 |
| IMP-01.03 | Hero berita mengabaikan simulasi item | COMPLETE | COMPLETE | COMPLETE | main.dart news_provenance | Dibawa dari FINAL-01 |
| IMP-01.04 | Pisahkan foto profil menurut akun | COMPLETE | COMPLETE | COMPLETE | profile_photo_service.dart profile_photo_isolation profile_page_photo | Dibawa dari FINAL-01 |
| IMP-01.05 | Pertahankan pasangan metadata CAP dengan area | COMPLETE | COMPLETE | COMPLETE | BmkgNowcast WeatherWarningTest | Dibawa dari FINAL-01 |
| IMP-01.06 | Prakiraan kedaluwarsa tetap available | COMPLETE | COMPLETE | COMPLETE | BmkgForecastService BmkgForecastTest | Dibawa dari FINAL-01 |
| IMP-01.07 | Warning cache melewati expiry | COMPLETE | COMPLETE | COMPLETE | BmkgNowcastSnapshot SharedNowcastTest | Dibawa dari FINAL-01 |
| IMP-01.08 | XML non-RSS dapat diberi no_warning_found | COMPLETE | COMPLETE | COMPLETE | BmkgNowcast WeatherWarningTest | Dibawa dari FINAL-01 |
| IMP-01.09 | Expiry CAP malformed diperlakukan tidak berbatas | COMPLETE | COMPLETE | COMPLETE | BmkgNowcast WeatherWarningTest | Dibawa dari FINAL-01 |
| IMP-01.10 | Warning cocok menutupi detail yang gagal | COMPLETE | COMPLETE | COMPLETE | BmkgNowcast WeatherWarningTest location_warning | Dibawa dari FINAL-01 |
| IMP-01.11 | Weather lookup exception logging contains requested coordinates | COMPLETE | COMPLETE | COMPLETE | WeatherWarningController WeatherWarningTest | Dibawa dari FINAL-01 |
| IMP-01.12 | Jaga administrator aktif terakhir di HTTP dan CLI | COMPLETE | COMPLETE | COMPLETE | AdminAccountMutations AdminDashboardTest | Dibawa dari FINAL-01 |
| IMP-01.13 | Identitas telepon web dan API tidak konsisten | BLOCKED_PRODUCT_DECISION | BLOCKED | BLOCKED | AuthController AuthPagesTest MobileApiTest | Aturan nomor web dan API belum seragam. |
| IMP-01.14 | Throttle autentikasi berbeda antar kanal | COMPLETE | COMPLETE | COMPLETE | AppServiceProvider AuthThrottleTest | Dibawa dari FINAL-01 |
| IMP-01.15 | Respons 401 lama dapat menghapus sesi baru | COMPLETE | COMPLETE | COMPLETE | main.dart auth_session_race | Dibawa dari FINAL-01 |
| IMP-01.16 | Geocoder dapat menganggap koordinat malformed sebagai nol | COMPLETE | COMPLETE | COMPLETE | risk-check.blade.php geocoder.test.cjs | Dibawa dari FINAL-01 |
| IMP-01.17 | Status suspended tidak mencabut token | COMPLETE | COMPLETE | COMPLETE | AdminAccountMutations AccountSuspensionRevocationTest | Dibawa dari FINAL-01 |
| IMP-02.01 | Nowcast cold melakukan fan-out serial dan write | COMPLETE | COMPLETE | COMPLETE | BmkgNowcast SharedNowcastTest | Dibawa dari FINAL-01 |
| IMP-02.02 | Request keluar cuaca perlu kebijakan tujuan | COMPLETE | COMPLETE | COMPLETE | BmkgNowcastDestination WeatherOutboundPolicyTest | Dibawa dari FINAL-01 |
| IMP-02.03 | Opening notification switches read state through GET | COMPLETE | COMPLETE | COMPLETE | NotificationCenterController NotificationReadSemanticsTest | Dibawa dari FINAL-01 |
| IMP-02.04 | Notification list caps at 100 while total unread counts all events | COMPLETE | COMPLETE | COMPLETE | FloodNotificationCenter NotificationPaginationTest notification_pagination | Dibawa dari FINAL-01 |
| IMP-02.05 | Report history API caps records at 50 with no pagination | COMPLETE | COMPLETE | COMPLETE | DisasterReportController ReportHistoryPaginationTest report_history_pagination | Dibawa dari FINAL-01 |
| IMP-02.06 | Timestamp kejadian menerima waktu lokal tanpa offset | COMPLETE | COMPLETE | COMPLETE | ReportEventTime ReportEventTimeTest | Dibawa dari FINAL-01 |
| IMP-02.07 | Waktu laporan tanpa offset dan retry tanpa idempotency | COMPLETE | COMPLETE | COMPLETE | main.dart ReportSubmissionIdempotencyTest report_receipt_integrity | Dibawa dari FINAL-01 |
| IMP-02.08 | Gagal menyimpan berkas bisa meninggalkan laporan tanpa bukti | COMPLETE | COMPLETE | COMPLETE | ReportEvidenceStorage ReportEvidenceIntegrityTest | Dibawa dari FINAL-01 |
| IMP-02.09 | Permintaan create dapat gagal setelah laporan tersimpan | COMPLETE | COMPLETE | COMPLETE | ReportAnalysisPreparation ReportPostCommitReceiptTest | Dibawa dari FINAL-01 |
| IMP-02.10 | Aturan satu grup memiliki cek lalu insert | COMPLETE | COMPLETE | COMPLETE | FamilyGroupController FamilyGroupCreationConflictTest | Dibawa dari FINAL-01 |
| IMP-02.11 | Dedup check-in menyimpan kunci terakhir | COMPLETE | COMPLETE | COMPLETE | FamilyGroupController FamilyCheckInAtomicityTest | Dibawa dari FINAL-01 |
| IMP-02.12 | Home web membaca flood event di luar fallback | COMPLETE | COMPLETE | COMPLETE | web.php HomepageDataIsolationTest | Dibawa dari FINAL-01 |
| IMP-02.13 | Budget analisis dan pemulihan job tidak sepadan | COMPLETE | COMPLETE | COMPLETE | ReportAnalysisBudget ReportAiExecutionLifecycleTest | Dibawa dari FINAL-01 |
| IMP-02.14 | Metadata banyak gambar hanya menyimpan model respons pertama | COMPLETE | COMPLETE | COMPLETE | YoloReportAnalysisService ReportAiModelProvenanceTest | Dibawa dari FINAL-01 |
| IMP-02.15 | Scheduler dapat kembali enqueue event pending | COMPLETE | COMPLETE | COMPLETE | FloodAlertOutboxRecovery FloodAlertOutboxRecoveryTest | Dibawa dari FINAL-01 |
| IMP-02.16 | File berita dan data dapat tidak sinkron | COMPLETE | COMPLETE | COMPLETE | AdminNewsMutation AdminNewsFileIntegrityTest | Dibawa dari FINAL-01 |
| IMP-02.17 | Rollback meninggalkan flood.simulate | PARTIAL | PARTIAL | PARTIAL | ManualFloodPermissionOwnershipTest | Rollback memeriksa kepemilikan perubahan dan mempertahankan grant independen, berubah atau tanpa penanda. ManualFloodPermissionOwnershipTest. |
| IMP-02.18 | Cache per titik dan tanpa coalescing eksplisit | COMPLETE | COMPLETE | COMPLETE | BmkgNowcastBudget WeatherCoordinationTest | Dibawa dari FINAL-01 |
| IMP-02.19 | Outbox tidak memiliki indeks eksplisit untuk recovery berdasarkan status dan waktu | COMPLETE | COMPLETE | COMPLETE | FloodAlertOutboxRecovery FloodAlertOutboxRecoveryTest | Dibawa dari FINAL-01 |
| IMP-02.20 | Rollback migrasi admin dapat menghapus kolom yang sudah ada sebelumnya | COMPLETE | COMPLETE | COMPLETE | AdminDashboardTest database/migrations | Dibawa dari FINAL-01 |
| IMP-02.21 | Rollback manual event schema | COMPLETE | COMPLETE | COMPLETE | ManualFloodPermissionOwnershipTest database/migrations | Dibawa dari FINAL-01 |
| IMP-03.01 | GeoJSON belum memvalidasi struktur | COMPLETE | COMPLETE | COMPLETE | HazardGeometryValidator HazardZoneGeometryTest | Dibawa dari FINAL-01 |
| IMP-03.02 | Perubahan material mempertahankan verifikasi | COMPLETE | COMPLETE | COMPLETE | VerificationRevision VerificationRevisionTest | Dibawa dari FINAL-01 |
| IMP-03.03 | Verifikasi shelter tidak menulis kolom aktor | COMPLETE | COMPLETE | COMPLETE | ShelterController VerificationRevisionTest | Dibawa dari FINAL-01 |
| IMP-03.04 | Shelter cap diterapkan sebelum ranking jarak | COMPLETE | COMPLETE | COMPLETE | ShelterDistanceRanking ShelterDistanceRankingTest | Dibawa dari FINAL-01 |
| IMP-03.05 | Penolakan admin tidak memengaruhi status utama observasi | COMPLETE | COMPLETE | COMPLETE | FloodDetectionService FloodObservationRejectionTest | Dibawa dari FINAL-01 |
| IMP-03.06 | Status aktif admin dapat berbeda dari feed | COMPLETE | COMPLETE | COMPLETE | AlertController AdminAlertEffectiveStatusTest | Dibawa dari FINAL-01 |
| IMP-04.01 | Owner history exists; BRD vocabulary/transition and independent AI status still incomplete | COMPLETE | COMPLETE | COMPLETE | report-status.blade.php ReportHistoryPaginationTest | Dibawa dari FINAL-01 |
| IMP-04.02 | Verified hazardZones passed but public renderer not found | COMPLETE | COMPLETE | COMPLETE | PublicHazardOverlay PublicHazardOverlayTest hazard-overlay.test.cjs | Dibawa dari FINAL-01 |
| IMP-04.03 | Entri menu adalah div aria-disabled | COMPLETE | COMPLETE | COMPLETE | other-menu.blade.php PreparednessMenuAccessTest | Dibawa dari FINAL-01 |
| IMP-04.04 | routeIs tidak mencakup news.show | COMPLETE | COMPLETE | COMPLETE | site-navbar.blade.php NewsNavigationTest | Dibawa dari FINAL-01 |
| IMP-05.01 | Review belum memiliki aturan transisi | COMPLETE | COMPLETE | COMPLETE | ReportController AdminReportAuditConsistencyTest | Dibawa dari FINAL-01 |
| IMP-05.02 | Status laporan belum memiliki graf transisi dan audit atomik | COMPLETE | COMPLETE | COMPLETE | ReportController AdminReportAuditConsistencyTest | Dibawa dari FINAL-01 |
| IMP-05.03 | Audit dapat menghalangi logout | COMPLETE | COMPLETE | COMPLETE | AdminAuthController AdminLogoutTest | Dibawa dari FINAL-01 |
| IMP-05.04 | Kegagalan satu query dapat memutus dashboard | COMPLETE | COMPLETE | COMPLETE | DashboardController AdminDashboardResilienceTest | Dibawa dari FINAL-01 |
| IMP-05.05 | Admin cuaca tidak melihat expiry peringatan | PARTIAL | COMPLETE | COMPLETE | AdminWeatherFreshnessTest resources/views/admin/weather.blade.php | Dibawa dari FINAL-01 |
| IMP-05.06 | Visibilitas gambar draft berbeda dengan artikel | PARTIAL | PARTIAL | COMPLETE | NewsMediaController AdminNewsFileIntegrityTest | Unggahan baru masuk penyimpanan privat. Akses mengikuti publikasi dan izin. AdminNewsFileIntegrityTest menguji kompensasi penggantian dan konflik relokasi. |
| IMP-05.07 | News CRUD exists; education static without traced editor | COMPLETE | COMPLETE | COMPLETE | ResidentGuides ResidentGuidesTest | Dibawa dari FINAL-01 |
| IMP-06.01 | Flutter salah mengelompokkan tanggal BMKG berformat spasi | COMPLETE | COMPLETE | COMPLETE | siaganow_formatters.dart api_models | Dibawa dari FINAL-01 |
| IMP-06.02 | FCM tap suppresses read failure and lacks an explicit retry | COMPLETE | COMPLETE | COMPLETE | flood_messaging.dart notification_read_reliability | Dibawa dari FINAL-01 |
| IMP-06.03 | Bootstrap profil gagal setelah token disimpan | COMPLETE | COMPLETE | COMPLETE | main.dart auth_bootstrap | Dibawa dari FINAL-01 |
| IMP-06.04 | Receipt yang tidak lengkap diklaim submitted | COMPLETE | COMPLETE | COMPLETE | main.dart report_receipt_integrity | Dibawa dari FINAL-01 |
| IMP-06.05 | Risiko rumah hanya pending dan rawan receipt parsial | COMPLETE | COMPLETE | COMPLETE | main.dart risk_report_batch05 | Dibawa dari FINAL-01 |
| IMP-06.06 | Kegagalan check-in permanen dilabeli offline dan direplay | COMPLETE | COMPLETE | COMPLETE | family_check_in_failure.dart family_check_in_retry | Dibawa dari FINAL-01 |
| IMP-06.07 | Status pengingat server berbeda dari jadwal lokal | COMPLETE | COMPLETE | COMPLETE | family_reminder_reconciler.dart family_reminder_reconciliation | Dibawa dari FINAL-01 |
| IMP-06.08 | Timestamp check-in does not implement explicit Aman/Perlu Bantuan, checklist/meeting point or consented last location in this flow | BLOCKED_PRODUCT_DECISION | PARTIAL | PARTIAL | FamilyParticipants family_participant | Status peserta dan berbagi opsional sudah tersedia. FamilyParticipantTest dan dua akun bridge. |
| IMP-06.09 | Polling simulasi dapat terus berjalan pada tab tersembunyi | COMPLETE | PARTIAL | PARTIAL | main.dart flood_polling_lifecycle | flood_polling_lifecycle_test membuktikan nol permintaan observasi warga saat pindah tab. Panel admin menghentikan video dan polling tersembunyi. |
| IMP-06.10 | Kegagalan polling flood mengubah provenance | COMPLETE | PARTIAL | PARTIAL | main.dart flood_polling_lifecycle | Sumber privat tidak tampil di klien warga. Panel admin membatalkan nilai saat gagal, riwayat tetap terpisah. |
| IMP-06.11 | Confidence desimal string hilang di kartu Flutter | COMPLETE | PARTIAL | COMPLETE | AiDetection ai_confidence_contract | AiDetection memakai decimal:4. API_CONTRACT mendefinisikan rasio string nullable. ai_confidence_contract_test menguji angka, string, nol dan nilai invalid. |
| IMP-06.12 | Malformed success dapat menjadi daftar kosong | COMPLETE | COMPLETE | COMPLETE | api_read_contract.dart api_response_integrity | Dibawa dari FINAL-01 |
| IMP-06.13 | Riwayat kehilangan alasan AI belum dikonfigurasi | COMPLETE | BLOCKED | BLOCKED | DisasterReportController docs/API_CONTRACT.md | Riwayat warga tidak memuat detail AI internal. Admin mempunyai status persiapan dan analisis. |
| IMP-06.14 | Rekomendasi shelter pascalapor tidak terhubung | BLOCKED_PRODUCT_DECISION | BLOCKED | BLOCKED | main.dart DisasterReportController | Rekomendasi opsional dipahami klien. Belum ada sumber rekomendasi pascalapor yang disetujui. |
| IMP-06.15 | Pencarian shelter baru tidak selalu diproses | COMPLETE | COMPLETE | COMPLETE | main.dart shelter_consumer | Dibawa dari FINAL-01 |
| IMP-06.16 | Layar navigasi mengabaikan konfigurasi tile utama | COMPLETE | COMPLETE | COMPLETE | map_tile_configuration.dart mapping_tile_configuration | Dibawa dari FINAL-01 |
| IMP-06.17 | Public eligibility feeds without identified direct mobile consumer; route closure linkage absent | BLOCKED_PRODUCT_DECISION | PARTIAL | PARTIAL | resident_menu.dart | Menu Peringatan Dini meminta managed-alerts dan affected-roads. Tes baru memeriksa dua judul, sumber dan waktu verifikasi. Dokumentasi konsumen dikoreksi. |
| IMP-06.18 | Forgot Password in BRD; active reset flow not found and mechanism unresolved | BLOCKED_PRODUCT_DECISION | BLOCKED | BLOCKED | main.dart routes/api.php | Login tersedia tanpa alur pemulihan yang disepakati. |
| IMP-07.01 | Menu grup bergantung pada izin modul lain | COMPLETE | COMPLETE | COMPLETE | resources/views/admin/layout.blade.php AdminDashboardTest admin-navigation.test.cjs | Dibawa dari FINAL-01 |
| IMP-07.02 | Establish repeatable synthetic accessibility review | WAITING_DEPENDENCY | PARTIAL | COMPLETE | feature_lifecycle_layout browser2.cjs | Fixture Blade, keyboard Chrome, uji semantik Flutter dan lebar sintetis dapat diulang dengan langkah dalam laporan integrasi. |
| IMP-07.03 | Admin sidebar | PARTIAL | COMPLETE | COMPLETE | resources/views/admin/layout.blade.php admin-navigation.test.cjs | Dibawa dari FINAL-01 |
| IMP-07.04 | Android icon actions | NO_EVIDENCE | PARTIAL | COMPLETE | main.dart feature_lifecycle_layout | Tema produksi menetapkan target 48 dp. Widget tests memeriksa tooltip, aksi tap, hit test dan ukuran pencarian serta muat ulang. |
| IMP-07.05 | Web report form | NO_EVIDENCE | COMPLETE | COMPLETE | report-submission.js report.blade.php | Dibawa dari FINAL-01 |
| IMP-07.06 | Web report/risk | NO_EVIDENCE | COMPLETE | COMPLETE | other-menu.blade.php browser2.cjs | Dibawa dari FINAL-01 |
| IMP-07.07 | Bottom bar | NO_EVIDENCE | COMPLETE | COMPLETE | main.dart feature_lifecycle_layout | Dibawa dari FINAL-01 |
| IMP-07.90 | Compare approved Figma frames on isolated build | BLOCKED_ENVIRONMENT | BLOCKED | BLOCKED | DESIGN_QA_REPORT.md | Tangkapan lokal dan ukuran layar tersedia tanpa frame acuan yang disetujui. |
| IMP-08.01 | Tidak ada provider routing internal aktif | BLOCKED_PROVIDER | BLOCKED | BLOCKED | routing_service.dart shelter_navigation | Intent arah eksternal tidak menjamin rute aman. |
| IMP-08.02 | FastAPI bawaan tidak menyediakan endpoint analisis foto | BLOCKED_PROVIDER | BLOCKED | BLOCKED | YoloReportAnalysisService ai-flood-service/app/main.py | Klien analisis mengirim gambar ke endpoint terkonfigurasi. FastAPI webcam bukan model foto laporan. |
| IMP-08.03 | Satu kunci melayani dua trust boundary AI | PARTIAL | PARTIAL | PARTIAL | AiCredentialScopes AiCredentialScopesTest | AiCredentialScopes dan pengujian identitas sintetis membatasi tujuan. Prosedur rotasi ada di prarilis. |
| IMP-08.04 | Pengiriman gambar laporan ke analisis butuh kebijakan retensi | BLOCKED_PRODUCT_DECISION | BLOCKED | BLOCKED | YoloReportAnalysisService | Jalur analisis privat tersedia. Pengujian hanya memakai berkas sintetis. |
| IMP-08.05 | Input toleransi gauge belum dinormalisasi defensif | PARTIAL | PARTIAL | PARTIAL | water_level.py test_water_level.py | Toleransi numerik finite nonnegatif dan default 15 px. Pengujian baru menolak bool, overflow dan nilai rusak pada input terkait tanpa mengubah ambang. |
| IMP-08.06 | Batas proses tidak menjadi batas global | COMPLETE | COMPLETE | COMPLETE | ai-flood-service/app/main.py test_async_pipeline.py | Dibawa dari FINAL-01 |
| IMP-08.07 | Stop tidak membuktikan cancellation inferensi yang sedang berjalan | COMPLETE | COMPLETE | COMPLETE | flood-webcam.js flood-webcam.test.cjs | Dibawa dari FINAL-01 |
| IMP-08.08 | Alamat mentah dikirim ke geocoder publik | BLOCKED_PRODUCT_DECISION | BLOCKED | BLOCKED | risk-check.blade.php geocoder.test.cjs | Pencarian alamat dapat meneruskan teks ke penyedia eksternal. |
| IMP-08.90 | Verify BMKG contract in authorized staging | BLOCKED_PROVIDER | BLOCKED | BLOCKED | BmkgNowcast WeatherWarningTest | Kontrak cuaca diuji lokal dengan kegagalan dan data simulasi. |
| IMP-08.91 | Verify FCM acceptance and Android delivery separately | BLOCKED_PROVIDER | BLOCKED | BLOCKED | flood_messaging.dart flood_messaging | Outbox, kontrak simulasi dan penanda baca diuji terpisah. Tidak ada push nyata. |
| IMP-09.01 | Risk assessment retains pending and no calculated result | BLOCKED_SCIENCE | BLOCKED | BLOCKED | RiskCheckController RiskCheckTest | Hasil null dan status pending dipertahankan. Ini hanya bukti penahanan hasil. |
| IMP-09.02 | Interpolasi belum tervalidasi secara fisik | BLOCKED_SCIENCE | BLOCKED | BLOCKED | water_level.py test_water_level.py | Interpolasi diuji sintetis. Akurasi lapangan belum diketahui. |
| IMP-09.03 | Bobot webcam tidak tersedia pada path yang ditinjau | BLOCKED_DATA | BLOCKED | BLOCKED | detector.py ai-flood-service/models | Tanpa bobot terverifikasi sistem harus tetap UNKNOWN atau belum dikonfigurasi. |
| IMP-09.04 | Dataset dan provenance eksperimen belum tersedia | BLOCKED_DATA | BLOCKED | BLOCKED | ai-flood-service/training | Provenance dan pemisahan eksperimen belum terbukti. |
| IMP-09.05 | Statistik aktual belum tersedia | BLOCKED_DATA | BLOCKED | BLOCKED | PublicInfoController statistik-kejadian.blade.php | Angka latihan terpisah dari statistik resmi. |
| IMP-09.06 | Nomor kontak perlu verifikasi terjadwal | BLOCKED_DATA | PARTIAL | PARTIAL | emergency_contacts_store.dart emergency_contacts | Entri bawaan dan pribadi terpisah. Tidak ada panggilan uji. |
| IMP-09.90 | Onboard official hazard/shelter sources | BLOCKED_DATA | BLOCKED | BLOCKED | PublicHazardOverlay VerificationRevisionTest | Zona dan shelter diverifikasi dengan data sintetis. Kekosongan tidak berarti aman. |
| IMP-10.01 | Build release menunjuk signing debug | BLOCKED_ENVIRONMENT | BLOCKED | BLOCKED | android/app/build.gradle.kts | Gradle release menggunakan signing debug. |
| IMP-10.02 | Transport perlu verifikasi konfigurasi release | WAITING_DEPENDENCY | WAITING_DEPENDENCY | WAITING_DEPENDENCY | AndroidManifest.xml main.dart | Manifest utama mengizinkan cleartext. URL emulator memakai HTTP lokal. |
| IMP-10.03 | Web CSS build inputs | COMPLETE | PARTIAL | COMPLETE | resources/css/app.css vite.config.js | Dua direktori kosong menerima input yang ditetapkan docs/SETUP dan salinan dependensi yang sama. Manifest dan tujuh aset cocok byte demi byte dengan checkout. |
| IMP-10.04 | Setup command has side effects | COMPLETE | COMPLETE | COMPLETE | composer.json WORKFLOW_CHECKLIST.md | Dibawa dari FINAL-01 |
| IMP-10.90 | Run target-engine migration and concurrency rehearsal | PARTIAL | PARTIAL | PARTIAL | database/migrations | SQLite menguji perilaku aplikasi. Mesin target dan bukti restore tidak tersedia. |
| IMP-10.91 | Run integrated regression and staging release review | WAITING_DEPENDENCY | WAITING_DEPENDENCY | WAITING_DEPENDENCY | FINAL_INTEGRATION_REPORT.md | Regresi lokal, APK debug dan alur isolasi tersedia. |
