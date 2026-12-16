# CONTENT-01 · 15 Desember 2026

- PARTIAL · Pemeriksaan awal. Kedua cabang main memiliki perubahan sebelumnya. Python 3.13.0 menjalankan cek.py dari folder masukan, 58 ID unik. Mode demo biasa memakai basis data dan layanan eksternal sehingga tidak dipakai.
- Rencana berkas. scripts/exhibition untuk adaptor dan peluncur, resources/views untuk pengikatan konten. Di Android gunakan lib/main.dart dan lib/screens/exhibition.dart dengan target debug sementara. Tidak mengubah CSS, kontrak produksi, desain, atau admin.

## Hasil akhir · COMPLETE untuk latihan lokal

Sumber dan daftar berkas dicatat dalam CONTENT_IMPLEMENTATION.md. Jalur asli dan batas data dicatat dalam CONTENT_AUDIT.md. Pembatasan serta langkah pemulihan dicatat dalam CONTENT_REMAINING.md.

| Pemeriksaan | Hasil |
|---|---|
| python cek.py dan python scripts/exhibition/run.py --exhibition check | Lulus, 58 ID, 20 kejadian, 587 terdampak kumulatif, empat kecamatan, 32 slot. |
| python scripts/exhibition/verify.py | 4/4. Pembacaan API dan halaman, batas waktu, kapasitas dan nilai kosong, sumber tidak konsisten, kepemilikan, pengulangan laporan, isolasi sesi dan reset. |
| python scripts/exhibition/regression.py | 48/48, 679 asersi PHPUnit, sembilan kelas. SQLite :memory: terisolasi, URL kosong, penyimpanan sementara, cache dan sesi array. Termasuk pemilik, anggota dan pihak luar dalam MobileFamilyRiskApiTest. |
| node --test tests/browser/*.test.cjs | 52/52. |
| node scripts/exhibition/browser.mjs | 80/80 tampilan Chrome. 20 keadaan × 1440×900 dan 390×844 × terang dan gelap. Penanda di atas, tengah dan bawah, tanpa luapan horizontal, pengecualian JS atau permintaan keluar yang teramati. Beranda → peringatan → wilayah → S1, laporan → riwayat dan Kabar Warga → detail. Tinjauan gambar beranda dan S1 termasuk perbaikan kontras penanda dengan kelas tema yang sudah ada. |
| flutter analyze --no-pub dan flutter test --no-pub --reporter expanded | Tanpa isu, 284/284 pengujian standar lulus. |
| python scripts/exhibition/run.py --exhibition test | 3/3. Penolakan tindakan eksternal serta dua alur tema widget 390×844. Termasuk S1, formulir → riwayat → detail, dua paragraf berita, kabar keluarga dan kontak. |
| python scripts/exhibition/run.py --exhibition apk dan python scripts/exhibition/check_apk.py | Gradle offline debug berhasil. SHA-256 APK 63f6b2c98e8becfb42a6a89b5fc19b5b1765b90f09656ecf15d9f7ad983e7126. Isi kernel sesuai hash hasil web. Pemeriksaan berkas sumber dan aset normal tidak menemukan muatan latihan. aapt memastikan ID terpisah dan tanpa izin Internet, lokasi atau notifikasi. |
| Emulator Medium_Phone_API_37.0, emulator-5554, API 37, 1080×2400 | APK terpasang. Beranda terang, ganti tema, peringatan → peta → S1 dengan 82 tempat, dan detail N1 pada tema gelap. Setelah penambahan pengaman main.dart biasa, APK latihan dibangun ulang, dipasang ulang dan Beranda diperiksa lagi. |
| php -l scripts/exhibition/{router.php,resident.php,resident.blade.php} masing-masing dan git diff --check pada berkas terlacak terkait | Lulus. |

### Percobaan yang diperbaiki

- `git -C ../SiagaNowMobile diff --check -- STATUS_IMPLEMENTASI.md IMPLEMENTATION_PROGRESS.md lib/main.dart android/build.gradle.kts android/app/build.gradle.kts` keluar 2 karena baris kosong di akhir catatan lama. Entri baru ditempatkan di akhir dengan mempertahankan seluruh catatan lama. Pemeriksaan ulang keluar 0.

- `python scripts/exhibition/run.py --exhibition web` keluar 1 karena tanda panah pada konsol cp1252. Diganti ASCII. Permintaan halaman pertama HTTP 500 akibat benturan localTime bawaan PHP, diperbaiki menjadi scenarioTime.
- `python scripts/exhibition/regression.py` keluar 1 pada jalur cache Windows absolut ganda, kemudian keluar 1 dengan tiga kegagalan HTTP 500 saat semua penangan HTTP Guzzle dinonaktifkan. Jalur cache relatif menuju direktori sementara dan pemblokiran pengiriman pada curl_exec serta curl_multi_add_handle memungkinkan respons tiruan berjalan.
- `flutter analyze --no-pub` keluar 1 karena kurung kurawal. `python scripts/exhibition/run.py --exhibition test` keluar 1 saat pencari widget Berita dan kolom keluarga berada di luar daftar yang dirender. Pemeriksaan diperbaiki dengan menggulir daftar dan dijalankan kembali.
- `python scripts/exhibition/run.py --exhibition apk` keluar 1 pada JDK 25, pengulangan preferIPv4Stack dan JDK 21 karena koneksi loopback AF_UNIX Gradle. Peluncur lokal memakai jalur sementara untuk mengaktifkan fallback TCP JVM. `adb -s emulator-5554 shell am start -W -n com.example.siaga_now_mobile.exhibition/com.example.siaga_now_mobile.MainActivity` pertama melaporkan timeout setelah 13874 ms. Aktivitas kemudian tampil dan diverifikasi. Pemasangan ulang berhasil.
- `node scripts/exhibition/browser.mjs` keluar 1 karena pengukuran mencakup scrollbar, lalu 1 akibat pemilihan tautan SVG. Pengukuran memakai clientWidth dan tautan daftar HTML. `python scripts/exhibition/verify.py` keluar 1 pada data uji yang belum dikodekan ke byte sebelum hash. Seluruhnya lulus setelah koreksi.
- Pemeriksaan sumber awal PowerShell dengan `rg 'status|pending|verified|resolved' app/Http/Controllers/{DisasterReportController.php,Admin/ReportController.php} -g '*.php'` keluar 1 karena sintaks kurung kurawal. Pemeriksaan dilanjutkan dengan dua nama berkas eksplisit. Pencarian pola kosong dengan rg dan pencarian direktori build/exhibition sebelum Gradle membuatnya juga sempat keluar 1.

Tidak ada kegagalan verifikasi akhir yang masih terbuka. Pemeriksaan yang tidak dilakukan tercantum di CONTENT_REMAINING.md.
