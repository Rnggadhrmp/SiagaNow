# Audit penyimpanan SiagaNow · 14 Desember 2026

**3.513.779.182 byte bersih** di lima direktori Windows. Cleanup terverifikasi untuk artefak yang dihapus. Validasi keseluruhan PARTIAL karena dua tes BMKG gagal sejak awal dan cakupan perangkat terbatas.

## Neraca

Ukuran logis dalam byte. Semua jalur relatif terhadap `C:\College`. Akhir mencakup laporan, lampiran dan catatan implementasi. Jumlah subfolder saling tumpang tindih. Perubahan proses lain dapat memengaruhi selisih.

| Direktori | Awal | Akhir | Pengurangan |
|---|---:|---:|---:|
| `SiagaNow` | 13.512.458.233 | 13.511.920.059 | 538.174 |
| `SIAGANOW_AUDITS` | 3.945.021 | 3.945.021 | 0 |
| `SiagaNow_Demo` | 35.015.404 | 35.015.404 | 0 |
| `SIAGANOW_IMPLEMENTATION` | 125.499.609 | 125.499.609 | 0 |
| `SiagaNowMobile` | 22.213.713.517 | 18.700.472.509 | 3.513.241.008 |
| Total | 35.890.631.784 | 32.376.852.602 | 3.513.779.182 |

Inventaris awal mencakup 73.592 file dan 18.063 direktori. Delapan reparse point Dart perf dilewati. File privat hanya ditampilkan secara tersamar. Metadata ukuran mencakup berkas terlindungi tanpa membuka database. Tidak ada perubahan konfigurasi, migrasi database aktif, commit, instalasi paket atau backup proyek.

[Inventaris ZIP berisi CSV](STORAGE_CLEANUP_INVENTORY.zip) memuat seluruh folder, 50 file dan 50 folder terbesar sebelum dan sesudah, SHA-256 kelompok duplikat, aset, kandidat, ZIP, serta jalur tepat penghapusan. CSV akhir diambil sebelum penambahan laporan dan lampiran. Folder privat disamarkan sehingga beberapa baris bisa berlabel sama.

## Penghapusan

5.032 file dan 4.124 direktori yang menjadi kosong. Total logis 3.513.110.782 byte, alokasi Windows FileStandardInfo 3.522.968.560 byte sebelum penghapusan. Angka alokasi tidak menjamin kenaikan identik ruang bebas volume. File sementara dari tes ulang (31 file, 65.817.363 byte) tidak dihitung dua kali.

Jalur di bawah SiagaNowMobile. Pemeriksaan mencakup indeks Git, aturan ignore, plugin Android yang terdaftar, jenis hasil kompilasi, jalur absolut, hardlink, ukuran dan waktu modifikasi. Berkas Dart di cache adalah registrant dan bootstrap buatan Flutter. APK dan output distribusi dipertahankan. Build pertama berikutnya perlu membuat ulang cache.

| Kelompok | File | Byte | Alasan |
|---|---:|---:|---|
| `build/test_cache` | 1 | 61.604.480 | Kernel atau salinan aset pengujian |
| `build/unit_test_assets` | 29 | 4.197.309 | Kernel atau salinan aset pengujian |
| `.dart_tool/flutter_build` | 254 | 951.127.466 | Kompilasi Flutter yang dapat diulang |
| `build/flutter_secure_storage/intermediates` | 732 | 3.324.732 | Produk antara Gradle |
| `build/<plugin>/intermediates` | 4.016 | 2.492.856.795 | Produk antara Gradle |

## Aset dan dependensi

15 PNG publik dikompresi ulang secara lossless dengan mengganti data IDAT. Ukuran turun 1.225.116 byte. Mode, dimensi, seluruh piksel dan metadata hasil decode sama. Chunk non-IDAT dipertahankan. Tidak mengubah nama, layout Gemini/Antigravity, CSS, JS, font atau kontrak aplikasi.

