# CONTENT-01 · Audit konten warga, 15 Desember 2026

Kedua repositori berada di main, dengan perubahan terlacak dan berkas baru sebelum pekerjaan ini. Catatan konteks lama mendahului Design B. Pemeriksaan memakai sumber kerja terbaru, termasuk beranda Bento, lima tab, formulir laporan mandiri, tema ganda dan penghapusan donasi.

| Alur normal | Sumber dan konsumen | Batas latihan |
|---|---|---|
| /, /api/home, /api/weather-forecast | routes/web.php, PublicInfoController dan BmkgForecastService → dashboard-home dan HomePage melalui ApiService | Mode demo lama tetap membaca model dan dapat memanggil BMKG. Gunakan kontrak pembacaan lokal dengan data_type simulation dan waktu WIB tetap. |
| /maps, /api/shelters, /api/hazard-zones, /api/weather-warning, /api/managed-alerts, /api/affected-roads | MapsController, WeatherWarningController, ManagedSafetyInfoController → ShelterPage, LocationWarning, RoutingService | Sumber tidak memiliki GPS, poligon, jalan atau titik resmi. Gunakan ID dan denah lokal. Tanpa pemanggilan geolokasi, ubin peta atau navigasi luar. |
| /risk-check, /report, /report/status, /profil | RiskCheckController, DisasterReportController, /api/risk-assessments, /api/reports, /api/user → RiskAssessmentPage, ReportPage, ReportHistoryPage, ProfilePage | Jalur asli memerlukan akun, koordinat dan validasi. Gunakan profil skenario dan riwayat lokal, tanpa lampiran, penyimpanan akun, pengiriman atau AI. |
| /notifications, /api/flood-notifications, /api/family-groups, /api/family-memberships, /api/family-members/{member}/check-in | NotificationCenterController, FloodNotificationController, FamilyGroupController → NotificationCenterPage, FamilyPage, FloodMessaging | Notifikasi skenario memiliki beragam tujuan dan ID teks. Tidak dipaksakan menjadi peringatan banjir resmi. Status baca serta kabar keluarga hanya lokal. |
| /berita-kebencanaan, /berita/{slug}, /api/news | NewsPublicController, OfficialNewsCatalog → NewsPage dan NewsDetailPage | Kabar Warga menggunakan ringkasan dan paragraf dari enam artikel. Katalog resmi dan RSS tetap terpisah. |
| /informasi-banjir, /informasi-longsor, /statistik-kejadian, /panduan-kesiapsiagaan, /api/preparedness | Blade, ResidentGuides, resident_menu.dart dan EmergencyContactsPage | Materi latihan, daftar periksa, tas, bantuan dan kontak pratinjau. Sumber resmi dan daftar kontak perangkat tidak diubah. |

Autentikasi web, Sanctum, perizinan, admin dan kontrak di docs/API_CONTRACT.md tetap berlaku pada aplikasi biasa. Peluncur latihan memisahkan tampilan lokal dari seluruh rute aplikasi aktif. Tidak ada akses basis data aktif, perubahan .env, migrasi aplikasi, pemasangan dependensi atau perubahan berkas kunci.
