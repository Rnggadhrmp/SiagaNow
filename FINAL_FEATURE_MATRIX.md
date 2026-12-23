# FINAL-01 · Matriks fitur

17 Desember 2026. Status menggambarkan cakupan yang benar-benar diuji. **Lulus lokal** berarti jalur yang disebutkan berhasil pada fixture. **Parsial** mencakup ketergantungan luar atau bagian yang belum dijalankan. **Tidak tersedia** berarti tidak ada fitur aktif pada permukaan tersebut. Rujukan singkat mengacu pada nama tes, pengendali atau komponen yang tercantum pada rekonsiliasi.

## Website warga

| Fitur | Hasil dan bukti | Batas |
|---|---|---|
| Daftar, masuk, keluar, sesi, akun dinonaktifkan | Lulus lokal. AuthPagesTest, AuthThrottleTest, AccountSuspensionRevocationTest, pemeriksaan isian browser | Parsial untuk sesi persisten setelah browser ditutup. Tombol Google pada daftar memang disabled. Pemulihan kata sandi belum tersedia. |
| Profil, avatar, preferensi | Halaman profil di balik auth dan active.account. Chrome memeriksa dua tema dan pengalihan tamu. | Tidak ada editor avatar web. Inisial dari akun. Tema lokal, tidak ada sinkronisasi preferensi antarakun yang diklaim. |
| Beranda, cuaca dan peringatan wilayah | Lulus lokal. Blade, BmkgForecastTest, WeatherWarningTest, SharedNowcastTest, bridge 503 dan simulasi | Tidak ada pengukuran atau panggilan BMKG asli. |
| Daftar, detail dan baca notifikasi | Lulus lokal. GET pasif, POST, cursor, status baca lintas kanal. | Enam baris skenario pelatihan adalah contoh statis tanpa href. Event sintetis di database memori dipakai untuk alur baca. |
| Peta, marker, pencarian shelter dan detail | Lulus lokal. Chrome, MapsShelterTest, ShelterDistanceRankingTest. Leaflet dari bundle lokal. | Ubin simulasi dan koordinat sintetis. GPS dan rute nyata tidak dijalankan. |
| Cek Risiko | Parsial. Pencarian, koordinat, validasi, zona, tampilan pending dan kondisi tidak tersedia. | Geocoder eksternal diganti fixture. Tidak ada hasil risiko ilmiah yang disetujui. |
| Kirim, lampiran, riwayat dan detail laporan | Lulus lokal untuk formulir, pemulihan 422, riwayat milik sendiri dan tinjauan admin. Chromium memeriksa fokus dan penerimaan. | Detail warga berada pada kartu riwayat. Detail bukti terbatas untuk admin. Belum ada upload end-to-end melalui jaringan perangkat. |
| Statistik | Angka simulasi dan keadaan kosong dibedakan. | Tidak tersedia statistik resmi yang dapat diklaim aktif. |
| Berita | Daftar, artikel, tautan internal, draf, publikasi dan gambar diuji. | Tidak menarik RSS. |
| Pendidikan, kesiapsiagaan, informasi darurat | Galeri banjir lokal, artikel longsor, checklist keluarga dan tujuan Statistik diperiksa. | Tautan luar, nomor dan layanan resmi tidak diaktifkan. |
| Menu, fokus, navigasi, tema | Chrome 1440×900 dan 390×844, 16 halaman × dua tema. Cek tambahan 38 keadaan seluler. Toggle menyimpan pilihan. | Tidak menguji semua opsi akun, kombinasi izin atau semua peramban. |

Pemeriksaan DOM Chrome seluler mencakup 682 instance tautan, tombol, bidang, form dan kontrol lain di 21 dokumen termasuk dua halaman admin serta keadaan kosong, paginasi dan gangguan layanan. Pengulangan navbar dan footer dihitung. Tujuh anchor Leaflet tanpa tujuan dokumen adalah tombol zoom dan tutup popup. Enam contoh notifikasi tanpa href dijelaskan di atas. Inventaris eksternal mencakup BMKG, BNPB, BPBD, SIGAP, InaRISK, Wikimedia, Leaflet, OpenStreetMap dan tel. Tidak mengirim permintaan untuk memeriksa situs eksternal. Tidak semua 682 instance diklik. Tidak ditemukan tautan internal biasa yang pasti rusak pada himpunan itu. Tombol yang memerlukan sesi dan tindakan yang memiliki efek diuji pada data terisolasi atau melalui mock.

## Android utama