| PNG | Byte dihemat |
|---|---:|
| `SiagaNow\public\images\figma-dashboard-bg.png` | 200.335 |
| `SiagaNow\public\images\figma-education-photo-1.png` | 95.742 |
| `SiagaNow\public\images\figma-education-photo-2.png` | 47.202 |
| `SiagaNow\public\images\figma-indonesia-map.png` | 1.383 |
| `SiagaNow\public\images\figma-landslide-action-heading.png` | 95.742 |
| `SiagaNow\public\images\figma-landslide-banner.png` | 76.680 |
| `SiagaNow\public\images\figma-landslide-bg.png` | 79.085 |
| `SiagaNow\public\images\figma-landslide-hero.png` | 89.422 |
| `SiagaNow\public\images\figma-landslide-info-art.png` | 89.422 |
| `SiagaNow\public\images\figma-landslide-pre-disaster-art.png` | 47.202 |
| `SiagaNow\public\images\figma-landslide-pre-disaster-heading.png` | 83.945 |
| `SiagaNow\public\images\figma-landslide-tips-heading.png` | 96.467 |
| `SiagaNow\public\images\siaganow-auth-background.png` | 79.085 |
| `SiagaNow\public\images\siaganow-bg.png` | 130.169 |
| `SiagaNow\public\images\siaganow-nature-emblem.png` | 13.235 |

Pencocokan stem pada source merupakan penyaringan awal. URL dinamis, konfigurasi Vite, referensi dari data runtime dan bundel direktori Flutter dapat lolos. Tidak ada video lokal yang perlu dioptimalkan di 112 aset yang dipindai. Tinjau baris False di aset.csv sebelum memutuskan.

- Pertahankan tiga entry Vite, Leaflet dan ikon, Tailwind, fallback berita, gambar shelter dinamis dari MapsController, Poppins, ilustrasi dan aset raw Figma. Pertahankan vendor, node_modules, virtualenv AI dan plugin Flutter. Composer dan npm sesuai pemeriksaan dependensi langsung. Multiplex opsional hanya untuk Darwin/Linux, concurrently tersedia untuk Windows. Import paket Dart terpetakan.
- Kandidat tanpa referensi langsung termasuk figma-dashboard-bg.png, siaganow-auth-background.png dan global_color_overlay.png (353.396 byte). Cupertino_icons 1.0.9 tidak memiliki pemakaian CupertinoIcons yang ditemukan di lib/test. Font hasil bundel sekitar 257.628 byte sebelum kompresi per varian. Perubahan manifest dan lockfile perlu persetujuan.
- Tetap diperlukan atau dilindungi — Git, perubahan lokal, .env dan kredensial, sumber, migration, seeder, storage runtime, unggahan, data demo privat, model dan dataset AI, signing, tracker AUD-15 dan bukti audit. Tidak ada salinan proyek lama terpisah yang terbukti aman dibuang dalam lima root.

## Perlu persetujuan

Ukuran awal bersifat logis. Jangan menjumlahkan arsip yang sudah tercakup di induknya. AVD mencakup snapshot dan data perangkat. Konfirmasi pemilik, kebutuhan bukti, perangkat aktif dan penyimpanan data sebelum tindakan. Cache Pub lokal tidak dirujuk 157 entri package_config sekarang, tetapi dapat dipakai skrip fase terdahulu. Tidak ada log yang dipastikan bebas dari kebutuhan bukti.

| # | Jalur | Byte |
|---:|---|---:|
| 1 | `SiagaNow\artifacts\FE01\android-runtime\FE01_API37.avd` | 7.486.497.723 |
| 2 | `SiagaNowMobile\.dart_tool\IMP-01.04_20261210_224641\avd\SiagaNow_IMP0104_QA.avd` | 7.283.140.089 |
| 3 | `SiagaNowMobile\.dart_tool\IMP-01.15_20261210_233538\avd\SiagaNow_IMP0115_QA.avd` | 5.546.830.005 |
| 4 | `SiagaNowMobile\.dart_tool\IMP-01.15_20261210_233538\avd\SiagaNow_IMP0115_Probe.avd` | 4.737.197.559 |
| 5 | `SiagaNow\artifacts\FE01\android-runtime\after-build` | 1.049.102.399 |
| 6 | `SiagaNowMobile\.tmp\flutter-localappdata` | 160.162.501 |
| 7 | `SIAGANOW_IMPLEMENTATION` | 125.499.609 |
| 8 | `SiagaNowMobile\build\app\outputs\apk\release\app-release.apk` | 51.469.108 |
| 9 | `SiagaNowMobile\build\app\outputs\flutter-apk\app-release.apk` | 51.469.108 |
| 10 | `SIAGANOW_AUDITS` | 3.945.021 |

