# CONTENT-01 · Panduan pameran

## Menjalankan latihan

Dari PowerShell di C:\College\SiagaNow, pakai Python 3, PHP 8.3, vendor Composer, manifest Vite yang sudah dibangun, serta SDK dan cache Flutter/Gradle lokal. Biarkan tiga berkas masukan di C:\College\SIAGANOW_CONTENT.

```powershell
python scripts/exhibition/run.py --exhibition check
python scripts/exhibition/run.py --exhibition web
```

Buka http://127.0.0.1:18741/ dan pastikan ada tulisan **Mode latihan • Bukan informasi darurat aktual**. Pengujian berikut memakai jendela kedua di direktori yang sama. Perintah APK memakai Gradle offline dan JDK lokal. Gunakan keluaran khusus latihan di C:\College\SiagaNowMobile\build\exhibition\app\outputs\apk\debug\app-debug.apk.

```powershell
python scripts/exhibition/verify.py
node scripts/exhibition/browser.mjs
python scripts/exhibition/regression.py
node --test tests/browser/*.test.cjs
python scripts/exhibition/run.py --exhibition test
python scripts/exhibition/run.py --exhibition apk
python scripts/exhibition/check_apk.py
```

Pilih **SiagaNow Latihan** di emulator. Aplikasi biasa dan `php artisan serve` tidak mengaktifkan latihan. Menjalankan main.dart biasa dengan flag latihan dihentikan sebelum inisialisasi layanan. Mode baru tidak memakai SIAGANOW_DEMO_MODE. Profil → Atur ulang latihan menghapus perubahan sesi itu. Penutupan proses Android atau penghentian server latihan mengakhiri sesi lokal.

## Sumber dan perilaku

- Peluncur memeriksa cek.py, membaca siaganow.json dan menghasilkan satu representasi sementara. SHA-256 sumber `8d93bd341ba2b699dc37ab5f97d81c058a6f5a8a450563612df8cc69994b2b86`. SHA-256 hasil `4e988e1584188a9d2f73ee2452ee46c0ebb395c992834e3c6bb9cbf474e22c6e`. Web memeriksa hash setiap permintaan. APK debug memuat bentuk terkompresi melalui target sementara. check_apk.py membandingkan kembali isi kernel dengan hasil kompilasi konten.
- Waktu tetap 15 Desember 2026 pukul 09.30 WIB. Batas peringatan mencakup waktu terbit dan mengecualikan waktu kedaluwarsa. A1 dan A2 aktif, A3 dan A4 masuk riwayat. M1 berisi enam bacaan dari 08.10 sampai 09.25, M2 tidak memiliki bacaan air. Empat wilayah memiliki 32 slot. Rekap 30 hari dihitung dari 20 kejadian, 13 banjir dan 7 longsor, dengan 587 terdampak per kejadian secara kumulatif.
- S1 memiliki 120 tempat, 38 terisi dan 82 tersedia. S5 penuh. Hanya S1 memiliki contoh perjalanan. Denah memakai persentase lokal. Nomor, GPS, tautan luar, berbagi, panggilan, pesan, lampiran, peringatan publik dan FCM tidak diaktifkan. Layar penuh tetap memuat penanda latihan.
- Web menggunakan layanan tampilan, URL dan identitas sementara Laravel tanpa kernel aplikasi aktif. Rute lokal GET /api/home, /api/weather-forecast dan /api/news memakai bentuk pembacaan yang ada. Aplikasi menggunakan ApiService dan validateApiRead secara luring. Data tanpa padanan kontrak seperti denah dan kabar keluarga memakai catatan latihan. ID U01 memfilter laporan. Label Diterima, Dalam peninjauan, Selesai dipetakan ke submitted, under_review, closed untuk tampilan. Pengiriman ulang mempertahankan ID percobaan. Kabar terakhir tidak menyatakan keselamatan terkini.
- Tampilan menggunakan beranda dan navigasi yang ada. Halaman yang biasanya membutuhkan GPS, akun, unggahan, tautan luar atau sumber resmi menggunakan komponen warga yang sudah tersedia untuk isi latihan. Tidak ada perubahan CSS, tema, aset, admin atau kontrak API produksi.

## Berkas pekerjaan

| Repositori | Berkas |
|---|---|
| Laravel · sumber | scripts/exhibition/run.py, scripts/exhibition/scenario.py, scripts/exhibition/router.php, scripts/exhibition/resident.php, scripts/exhibition/resident.blade.php |
| Laravel · tampilan | resources/views/welcome.blade.php, resources/views/partials/dashboard-home.blade.php, resources/views/partials/site-navbar.blade.php, resources/views/partials/site-footer.blade.php, resources/views/partials/other-menu.blade.php |
| Laravel · verifikasi | scripts/exhibition/verify.py, scripts/exhibition/browser.mjs, scripts/exhibition/regression.py, scripts/exhibition/check_apk.py |
| Laravel · catatan | CONTENT_AUDIT.md, CONTENT_IMPLEMENTATION.md, CONTENT_PROGRESS.md, CONTENT_REMAINING.md, IMPLEMENTATION_STATUS.md, IMPLEMENTATION_PROGRESS.md |
| Android | lib/main.dart, lib/screens/exhibition.dart, android/build.gradle.kts, android/app/build.gradle.kts, android/app/src/exhibition/AndroidManifest.xml, test/exhibition_test.dart, STATUS_IMPLEMENTASI.md, IMPLEMENTATION_PROGRESS.md |

Lihat CONTENT_PROGRESS.md untuk hasil dan CONTENT_REMAINING.md untuk batas serta pemulihan.
