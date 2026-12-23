# FINAL-01A · Rekonsiliasi AUD-15

17 Desember 2026. Identitas tugas cocok satu per satu antara master_implementation_backlog.csv, implementation_progress_tracker.csv dalam SIAGANOW_AUDITS/AUD-15_20261207_043956/05_IMPLEMENTATION_PROGRAM dan docs/IMPLEMENTATION_TRACKER.csv. Masing-masing memuat 109 ID unik. Template awal NOT_STARTED tidak menggambarkan hasil kerja. Ledger historis mencatat 73 COMPLETE, 8 PARTIAL, 21 BLOCKED, 3 WAITING_DEPENDENCY dan 4 NO_EVIDENCE. Ledger dan arsip asli dibiarkan utuh.

**Penilaian saat ini** · 74 COMPLETE, 19 BLOCKED, 14 PARTIAL, 2 WAITING_DEPENDENCY, 0 NO_EVIDENCE.

COMPLETE berlaku pada kriteria lokal atau keputusan terdokumentasi untuk masing-masing baris. PARTIAL berarti ada bagian atau cakupan yang belum terbukti. BLOCKED memerlukan keputusan, data, kredensial atau izin. WAITING_DEPENDENCY bergantung pada lingkungan selanjutnya. NO_EVIDENCE dipakai jika bukti tidak dapat ditemukan. Tidak satu pun baris menyatakan sertifikasi produksi.

Bukti memakai nama pendek kelas Laravel di app, tes di tests/Feature, tests/browser, ai-flood-service/tests atau SiagaNowMobile/test (akhiran _test.dart dihilangkan). Berkas Dart mengacu pada lib. Nama browser2.cjs mengacu pada penguji sementara terisolasi. Kolom runtime memberi bukti tambahan di luar tes komponen. “Terkait” berarti hanya bagian alur yang tercantum di FINAL_INTEGRATION_REPORT.md, tanpa menggeneralisasi semua kasus. Tanda — berarti tidak ada klaim runtime lintas kanal. Status historis untuk concurrency dan restore diperiksa terhadap laporan lama, tanpa mengulang MySQL aktif. Rincian ekuivalensi teknis dan batas pengujian ada pada matriks fitur.