64 ZIP implementasi (15.979.036 byte) dan 12 ZIP audit (1.238.857 byte). 63 ZIP memiliki nama dasar dan ukuran yang cocok untuk setiap entri file di pohon pendamping. Ini belum memastikan identitas isi. APK release Oktober berbeda dari debug Desember. Dua lokasi release adalah lokasi output standar. Pertahankan sampai dipastikan tidak diperlukan.

## Duplikasi awal

SHA-256 untuk file dengan ukuran berulang dan tambahan source utama, 58.163 hash berhasil, 5 kegagalan baca pada file proses JVM dan lock Kotlin. Dikecualikan antara lain .git, storage, uploads, .env, database, log dan pola kredensial. 3.611 kelompok identik, 14.805.992.304 byte salinan tambahan secara logis, termasuk file kosong, cache dan snapshot. Jumlah ini bukan potensi penghematan yang aman. Duplikasi lintas target build dan jalur aset dapat diperlukan.

- `bba36e59cfe7128ca94bcdd249819426b61b38eb289784e98d245a8356263607` · 4 salinan × 4.295.032.832 byte, misalnya `SiagaNow\artifacts\FE01\android-runtime\FE01_API37.avd\snapshots\default_boot\ram.img`.
- `4fd1cfecaaf4a2c1a4a132b60051a30438b5098aa75bfbf562005990eb54a1b0` · 2 salinan × 390.001.840 byte, misalnya `SiagaNow\artifacts\FE01\android-runtime\after-build\android-project\build\app\intermediates\merged_native_libs\debug\mergeDebugNativeLibs\out\lib\x86_64\libflutter.so`.
- `93219c83ba9245e347f23bd2e975a2458e29140041ea2ef6630d9168d2382cc6` · 4 salinan × 69.206.016 byte, misalnya `SiagaNow\artifacts\FE01\android-runtime\FE01_API37.avd\cache.img`.
- `051a8cbf20e40f084710fe71c06c28a50c52d8e3660caf11de4911d61a954ace` · 2 salinan × 202.154.975 byte, misalnya `SiagaNowMobile\build\app\outputs\apk\debug\app-debug.apk`.
- `7bf9174b9d15ec056ea5ab6c29b31d05858508178d4199758b63741ad593cf5b` · 3 salinan × 84.814.760 byte, misalnya `SiagaNowMobile\.dart_tool\flutter_build\c1e6e205ff3f187d824f11fc2371f3ab\app.dill`.

## Validasi dan batasan

