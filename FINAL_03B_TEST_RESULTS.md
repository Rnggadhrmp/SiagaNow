# FINAL-03B · Hasil pengujian

## Regresi akhir

| Perintah | Sebelumnya | Hasil akhir |
|---|---:|---|
| php vendor/bin/phpunit @files --no-progress dengan preflight terisolasi | 272 | 280 lulus, 2.893 asersi, 115,236 detik. Berkas dalam evidence/php-list.txt. |
| node --test pada daftar tests/browser/*.test.cjs | 59 | 59 lulus, 0 dilewati |
| npm run build | — | Lulus |
| flutter analyze --no-pub | — | Tidak ada temuan |
| flutter test --no-pub -r expanded --concurrency=2 | 377 | 384 lulus |
| git diff --check pada lingkup edit terlacak | — | Exit 0 kedua repo |

Tidak menjumlahkan pengulangan. Pengujian PHPUnit menggunakan SQLite memori, storage terisolasi, cache, sesi dan mail array. Server uji HTTP terpisah menggunakan satu SQLite berkas, penyimpanan privat, CSRF, antrean lokal dan akun sintetis. Pemeriksaan lokasi berkas dan pengujian migrasi selesai sebelum uji HTTP. Trafik menggunakan loopback dan adb reverse sementara. Server utama tidak dipakai.

## Bukti eksekusi

- Tercatat 177 respons Laravel, 57 bertanda emulator. Status mencakup penolakan yang disengaja. Log hanya menyimpan metode, path tanpa query, hasil dan indikator. Tidak memuat isi formulir, cookie atau header sensitif. Data perorangan yang terlihat pada layar uji sepenuhnya sintetis.
- Emulator menggunakan APK debug dengan ID yang sama, entrypoint sementara untuk menghubungkan ApiService ke HTTP terisolasi, plugin penyimpanan di memori. Pengiriman memakai multipart dari emulator dan kunci UUID v4 dari adaptor. Setelah komit pertama koneksi terputus sebelum respons utuh. Login ulang sesudah cold restart dan pengulangan kunci menghasilkan 200 dengan dua laporan berbeda tetap dua. Dua PNG cocok berdasarkan SHA-256. Ada empat audit dan empat pemberitahuan. Mekanisme penyimpanan kunci aplikasi diuji terpisah di report_receipt_integrity_test.dart.
- Chrome petugas mengubah submitted ke under_review kemudian verified dan rejected. Dua perangkat lunak klien masing-masing membuka detail dan menjalankan satu POST tanda baca, hitungan 4 → 3 → 2. Login ulang web tetap 2. Pengguna lain mendapat 404 dan riwayat kosong. Verifikasi ini tidak menguji push.
- Chrome pada 1360×920 dan 360×820 atau 360×800 memeriksa profil dan notifikasi. Pemindahan avatar memakai multipart HTTP dari emulator, pembacaan dan penggantian di Chrome, lalu baca ulang nama, telepon dan versi serta penghapusan di emulator. Akses profil web setelah logout kembali ke login. Sesi ditangguhkan ditolak pada web dan Android.
- Perubahan titik manual kemudian dibaca anggota, dua izin kontak dan tiga keadaan status, transfer, keluar serta pencabutan akses diuji lintas sesi. Widget memeriksa peta manual, shelter, pembatalan, tab, keyboard, skala teks, hak kontak serta tema. Pengujian stale owner menjalankan permintaan berurutan dengan hak awal yang usang.
- Chrome menyimpan shelter tutup dan fasilitas pada data uji terisolasi. Pencarian dan popup Leaflet memperlihatkan 53 sisa dari 80 dan 27 penghuni. HTTP emulator memberikan hasil yang sama dan can_navigate=false. Uji fixture simulasi memeriksa larangan verifikasi. Hanya presentasi data diuji, tanpa petunjuk evakuasi atau panggilan nyata.
- Chrome 390×844 dalam mode luring memuat panduan dua tema, tidak dapat membuka /profil dan kembali ke halaman jaringan setelah pulih. Cache Storage hanya memuat panduan. Android menguji startup tertunda, timeout, kedaluwarsa, pemulihan, pergantian akun, isolasi riwayat publik dan larangan rute pada arsip melalui tes otomatis. Tidak menguji arsip lapangan menggunakan data aktual.
- Pada emulator 1080×2400, screenshot awal dibatasi ke navigasi demi privasi. APK utama menjalankan rute debug /review/motion dengan sumber sintetis di dalam aplikasi utama. Tidak ada APK tambahan terpasang. Pemeriksaan ini terpisah dari tahap HTTP. Tiga skala animasi 1×.

## Diagnosis dan perbaikan

- Catatan FINAL-03 di checks.md dan asersi sebelumnya diperiksa. Login salah memberi 422 dengan message, UUID v5 tidak cocok dan kunci fingerprint perlu diisolasi. Histori memakai next_cursor. Draf berita harus diperiksa lewat inputValue, label web melalui status data karena transformasi CSS. Tahap ini memakai ulang pendekatan yang sudah diperbaiki. Tidak mengulang alur editorial yang telah selesai.
- Perintah php vendor/bin/phpunit terarah awal exit 1 akibat aturan prohibited_with, tambahan kueri skema dan fixture positif bernama sintetis. Aturan dikoreksi, persyaratan verifikasi simulasi diuji terpisah, regresi terkait 93/93 lulus. Lint Blade via popen awal exit 1 akibat input terpotong, kompilasi satu proses dan browser lulus.
- flutter test --no-pub test/feature_lifecycle_layout_test.dart -r expanded awal exit 1 akibat kenaikan 13,36 dp. Rata atas memperbaiki posisi, 29/29 lulus. Percobaan profil dan keluarga terarah sempat gagal karena animasi pemuatan tak selesai, penantian codec dan file notifikasi belum lengkap. Setelah perbaikan 23/23 lulus.
- flutter test --no-pub -r expanded --concurrency=2 pertama exit 1 dengan 372 lulus dan 12 gagal. Bacaan penyimpanan dipisahkan dari pemuatan layar, interval retry kompatibel dipulihkan dan contoh terpisah dari total akun. 39/39 terarah lalu 384/384 lulus. flutter analyze --no-pub awal exit 1 karena satu API TickerMode usang dan lima masalah kurawal. Ulangan bersih.
- Asersi Python profil awal exit 1 karena dijalankan sebelum redirect penyimpanan Chrome. Baca setelah penyimpanan lulus. node shelter.cjs awal exit 1 karena URL sumber belum diisi dan pencarian belum dikirim. Pengulangan dengan URL .test dan pencarian eksplisit lulus. Hasil diagnosis tetap di JSONL. am start -W pada harness sempat timeout menunggu frame, permintaan HTTP kemudian berhasil. Server PHP uji dihentikan dengan Ctrl-C, exit 1 yang disengaja.
- Tidak menguji perangkat fisik, staging produksi atau database aktif. Peringatan migrasi plugin Kotlin dan kebijakan tile dari flutter_map dicatat terpisah dari hasil tes.