| ID | Temuan asli | Ledger | FINAL-01 | Sumber dan regresi | Runtime | Kesimpulan atau sisa pekerjaan |
|---|---|---|---|---|---|---|
| IMP-00.01 | Browser startup | PARTIAL | COMPLETE | browser2.cjs | UI lokal | about:blank, dokumen sintetis dan halaman Blade tanpa akses jaringan luar dibuka berurutan. |
| IMP-00.02 | Flutter runner | COMPLETE | COMPLETE | pubspec.lock feature_lifecycle_layout | UI lokal | Runner Flutter, analyzer dan tes saat ini berjalan. |
| IMP-00.03 | Live status summary and later design audit entries disagree on latest work | COMPLETE | COMPLETE | IMPLEMENTATION_STATUS.md IMPLEMENTATION_PROGRESS.md | — | Ringkasan dibedakan dari arsip dan status aktif dilaporkan terpisah. |
| IMP-00.04 | Metadata dan agregat MySQL aktif belum diotorisasi | BLOCKED_AUTHORIZATION | BLOCKED | phpunit.xml IsolatedTestStorage | — | Metadata MySQL aktif di luar izin. Diperlukan ekspor tersanitasi atau persetujuan khusus. |
| IMP-00.90 | Initialize assigned task baseline and checkpoint | COMPLETE | COMPLETE | FINAL_QA_PROGRESS.md | — | Dua repo main, baseline perubahan, tracker dan batas isolasi diperiksa. |
| IMP-01.01 | Pertahankan kosong sebagai unknown dan nol sebagai nilai eksplisit | COMPLETE | COMPLETE | report.blade.php DisasterReportTest | — | Nol eksplisit berbeda dari nilai kosong. |
| IMP-01.02 | Pertahankan provenance simulasi di notifikasi | COMPLETE | COMPLETE | FloodNotificationProvenance NotificationCenterTest notification_provenance | Integrasi terkait | Sumber manual, webcam dan lama dibedakan. |
| IMP-01.03 | Hero berita mengabaikan simulasi item | COMPLETE | COMPLETE | main.dart news_provenance | — | Label item dipertahankan saat metadata daftar berbeda. |
| IMP-01.04 | Pisahkan foto profil menurut akun | COMPLETE | COMPLETE | profile_photo_service.dart profile_photo_isolation profile_page_photo | — | Folder per akun dan blokir I/O foto pada review sintetis. |
| IMP-01.05 | Pertahankan pasangan metadata CAP dengan area | COMPLETE | COMPLETE | BmkgNowcast WeatherWarningTest | — | Pasangan area dan metadata CAP dipertahankan. |
| IMP-01.06 | Prakiraan kedaluwarsa tetap available | COMPLETE | COMPLETE | BmkgForecastService BmkgForecastTest | — | Periode dinilai terhadap jam permintaan. |
| IMP-01.07 | Warning cache melewati expiry | COMPLETE | COMPLETE | BmkgNowcastSnapshot SharedNowcastTest | — | Kedaluwarsa diperiksa sesudah cache. |
| IMP-01.08 | XML non-RSS dapat diberi no_warning_found | COMPLETE | COMPLETE | BmkgNowcast WeatherWarningTest | — | Umpan rusak tetap tidak diketahui. |
| IMP-01.09 | Expiry CAP malformed diperlakukan tidak berbatas | COMPLETE | COMPLETE | BmkgNowcast WeatherWarningTest | — | Waktu rusak tidak memperpanjang masa berlaku. |
| IMP-01.10 | Warning cocok menutupi detail yang gagal | COMPLETE | COMPLETE | BmkgNowcast WeatherWarningTest location_warning | — | Hasil sebagian tetap ditandai. |
| IMP-01.11 | Weather lookup exception logging contains requested coordinates | COMPLETE | COMPLETE | WeatherWarningController WeatherWarningTest | — | Kesalahan tidak memerlukan pencatatan koordinat mentah. |
| IMP-01.12 | Jaga administrator aktif terakhir di HTTP dan CLI | COMPLETE | COMPLETE | AdminAccountMutations AdminDashboardTest | — | Guard HTTP dan CLI. Bukti persaingan dua koneksi dari BATCH08 historis. |
| IMP-01.13 | Identitas telepon web dan API tidak konsisten | BLOCKED_PRODUCT_DECISION | BLOCKED | AuthController AuthPagesTest MobileApiTest | — | Aturan duplikasi nomor berbeda. Keputusan normalisasi dan data lama diperlukan. |
| IMP-01.14 | Throttle autentikasi berbeda antar kanal | COMPLETE | COMPLETE | AppServiceProvider AuthThrottleTest | — | Pembatasan permintaan kedua kanal diuji. |
| IMP-01.15 | Respons 401 lama dapat menghapus sesi baru | COMPLETE | COMPLETE | main.dart auth_session_race | — | Generasi sesi melindungi respons lama. |
| IMP-01.16 | Geocoder dapat menganggap koordinat malformed sebagai nol | COMPLETE | COMPLETE | risk-check.blade.php geocoder.test.cjs | UI lokal | Koordinat dan hasil yang datang terlambat diperiksa. |
| IMP-01.17 | Status suspended tidak mencabut token | COMPLETE | COMPLETE | AdminAccountMutations AccountSuspensionRevocationTest | — | Cabut token saat penangguhan. |
| IMP-02.01 | Nowcast cold melakukan fan-out serial dan write | COMPLETE | COMPLETE | BmkgNowcast SharedNowcastTest | — | Snapshot bersama dengan penyegaran terjadwal. |
| IMP-02.02 | Request keluar cuaca perlu kebijakan tujuan | COMPLETE | COMPLETE | BmkgNowcastDestination WeatherOutboundPolicyTest | — | Kebijakan tujuan layanan cuaca pada jalur yang diuji. |
| IMP-02.03 | Opening notification switches read state through GET | COMPLETE | COMPLETE | NotificationCenterController NotificationReadSemanticsTest | Integrasi terkait | GET pasif, operasi baca eksplisit. |
| IMP-02.04 | Notification list caps at 100 while total unread counts all events | COMPLETE | COMPLETE | FloodNotificationCenter NotificationPaginationTest notification_pagination | — | Daftar berpaginasi dan hitung belum dibaca. |
| IMP-02.05 | Report history API caps records at 50 with no pagination | COMPLETE | COMPLETE | DisasterReportController ReportHistoryPaginationTest report_history_pagination | Integrasi terkait | Cursor per pemilik. |
| IMP-02.06 | Timestamp kejadian menerima waktu lokal tanpa offset | COMPLETE | COMPLETE | ReportEventTime ReportEventTimeTest | Integrasi terkait | Offset Indonesia eksplisit untuk input baru. |
| IMP-02.07 | Waktu laporan tanpa offset dan retry tanpa idempotency | COMPLETE | COMPLETE | main.dart ReportSubmissionIdempotencyTest report_receipt_integrity | — | Offset dan kunci retry diuji terpisah dari integrasi dasar. |
| IMP-02.08 | Gagal menyimpan berkas bisa meninggalkan laporan tanpa bukti | COMPLETE | COMPLETE | ReportEvidenceStorage ReportEvidenceIntegrityTest | — | Kompensasi penyimpanan gagal. |
| IMP-02.09 | Permintaan create dapat gagal setelah laporan tersimpan | COMPLETE | COMPLETE | ReportAnalysisPreparation ReportPostCommitReceiptTest | — | Commit dan dispatch terpisah. |
| IMP-02.10 | Aturan satu grup memiliki cek lalu insert | COMPLETE | COMPLETE | FamilyGroupController FamilyGroupCreationConflictTest | — | Konflik pembuatan grup direspons. |
| IMP-02.11 | Dedup check-in menyimpan kunci terakhir | COMPLETE | COMPLETE | FamilyGroupController FamilyCheckInAtomicityTest | — | Deduplikasi check-in atomik dalam cakupan tes. |
| IMP-02.12 | Home web membaca flood event di luar fallback | COMPLETE | COMPLETE | web.php HomepageDataIsolationTest | — | Data sumber yang gagal tidak menjatuhkan seluruh halaman. |
| IMP-02.13 | Budget analisis dan pemulihan job tidak sepadan | COMPLETE | COMPLETE | ReportAnalysisBudget ReportAiExecutionLifecycleTest | — | Budget dan pemulihan pekerjaan sintetis. |
| IMP-02.14 | Metadata banyak gambar hanya menyimpan model respons pertama | COMPLETE | COMPLETE | YoloReportAnalysisService ReportAiModelProvenanceTest | — | Identitas model untuk beberapa gambar. |
| IMP-02.15 | Scheduler dapat kembali enqueue event pending | COMPLETE | COMPLETE | FloodAlertOutboxRecovery FloodAlertOutboxRecoveryTest | — | Pemulihan outbox dibatasi. |
| IMP-02.16 | File berita dan data dapat tidak sinkron | COMPLETE | COMPLETE | AdminNewsMutation AdminNewsFileIntegrityTest | — | Kompensasi perubahan berkas. |
| IMP-02.17 | Rollback meninggalkan flood.simulate | PARTIAL | PARTIAL | ManualFloodPermissionOwnershipTest | — | Grant terbaru teruji. Kepemilikan grant lama belum dapat dipastikan. |
| IMP-02.18 | Cache per titik dan tanpa coalescing eksplisit | COMPLETE | COMPLETE | BmkgNowcastBudget WeatherCoordinationTest | — | Penggabungan kerja cache dan penguncian. |
| IMP-02.19 | Outbox tidak memiliki indeks eksplisit untuk recovery berdasarkan status dan waktu | COMPLETE | COMPLETE | FloodAlertOutboxRecovery FloodAlertOutboxRecoveryTest | — | Indeks recovery ada pada migrasi, penerapan produksi belum diperiksa. |
| IMP-02.20 | Rollback migrasi admin dapat menghapus kolom yang sudah ada sebelumnya | COMPLETE | COMPLETE | AdminDashboardTest database/migrations | — | Perlindungan skema admin. Bukti pemulihan MySQL berasal dari BATCH09. |
| IMP-02.21 | Rollback manual event schema | COMPLETE | COMPLETE | ManualFloodPermissionOwnershipTest database/migrations | — | Forward recovery tercatat pada BATCH09. Tidak menguji down aktif. |
| IMP-03.01 | GeoJSON belum memvalidasi struktur | COMPLETE | COMPLETE | HazardGeometryValidator HazardZoneGeometryTest | — | Validasi jenis, struktur dan batas geometri. |
| IMP-03.02 | Perubahan material mempertahankan verifikasi | COMPLETE | COMPLETE | VerificationRevision VerificationRevisionTest | — | Perubahan material mencabut verifikasi. |
| IMP-03.03 | Verifikasi shelter tidak menulis kolom aktor | COMPLETE | COMPLETE | ShelterController VerificationRevisionTest | — | Aktor verifikasi disimpan. |
| IMP-03.04 | Shelter cap diterapkan sebelum ranking jarak | COMPLETE | COMPLETE | ShelterDistanceRanking ShelterDistanceRankingTest | Integrasi terkait | Ranking jarak mendahului pembatasan. |
| IMP-03.05 | Penolakan admin tidak memengaruhi status utama observasi | COMPLETE | COMPLETE | FloodDetectionService FloodObservationRejectionTest | — | Observasi ditolak keluar dari hasil efektif. |
| IMP-03.06 | Status aktif admin dapat berbeda dari feed | COMPLETE | COMPLETE | AlertController AdminAlertEffectiveStatusTest | — | Status tampil diselaraskan dengan masa berlaku. |
| IMP-04.01 | Owner history exists; BRD vocabulary/transition and independent AI status still incomplete | COMPLETE | COMPLETE | report-status.blade.php ReportHistoryPaginationTest | Integrasi terkait | Alur pemilik sampai diverifikasi. Catatan internal tidak dibagikan. |
| IMP-04.02 | Verified hazardZones passed but public renderer not found | COMPLETE | COMPLETE | PublicHazardOverlay PublicHazardOverlayTest hazard-overlay.test.cjs | Integrasi terkait | Proyeksi zona dibatasi pada data yang layak. |
| IMP-04.03 | Entri menu adalah div aria-disabled | COMPLETE | COMPLETE | other-menu.blade.php PreparednessMenuAccessTest | UI lokal | Tujuan statistik aktif, ketersediaan data dijelaskan. |
| IMP-04.04 | routeIs tidak mencakup news.show | COMPLETE | COMPLETE | site-navbar.blade.php NewsNavigationTest | UI lokal | Detail artikel mempertahankan konteks berita. |
| IMP-05.01 | Review belum memiliki aturan transisi | COMPLETE | COMPLETE | ReportController AdminReportAuditConsistencyTest | Integrasi terkait | Aturan tinjauan dan kewajiban alasan. |
| IMP-05.02 | Status laporan belum memiliki graf transisi dan audit atomik | COMPLETE | COMPLETE | ReportController AdminReportAuditConsistencyTest | Integrasi terkait | Status dan audit satu transaksi. |
| IMP-05.03 | Audit dapat menghalangi logout | COMPLETE | COMPLETE | AdminAuthController AdminLogoutTest | — | Kegagalan audit tidak menghalangi keluar. |
| IMP-05.04 | Kegagalan satu query dapat memutus dashboard | COMPLETE | COMPLETE | DashboardController AdminDashboardResilienceTest | — | Isolasi kueri statistik. |
| IMP-05.05 | Admin cuaca tidak melihat expiry peringatan | PARTIAL | COMPLETE | AdminWeatherFreshnessTest resources/views/admin/weather.blade.php | — | Waktu kedaluwarsa per baris dan kesegaran snapshot diuji terpisah. |
| IMP-05.06 | Visibilitas gambar draft berbeda dengan artikel | PARTIAL | PARTIAL | NewsMediaController AdminNewsFileIntegrityTest | Integrasi terkait | Jalur media draf terlindungi. Migrasi penyimpanan lama belum diverifikasi. |
| IMP-05.07 | News CRUD exists; education static without traced editor | COMPLETE | COMPLETE | ResidentGuides ResidentGuidesTest | — | Edukasi statis melalui tinjauan kode, berita melalui pengelola publikasi. |
| IMP-06.01 | Flutter salah mengelompokkan tanggal BMKG berformat spasi | COMPLETE | COMPLETE | siaganow_formatters.dart api_models | — | Pengelompokan tanggal diuji lokal. |
| IMP-06.02 | FCM tap suppresses read failure and lacks an explicit retry | COMPLETE | COMPLETE | flood_messaging.dart notification_read_reliability | — | Kegagalan baca dapat dicoba ulang. Penerimaan FCM terpisah. |
| IMP-06.03 | Bootstrap profil gagal setelah token disimpan | COMPLETE | COMPLETE | main.dart auth_bootstrap | — | Pemulihan nonblokir dan akses terbatas sampai terverifikasi. |
| IMP-06.04 | Receipt yang tidak lengkap diklaim submitted | COMPLETE | COMPLETE | main.dart report_receipt_integrity | — | Respons tidak lengkap tidak menjadi sukses. |
| IMP-06.05 | Risiko rumah hanya pending dan rawan receipt parsial | COMPLETE | COMPLETE | main.dart risk_report_batch05 | — | Tanda terima risiko dan status pending. |
| IMP-06.06 | Kegagalan check-in permanen dilabeli offline dan direplay | COMPLETE | COMPLETE | family_check_in_failure.dart family_check_in_retry | — | Kegagalan permanen tidak diulang sebagai luring. |
| IMP-06.07 | Status pengingat server berbeda dari jadwal lokal | COMPLETE | COMPLETE | family_reminder_reconciler.dart family_reminder_reconciliation | — | Rekonsiliasi status dan pengingat lokal melalui mock. |
| IMP-06.08 | Timestamp check-in does not implement explicit Aman/Perlu Bantuan, checklist/meeting point or consented last location in this flow | BLOCKED_PRODUCT_DECISION | PARTIAL | FamilyParticipants family_participant | Integrasi terkait | Status eksplisit dan izin tersedia. Persetujuan cakupan bantuan dan berbagi lokasi tetap dibatasi. |
| IMP-06.09 | Polling simulasi dapat terus berjalan pada tab tersembunyi | COMPLETE | PARTIAL | main.dart flood_polling_lifecycle | — | Pemantauan live dibatasi admin. Polling warga lama bukan jalur aktif. |
| IMP-06.10 | Kegagalan polling flood mengubah provenance | COMPLETE | PARTIAL | main.dart flood_polling_lifecycle | — | Kontrak polling lama berubah. Jangan membuka data deteksi untuk mengejar kesetaraan. |
| IMP-06.11 | Confidence desimal string hilang di kartu Flutter | COMPLETE | PARTIAL | AiDetection ai_confidence_contract | — | Parser angka diuji secara terbatas. Tidak ada kartu deteksi privat untuk warga. |
| IMP-06.12 | Malformed success dapat menjadi daftar kosong | COMPLETE | COMPLETE | api_read_contract.dart api_response_integrity | — | Respons rusak dibedakan dari daftar kosong. |
| IMP-06.13 | Riwayat kehilangan alasan AI belum dikonfigurasi | COMPLETE | BLOCKED | DisasterReportController docs/API_CONTRACT.md | — | AI internal dikecualikan dari riwayat warga. Kriteria lama bertentangan dengan batas privasi. |
| IMP-06.14 | Rekomendasi shelter pascalapor tidak terhubung | BLOCKED_PRODUCT_DECISION | BLOCKED | main.dart DisasterReportController | — | Klien menerima rekomendasi opsional. Tidak ada kontrak pengiriman rekomendasi terverifikasi. |
| IMP-06.15 | Pencarian shelter baru tidak selalu diproses | COMPLETE | COMPLETE | main.dart shelter_consumer | — | Respons pencarian dan perubahan kueri ditangani. |
| IMP-06.16 | Layar navigasi mengabaikan konfigurasi tile utama | COMPLETE | COMPLETE | map_tile_configuration.dart mapping_tile_configuration | — | Konfigurasi tile dan atribusi dibagikan. |
| IMP-06.17 | Public eligibility feeds without identified direct mobile consumer; route closure linkage absent | BLOCKED_PRODUCT_DECISION | PARTIAL | resident_menu.dart | — | Konsumen peringatan dan jalan ada. Paritas terhadap penutupan rute belum dibuktikan. |
| IMP-06.18 | Forgot Password in BRD; active reset flow not found and mechanism unresolved | BLOCKED_PRODUCT_DECISION | BLOCKED | main.dart routes/api.php | — | Mekanisme pemulihan akun perlu persetujuan. |
| IMP-07.01 | Menu grup bergantung pada izin modul lain | COMPLETE | COMPLETE | resources/views/admin/layout.blade.php AdminDashboardTest admin-navigation.test.cjs | — | Menu sesuai izin modul. |
| IMP-07.02 | Establish repeatable synthetic accessibility review | WAITING_DEPENDENCY | PARTIAL | feature_lifecycle_layout browser2.cjs | — | Fixture dan ukuran dapat diulang. TalkBack dan pembaca layar desktop belum diuji. |
| IMP-07.03 | Admin sidebar | PARTIAL | COMPLETE | resources/views/admin/layout.blade.php admin-navigation.test.cjs | UI lokal | Urutan Tab, buka, Escape dan pemulihan fokus pada dashboard dan laporan. |
| IMP-07.04 | Android icon actions | NO_EVIDENCE | PARTIAL | main.dart feature_lifecycle_layout | — | Label pencarian dan dua aksi muat ulang ada. Pengukuran semua target sentuh belum lengkap. |
| IMP-07.05 | Web report form | NO_EVIDENCE | COMPLETE | report-submission.js report.blade.php | UI lokal | Fokus dan aria-errormessage untuk judul, lokasi dan 422. Konfirmasi membersihkan asosiasi. |
| IMP-07.06 | Web report/risk | NO_EVIDENCE | COMPLETE | other-menu.blade.php browser2.cjs | UI lokal | Empat blok duplikat dihapus. Menu tiap halaman diuji kembali. |
| IMP-07.07 | Bottom bar | NO_EVIDENCE | COMPLETE | main.dart feature_lifecycle_layout | — | Tab 320, 360 dan 412 dp pada 1,5×, aksi semantik diperiksa. |
| IMP-07.90 | Compare approved Figma frames on isolated build | BLOCKED_ENVIRONMENT | BLOCKED | DESIGN_QA_REPORT.md | — | Revisi Figma acuan dan persetujuan pembandingan khusus belum tersedia. |
| IMP-08.01 | Tidak ada provider routing internal aktif | BLOCKED_PROVIDER | BLOCKED | routing_service.dart shelter_navigation | — | Intent Google Maps tersedia. Provider rute internal dan data penutupan belum tersedia. |
| IMP-08.02 | FastAPI bawaan tidak menyediakan endpoint analisis foto | BLOCKED_PROVIDER | BLOCKED | YoloReportAnalysisService ai-flood-service/app/main.py | — | Tidak ada endpoint foto lokal dengan model dan kebijakan yang disetujui. |
| IMP-08.03 | Satu kunci melayani dua trust boundary AI | PARTIAL | PARTIAL | AiCredentialScopes AiCredentialScopesTest | — | Tujuan kunci terpisah pada kode. Rotasi dan provisioning aktual belum diuji. |
| IMP-08.04 | Pengiriman gambar laporan ke analisis butuh kebijakan retensi | BLOCKED_PRODUCT_DECISION | BLOCKED | YoloReportAnalysisService | — | Konsen, minimisasi dan retensi gambar sebelum pengiriman luar harus disepakati. |
| IMP-08.05 | Input toleransi gauge belum dinormalisasi defensif | PARTIAL | PARTIAL | water_level.py test_water_level.py | — | Toleransi harus finite dan nonnegatif. Maksimum terkalibrasi belum disepakati. |
| IMP-08.06 | Batas proses tidak menjadi batas global | COMPLETE | COMPLETE | ai-flood-service/app/main.py test_async_pipeline.py | — | Cakupan satu worker dan antrean terbatas. Kapasitas multiworker belum dibuktikan. |
| IMP-08.07 | Stop tidak membuktikan cancellation inferensi yang sedang berjalan | COMPLETE | COMPLETE | flood-webcam.js flood-webcam.test.cjs | — | Guard generasi mencegah pengiriman sesudah stop. Proses inferensi fisik belum dijamin dapat dibatalkan. |
| IMP-08.08 | Alamat mentah dikirim ke geocoder publik | BLOCKED_PRODUCT_DECISION | BLOCKED | risk-check.blade.php geocoder.test.cjs | — | Query alamat memakai geocoder eksternal. Butuh kebijakan privasi dan penyedia yang disetujui. |
| IMP-08.90 | Verify BMKG contract in authorized staging | BLOCKED_PROVIDER | BLOCKED | BmkgNowcast WeatherWarningTest | — | Kontrak penyedia di staging tidak boleh dipanggil pada fase ini. |
| IMP-08.91 | Verify FCM acceptance and Android delivery separately | BLOCKED_PROVIDER | BLOCKED | flood_messaging.dart flood_messaging | — | Pengiriman ke perangkat dan penerimaan provider belum diuji. |
| IMP-09.01 | Risk assessment retains pending and no calculated result | BLOCKED_SCIENCE | BLOCKED | RiskCheckController RiskCheckTest | — | Status pending dipertahankan. Metodologi hasil risiko belum tervalidasi. |
| IMP-09.02 | Interpolasi belum tervalidasi secara fisik | BLOCKED_SCIENCE | BLOCKED | water_level.py test_water_level.py | — | Kalibrasi, acuan fisik dan evaluasi per sesi diperlukan. |
| IMP-09.03 | Bobot webcam tidak tersedia pada path yang ditinjau | BLOCKED_DATA | BLOCKED | detector.py ai-flood-service/models | — | Tidak ada bobot yang dapat diverifikasi di folder model proyek. |
| IMP-09.04 | Dataset dan provenance eksperimen belum tersedia | BLOCKED_DATA | BLOCKED | ai-flood-service/training | — | Asal dataset, izin dan pemisahan sesi belum terbukti. |
| IMP-09.05 | Statistik aktual belum tersedia | BLOCKED_DATA | BLOCKED | PublicInfoController statistik-kejadian.blade.php | — | Angka skenario tersedia. Dataset resmi belum terhubung. |
| IMP-09.06 | Nomor kontak perlu verifikasi terjadwal | BLOCKED_DATA | PARTIAL | emergency_contacts_store.dart emergency_contacts | — | Kontak bawaan dan kustom dibedakan. Verifikasi berkala belum terbukti. |
| IMP-09.90 | Onboard official hazard/shelter sources | BLOCKED_DATA | BLOCKED | PublicHazardOverlay VerificationRevisionTest | — | Perlu otoritas, lisensi, versi data serta mekanisme penarikan. |
| IMP-10.01 | Build release menunjuk signing debug | BLOCKED_ENVIRONMENT | BLOCKED | android/app/build.gradle.kts | — | Release masih menunjuk signing debug. Kunci rilis di luar lingkup. |
| IMP-10.02 | Transport perlu verifikasi konfigurasi release | WAITING_DEPENDENCY | WAITING_DEPENDENCY | AndroidManifest.xml main.dart | — | Perlu target HTTPS, manifest rilis gabungan dan bukti cookie aman. |
| IMP-10.03 | Web CSS build inputs | COMPLETE | PARTIAL | resources/css/app.css vite.config.js | — | Build lulus. Working tree berisi perubahan sebelumnya, reproducibility dari baseline bersih belum diulang. |
| IMP-10.04 | Setup command has side effects | COMPLETE | COMPLETE | composer.json WORKFLOW_CHECKLIST.md | — | Perintah setup berefek samping diidentifikasi dan dihindari. |
| IMP-10.90 | Run target-engine migration and concurrency rehearsal | PARTIAL | PARTIAL | database/migrations | — | BATCH08 dan BATCH09 historis. Belum ada latihan baru pada mesin target yang diotorisasi. |
| IMP-10.91 | Run integrated regression and staging release review | WAITING_DEPENDENCY | WAITING_DEPENDENCY | FINAL_INTEGRATION_REPORT.md | — | Bukti lokal tersedia. Restore staging, health, kredensial rilis dan persetujuan belum tersedia. |