- Kedua repo main memiliki perubahan sebelumnya. Pengujian Laravel memakai APP_ENV testing, DB_CONNECTION sqlite, DB_DATABASE :memory:, DB_URL kosong, cache dan sesi array, queue sync, bootstrap konfigurasi tanpa cache, storage temporer IsolatedTestStorage. Database aktif tidak dibuka. Pengujian mencakup halaman utama, login, registrasi, admin, shelter, peta, berita RSS, navigasi, API keluarga dan BMKG.
- Sebelum dan sesudah, `php vendor/bin/phpunit --do-not-cache-result --filter 'HomepageDataIsolationTest|AdminDashboardResilienceTest|AuthPagesTest|BmkgForecastTest|MapsShelterTest|MobileFamilyRiskApiTest|NewsRssSyncTest|NewsNavigationTest|FloodAlertTest'` memberi exit 1, 59/61 lulus. BmkgForecastTest baris 100 memperoleh actual saat mengharapkan simulation dan baris 114 menerima 200 saat mengharapkan 503. Dua mock kegagalan mengarah ke api.bmkg.go.id sementara BmkgForecastService memanggil www.bmkg.go.id/publik/cuaca. Salinan temporer dengan pola URL mock yang sesuai lulus 2/2, 10 asersi. Tes asli dan integrasi tidak diubah. Tidak ada kelas FloodAlertTest yang cocok. `php vendor/bin/phpunit --do-not-cache-result tests/Feature/FloodDetectionApiTest.php` terpisah lulus 9/9, 36 asersi.
- `node node_modules/vite/bin/vite.js build --outDir "$t/vite2"` lulus, output terisolasi. File manifest tersedia, 17 jalur literal web dan 15 jalur Flutter terdeteksi dan tersedia. Pemeriksaan statis tidak mencakup seluruh URL runtime.
- `flutter test --no-pub --reporter expanded test/api_models_test.dart test/ai_confidence_contract_test.dart test/news_provenance_test.dart test/feature_lifecycle_layout_test.dart test/family_check_in_retry_test.dart test/evacuation_screens_test.dart` — 68/68 lulus, ada peringatan penggunaan tile OSM dari flutter_map.
- Android SDK 36.0.0 aapt dan apksigner mengonfirmasi MainActivity dan tanda tangan kedua APK. Emulator sdk_gphone64_x86_64 API 37 sudah menjalankan debug, status resumed teramati dan SHA-256 APK terpasang cocok. Debug memuat 15/15 jalur literal Flutter, release lama 0/15. Tidak melakukan instalasi ulang, cold start, uji browser visual, perangkat fisik, inferensi kamera atau pengujian end-to-end layanan aktif. Kesetaraan visual PNG diuji per piksel.
- Kendala alat audit yang dipulihkan — `python "$t\scan.py" before` awal exit 1 karena path temporer kehilangan pemisah pada Set-Content, diulang dengan jalur absolut valid. `python "$t/refs.py"` awal exit 1 saat membaca composer.lock sebagai CP1252, `python -X utf8 "$t/refs.py"` berhasil. Pemetaan awal dengan wildcard literal README*.* dan pubspec.* memicu OS error 123, diulang dengan nama eksplisit (kode keluar awal tidak terekam).
- Pemeriksaan ulang 218 hash file lain di app, resources, public dan lib sesuai baseline. APK berukuran berulang juga lolos verifikasi hash. Teramati perubahan metadata Git, file JVM dan log Kotlin di luar penghapusan yang dicatat. Git dibiarkan utuh. Berkas baru berupa laporan dan inventaris. Pembaruan catatan Laravel di IMPLEMENTATION_STATUS.md serta IMPLEMENTATION_PROGRESS.md. Tidak ada perubahan implementasi Flutter. File perantara tes dan alat sementara dibersihkan terpisah.

## 50 file terbesar awal