| Fitur | Bukti | Batas |
|---|---|---|
| Splash, intro, penyelesaian dan tombol kembali | onboarding_layout, widget, feature_lifecycle_layout dan tampilan APK intro | Jeda peluncuran tinggi. Penyelesaian diuji menggunakan penyimpanan tiruan. |
| Bootstrap nonblokir, login, registrasi dan sesi | auth_bootstrap, auth_session_race, register/login/user/logout via ApiService dan kernel | Review mengganti penyimpanan. Tidak membuka akun asli pada emulator. |
| Beranda, cuaca, offline | dynamic_motion, location_warning, tangkapan /review/weather dan /review/offline | Offline review menyimulasikan kegagalan sesi sambil menyajikan konten publik fixture. Tidak membuktikan cache semua layanan saat putus total. |
| Notifikasi | notification_center, pagination, provenance, read_reliability, bridge baca | FCM nyata belum diuji. |
| Peta, shelter dan Google Maps | mapping_tile_configuration, evacuation_screens, shelter_navigation, bridge pencarian | Intent dan fallback hanya melalui mock. Tidak memulai perjalanan. |
| Darurat, telepon dan WhatsApp | emergency_contacts dan family_participant | Hanya konstruksi aksi, tanpa panggilan, pesan atau kontak nyata. |
| Keluarga, gabung, kelola, status, sinkronisasi | Grup, anggota, undangan, penerimaan, perubahan status dan refresh pada dua akun lewat bridge. family_check_in_retry dan family_reminder_reconciliation | Tidak mengirim pengingat ke perangkat dan tidak membuktikan push realtime. |
| Laporan, pemilih lampiran, riwayat | report_receipt_integrity, report_history_pagination, risk_report_batch05 dan bridge | Pemilih diganti mock. Data media pribadi tidak dibuka. |
| Berita, panduan, tas siaga dan checklist | news_provenance, resident_training, education_hero, feature_lifecycle_layout | Persistensi diperiksa melalui penyimpanan uji. |
| Profil, pengaturan dan tema | profile_page_photo, profile_photo_isolation, theme_and_media_url, navigasi semantik pada tiga lebar | Penyimpanan foto lokal hanya untuk sesi normal yang sesuai. Tidak mengubah data pengguna. |
| Kinerja, disposal dan latar belakang | TickerMode pada tab, MotionViewport dan lifecycle weather_art. Uji motion, microinteractions, flood_polling_lifecycle dan sampel PSS | Belum ada profil release, uji kebocoran jangka panjang, TalkBack fisik atau pengukuran frame Flutter pertama yang terpisah. |

## Administrator dan backend

| Kelompok | Verifikasi lokal | Batas operasional |
|---|---|---|
| Login, logout, akses, akun, suspensi | AdminDashboardTest, AdminLogoutTest, AdminDemoVisibilityTest, AccountSuspensionRevocationTest. Middleware auth, active.account dan izin modul. | Tidak mencoba login admin aktif. |
| Statistik, navigasi, riwayat audit | AdminDashboardResilienceTest, admin-navigation.test.cjs dan Tab/Escape pada dashboard serta laporan. | Hanya dua halaman admin diperiksa visual. |
| Laporan, revisi dan alasan internal | AdminReportAuditConsistencyTest, bridge dengan audit, transisi dan pemilik terpisah. | Penolakan dan rollback diuji terpisah, tanpa merilis catatan internal. |
| Berita, gambar draf, media dan storage | AdminNewsFileIntegrityTest, OfficialNewsTest, RuntimeStorageIsolationTest dan publikasi terisolasi. | Penyimpanan historis tidak dimigrasi atau diperiksa. |
| Shelter, zona bahaya, jalan, peringatan | VerificationRevisionTest, HazardZoneGeometryTest, PublicHazardOverlayTest, AdminAlertEffectiveStatusTest | Tidak menerbitkan data resmi. |
| Observasi ditolak, AI laporan dan webcam | FloodObservationRejectionTest, ReportAiExecutionLifecycleTest, ReportAiModelProvenanceTest, WebcamFloodTest, AiCredentialScopesTest, Node dan Python | Hak admin dipertahankan. Tidak ada kamera, model atau inferensi hidup. Bobot lokal tidak tersedia. |
| Notifikasi dan cuaca | ManualFloodSimulationTest, FloodAlertOutboxRecoveryTest, WeatherCoordinationTest, AdminWeatherFreshnessTest | Hanya simulasi. Tidak mengirim FCM dan tidak menghubungi penyedia. |
| Jadwal dan antrean | routes/console.php mendefinisikan rekonsiliasi AI, outbox dan nowcast per menit, berita per jam. Tes pemulihan dan jobs tersedia. | Worker, cron, lock terdistribusi dan retry penyedia berkelanjutan tidak dijalankan. |

## Kesimpulan

Website warga dan panel admin siap untuk demonstrasi terkontrol atas data sintetis. APK debug dapat dipakai sesudah siap tampil. Integrasi transaksi lokal terbukti di tingkat klien dan kernel. Koneksi langsung APK ke staging, operasi layanan luar dan kesiapan produksi tetap belum terverifikasi.