| # | Jalur | Byte |
|---:|---|---:|
| 1 | `SiagaNow\artifacts\FE01\android-runtime\FE01_API37.avd\snapshots\default_boot\ram.img` | 4.295.032.832 |
| 2 | `SiagaNowMobile\.dart_tool\IMP-01.15_20261210_233538\avd\SiagaNow_IMP0115_Probe.avd\snapshots\default_boot\ram.img` | 4.295.032.832 |
| 3 | `SiagaNowMobile\.dart_tool\IMP-01.15_20261210_233538\avd\SiagaNow_IMP0115_QA.avd\snapshots\default_boot\ram.img` | 4.295.032.832 |
| 4 | `SiagaNowMobile\.dart_tool\IMP-01.04_20261210_224641\avd\SiagaNow_IMP0104_QA.avd\snapshots\default_boot\ram.img` | 4.295.032.832 |
| 5 | `SiagaNow\artifacts\FE01\android-runtime\FE01_API37.avd\userdata-qemu.img.qcow2` | 3.083.599.872 |
| 6 | `SiagaNow\.git\[privat]` | 3.024.582.002 |
| 7 | `SiagaNowMobile\.dart_tool\IMP-01.04_20261210_224641\avd\SiagaNow_IMP0104_QA.avd\userdata-qemu.img.qcow2` | 2.880.634.880 |
| 8 | `SiagaNowMobile\.dart_tool\IMP-01.15_20261210_233538\avd\SiagaNow_IMP0115_QA.avd\userdata-qemu.img.qcow2` | 1.144.455.168 |
| 9 | `SiagaNowMobile\build\app\intermediates\merged_native_libs\debug\mergeDebugNativeLibs\out\lib\arm64-v8a\libflutter.so` | 395.316.440 |
| 10 | `SiagaNowMobile\build\app\intermediates\merged_native_libs\debug\mergeDebugNativeLibs\out\lib\x86_64\libflutter.so` | 390.001.840 |
| 11 | `SiagaNow\artifacts\FE01\android-runtime\after-build\android-project\build\app\intermediates\merged_native_libs\debug\mergeDebugNativeLibs\out\lib\x86_64\libflutter.so` | 390.001.840 |
| 12 | `SiagaNowMobile\build\app\intermediates\merged_native_libs\debug\mergeDebugNativeLibs\out\lib\armeabi-v7a\libflutter.so` | 348.884.936 |
| 13 | `SiagaNowMobile\.dart_tool\IMP-01.15_20261210_233538\avd\SiagaNow_IMP0115_Probe.avd\userdata-qemu.img.qcow2` | 334.692.352 |
| 14 | `SiagaNow\ai-flood-service\.venv\Lib\site-packages\torch\lib\torch_cpu.dll` | 309.509.120 |
| 15 | `SiagaNowMobile\build\app\intermediates\merged_native_libs\debug\mergeDebugNativeLibs\out\lib\arm64-v8a\libVkLayer_khronos_validation.so` | 248.644.248 |
| 16 | `SiagaNowMobile\build\app\outputs\flutter-apk\app-debug.apk` | 202.154.975 |
| 17 | `SiagaNowMobile\build\app\outputs\apk\debug\app-debug.apk` | 202.154.975 |
| 18 | `SiagaNow\ai-flood-service\.venv\Lib\site-packages\_polars_runtime_32\_polars_runtime.pyd` | 167.937.024 |
| 19 | `SiagaNowMobile\build\app\intermediates\merged_native_libs\release\mergeReleaseNativeLibs\out\lib\x86_64\libflutter.so` | 165.996.904 |
| 20 | `SiagaNowMobile\build\app\intermediates\merged_native_libs\release\mergeReleaseNativeLibs\out\lib\arm64-v8a\libflutter.so` | 165.164.528 |
| 21 | `SiagaNowMobile\build\app\intermediates\merged_native_libs\release\mergeReleaseNativeLibs\out\lib\armeabi-v7a\libflutter.so` | 151.593.280 |
| 22 | `SiagaNow\.git\[privat]` | 132.086.753 |
| 23 | `SiagaNow\artifacts\FE01\android-runtime\after-build\android-project\build\app\outputs\flutter-apk\app-debug.apk` | 110.707.639 |
| 24 | `SiagaNow\artifacts\FE01\android-runtime\after-build\android-project\build\app\outputs\apk\debug\app-debug.apk` | 110.707.639 |
| 25 | `SiagaNow\ai-flood-service\.venv\Lib\site-packages\cv2\cv2.pyd` | 90.479.616 |
| 26 | `SiagaNowMobile\build\app\intermediates\assets\debug\mergeDebugAssets\flutter_assets\kernel_blob.bin` | 84.814.760 |
| 27 | `SiagaNowMobile\.dart_tool\flutter_build\c1e6e205ff3f187d824f11fc2371f3ab\app.dill` | 84.814.760 |
| 28 | `SiagaNowMobile\build\app\intermediates\flutter\debug\flutter_assets\kernel_blob.bin` | 84.814.760 |
| 29 | `SiagaNowMobile\.dart_tool\flutter_build\8409159e5b688439cd84cbd324facf16\app.dill` | 84.794.960 |
| 30 | `SiagaNowMobile\build\65079536ecd26506624ddbf03ede6682.cache.dill.track.dill` | 84.794.960 |
| 31 | `SiagaNow\artifacts\FE01\android-runtime\after-build\android-project\build\app\intermediates\assets\debug\mergeDebugAssets\flutter_assets\kernel_blob.bin` | 84.683.384 |
| 32 | `SiagaNow\artifacts\FE01\android-runtime\after-build\android-project\.dart_tool\flutter_build\1ae916a85650d2fc96c5df141c37a328\app.dill` | 84.683.384 |
| 33 | `SiagaNow\artifacts\FE01\android-runtime\after-build\android-project\build\app\intermediates\flutter\debug\flutter_assets\kernel_blob.bin` | 84.683.384 |
| 34 | `SiagaNowMobile\.dart_tool\flutter_build\211fbc1b70158fcd77841f9231ce7ec8\app.dill` | 84.522.888 |
| 35 | `SiagaNowMobile\.dart_tool\flutter_build\0fb6c478f3cad5544b0e053d977c593d\app.dill` | 84.522.872 |
| 36 | `SiagaNowMobile\.dart_tool\flutter_build\58eee26f30f4432ceb24e3831c33b664\app.dill` | 84.384.840 |
| 37 | `SiagaNowMobile\.dart_tool\flutter_build\55cc2585468de2d41293a685d9ec1c64\app.dill` | 84.354.272 |
| 38 | `SiagaNowMobile\.dart_tool\flutter_build\45bc9676f8c9f16a76764b4f9e2b1e57\app.dill` | 84.338.632 |
| 39 | `SiagaNowMobile\.dart_tool\flutter_build\ab71636d5753ef5caa6390f65d6737c6\app.dill` | 84.320.712 |
| 40 | `SiagaNowMobile\.dart_tool\flutter_build\c4e8e513a94c506968c9f8f020446226\app.dill` | 84.063.536 |
| 41 | `SIAGANOW_IMPLEMENTATION\BACKEND_RESUME_BATCH12_20261212_203621\SiagaNow-Batch12-demo-debug.apk` | 83.487.980 |
| 42 | `SiagaNowMobile\.dart_tool\flutter_build\54a43cb8eb68ab210daa17002c4e2bfb\app.dill` | 83.435.200 |
| 43 | `SiagaNow\artifacts\FE01\android-runtime\FE01_API37.avd\cache.img` | 69.206.016 |
| 44 | `SiagaNowMobile\.dart_tool\IMP-01.15_20261210_233538\avd\SiagaNow_IMP0115_Probe.avd\cache.img` | 69.206.016 |
| 45 | `SiagaNowMobile\.dart_tool\IMP-01.15_20261210_233538\avd\SiagaNow_IMP0115_QA.avd\cache.img` | 69.206.016 |
| 46 | `SiagaNowMobile\.dart_tool\IMP-01.04_20261210_224641\avd\SiagaNow_IMP0104_QA.avd\cache.img` | 69.206.016 |
| 47 | `SiagaNowMobile\build\test_cache\build\daeebc7ad3fb281c43caea6d4abae448.cache.dill.track.dill` | 61.604.480 |
| 48 | `SiagaNow\.git\[privat]` | 58.648.635 |
| 49 | `SiagaNowMobile\build\app\outputs\flutter-apk\app-release.apk` | 51.469.108 |
| 50 | `SiagaNowMobile\build\app\outputs\apk\release\app-release.apk` | 51.469.108 |

## 50 folder terbesar awal

| # | Jalur | Byte |
|---:|---|---:|
| 1 | `SiagaNowMobile` | 22.213.713.517 |
| 2 | `SiagaNowMobile\.dart_tool` | 18.659.406.471 |
| 3 | `SiagaNow` | 13.512.458.233 |
| 4 | `SiagaNowMobile\.dart_tool\IMP-01.15_20261210_233538` | 10.284.650.650 |
| 5 | `SiagaNowMobile\.dart_tool\IMP-01.15_20261210_233538\avd` | 10.284.027.845 |
| 6 | `SiagaNow\artifacts` | 8.641.748.785 |
| 7 | `SiagaNow\artifacts\FE01` | 8.569.853.938 |
| 8 | `SiagaNow\artifacts\FE01\android-runtime` | 8.553.719.849 |
| 9 | `SiagaNow\artifacts\FE01\android-runtime\FE01_API37.avd` | 7.486.497.723 |
| 10 | `SiagaNowMobile\.dart_tool\IMP-01.04_20261210_224641` | 7.286.220.930 |
| 11 | `SiagaNowMobile\.dart_tool\IMP-01.04_20261210_224641\avd` | 7.283.140.228 |
| 12 | `SiagaNowMobile\.dart_tool\IMP-01.04_20261210_224641\avd\SiagaNow_IMP0104_QA.avd` | 7.283.140.089 |
| 13 | `SiagaNowMobile\.dart_tool\IMP-01.15_20261210_233538\avd\SiagaNow_IMP0115_QA.avd` | 5.546.830.005 |
| 14 | `SiagaNowMobile\.dart_tool\IMP-01.15_20261210_233538\avd\SiagaNow_IMP0115_Probe.avd` | 4.737.197.559 |
| 15 | `SiagaNow\artifacts\FE01\android-runtime\FE01_API37.avd\snapshots\default_boot` | 4.295.032.832 |
| 16 | `SiagaNow\artifacts\FE01\android-runtime\FE01_API37.avd\snapshots` | 4.295.032.832 |
| 17 | `SiagaNowMobile\.dart_tool\IMP-01.04_20261210_224641\avd\SiagaNow_IMP0104_QA.avd\snapshots\default_boot` | 4.295.032.832 |
| 18 | `SiagaNowMobile\.dart_tool\IMP-01.04_20261210_224641\avd\SiagaNow_IMP0104_QA.avd\snapshots` | 4.295.032.832 |
| 19 | `SiagaNowMobile\.dart_tool\IMP-01.15_20261210_233538\avd\SiagaNow_IMP0115_Probe.avd\snapshots\default_boot` | 4.295.032.832 |
| 20 | `SiagaNowMobile\.dart_tool\IMP-01.15_20261210_233538\avd\SiagaNow_IMP0115_Probe.avd\snapshots` | 4.295.032.832 |
| 21 | `SiagaNowMobile\.dart_tool\IMP-01.15_20261210_233538\avd\SiagaNow_IMP0115_QA.avd\snapshots\default_boot` | 4.295.032.832 |
| 22 | `SiagaNowMobile\.dart_tool\IMP-01.15_20261210_233538\avd\SiagaNow_IMP0115_QA.avd\snapshots` | 4.295.032.832 |
| 23 | `SiagaNow\.git` | 3.530.146.647 |
| 24 | `SiagaNow\.git\[privat]` | 3.530.072.939 |
| 25 | `SiagaNowMobile\build` | 3.266.654.752 |
| 26 | `SiagaNow\.git\[privat]` | 3.024.605.096 |
| 27 | `SiagaNowMobile\build\app` | 3.023.519.449 |
| 28 | `SiagaNowMobile\build\app\intermediates` | 2.458.142.586 |
| 29 | `SiagaNowMobile\build\app\intermediates\merged_native_libs` | 1.891.958.156 |
| 30 | `SiagaNowMobile\build\app\intermediates\merged_native_libs\debug\mergeDebugNativeLibs\out\lib` | 1.383.769.532 |
| 31 | `SiagaNowMobile\build\app\intermediates\merged_native_libs\debug\mergeDebugNativeLibs\out` | 1.383.769.532 |
| 32 | `SiagaNowMobile\build\app\intermediates\merged_native_libs\debug\mergeDebugNativeLibs` | 1.383.769.532 |
| 33 | `SiagaNowMobile\build\app\intermediates\merged_native_libs\debug` | 1.383.769.532 |
| 34 | `SiagaNow\ai-flood-service` | 1.133.240.910 |
| 35 | `SiagaNow\ai-flood-service\.venv` | 1.133.151.622 |
| 36 | `SiagaNow\ai-flood-service\.venv\Lib\site-packages` | 1.130.332.599 |
| 37 | `SiagaNow\ai-flood-service\.venv\Lib` | 1.130.332.599 |
| 38 | `SiagaNow\artifacts\FE01\android-runtime\after-build` | 1.049.102.399 |
| 39 | `SiagaNow\artifacts\FE01\android-runtime\after-build\android-project` | 1.049.097.232 |
| 40 | `SiagaNowMobile\.dart_tool\flutter_build` | 951.127.466 |
| 41 | `SiagaNow\artifacts\FE01\android-runtime\after-build\android-project\build` | 934.789.246 |
| 42 | `SiagaNow\artifacts\FE01\android-runtime\after-build\android-project\build\app` | 916.744.474 |
| 43 | `SiagaNow\artifacts\FE01\android-runtime\after-build\android-project\build\app\intermediates` | 694.688.381 |
| 44 | `SiagaNowMobile\build\app\intermediates\merged_native_libs\debug\mergeDebugNativeLibs\out\lib\arm64-v8a` | 644.207.616 |
| 45 | `SiagaNowMobile\build\app\outputs` | 540.494.835 |
| 46 | `SiagaNow\ai-flood-service\.venv\Lib\site-packages\torch` | 538.609.418 |
| 47 | `SiagaNowMobile\build\app\intermediates\merged_native_libs\release\mergeReleaseNativeLibs\out\lib` | 508.188.624 |
| 48 | `SiagaNowMobile\build\app\intermediates\merged_native_libs\release\mergeReleaseNativeLibs\out` | 508.188.624 |
| 49 | `SiagaNowMobile\build\app\intermediates\merged_native_libs\release\mergeReleaseNativeLibs` | 508.188.624 |
| 50 | `SiagaNowMobile\build\app\intermediates\merged_native_libs\release` | 508.188.624 |
