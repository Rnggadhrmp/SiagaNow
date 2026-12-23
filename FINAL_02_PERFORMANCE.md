# FINAL-02 · Startup Android

**Tidak ditemukan bukti cukup untuk menyimpulkan ada regresi menetap pada FINAL-01.** APK FINAL-01 yang identik menghasilkan median dingin 6.744 ms kali ini. Angka historis MOTION-02 8.421, MOTION-03 7.310 dan dua hasil FINAL-01 17.112 serta 17.370 ms tidak dapat digunakan sebagai kontrol tunggal. Dalam pengulangan ini median cold turun 334 ms (4,95%) dan median hot naik 27 ms (8,33%). Nilai minimum dan maksimum menunjukkan variasi besar. Empat cold setelah sampel pertama memiliki median 6.494,5 ms sebelum dan 6.367 ms sesudah. Tidak mengatribusikan perubahan tersebut seluruhnya ke kode.

## Metode dan hasil

AVD Medium_Phone_API_37.0, emulator-5554, API 37, sdk_gphone64_x86_64, 1080×2400, 420 dpi, enam CPU terlihat oleh guest, MemTotal 4.005.308 KiB menurut /proc/meminfo, tiga skala animasi 1×. AVD yang sama dijalankan tanpa memuat snapshot. Debug `com.example.siaga_now_mobile`, `lib/main.dart`, rute `/review/weather`, respons dan penyimpanan sintetis, sesi tamu, onboarding selesai. Tidak ada tes berat bersamaan dengan kedua seri. Urutan tetap sebelum lalu sesudah, keadaan cache host dan emulator tidak disetel ulang. Tidak menghapus data.

| Skenario | Lima hasil berurutan (ms) | Minimum | Median | Maksimum |
|---|---|---:|---:|---:|
| Cold sebelum | 13808, 6744, 6084, 6853, 6245 | 6084 | 6744 | 13808 |
| Cold sesudah | 6699, 6410, 6933, 6324, 6019 | 6019 | 6410 | 6933 |
| HOT sebelum | 324, 330, 309, 324, 304 | 304 | 324 | 330 |
| HOT sesudah | 394, 345, 351, 379, 336 | 336 | 351 | 394 |
| WARM sesudah | 5238, 5246, 4497, 5334, 4108 | 4108 | 5238 | 5334 |

- Cold menggunakan am start -S -W, PID baru dan wm_activity_launch_time. Satu timeout awal sebelum perubahan dengan WaitTime 11.373 ms. Event sistem mencatat 13.808 ms, aplikasi kemudian terlihat. Nilai tersebut tetap dihitung. Semua cold sesudah memiliki TotalTime yang sama dengan event. Tidak teramati ANR aplikasi pada buffer pengukuran. Setiap cold menunjukkan satu GET home dan satu GET news sintetis.
- HOT menggunakan Home, lalu kembali dengan PID sama. Nama kind warm dalam before.json dan after.json adalah maksud awal skrip. Klasifikasi aktual LaunchState adalah HOT. WARM diukur terpisah dalam recreate.json melalui pembuatan ulang Activity dengan flag task 0x10008000 dan proses tetap. Tidak ada seri WARM sejati untuk APK lama. Operasi tersebut tidak membersihkan data aplikasi.
- Interaksi diuji pada satu cold tambahan. Setelah marker homeFrame dan raster, tap ADB pada kartu cuaca dimulai 7.021 ms dari pemanggilan host dan selesai 7.304 ms. Gambar selesai disimpan pada 8.851 ms, memperlihatkan detail Cuaca simulasi Koto Tangah. Ini bukti interaksi berhasil dan batas observasi yang mencakup waktu ADB, pemeriksaan, transisi dan penangkapan layar. Waktu pertama menerima input secara presisi belum terukur.

## Pemisahan fase pada APK baru

Penanda SNBoot numerik hanya saat review debug. Selisih dihitung per sampel sebelum agregasi. Angka dari jam perangkat dapat berbeda dari waktu pengukuran ADB. Beberapa fase bertumpang tindih.

| Rentang dalam ms | Min | Median | Maks |
|---|---:|---:|---:|
| Awal Activity hingga configureFlutterEngine | 808 | 851 | 880 |
| super.configureFlutterEngine termasuk registrasi plugin | 122 | 132 | 147 |
| Awal Activity hingga Dart main | 1113 | 1174 | 1203 |
| Dart main hingga binding | 160 | 195 | 203 |
| Binding hingga fixture, preferensi dan tema siap | 55 | 64 | 68 |
| Preferensi siap hingga runApp | 0 | 0 | 1 |
| runApp hingga keputusan onboarding | 155 | 185 | 191 |
| Keputusan lokal hingga Future sesi sintetis selesai | 1440 | 1712 | 1895 |
| runApp hingga respons home | 1662 | 1939 | 2094 |
| Respons home hingga callback frame berisi data | 580 | 629 | 820 |
| Awal Activity hingga callback beranda berisi data | 3686 | 3882 | 4301 |
| Awal Activity hingga Flutter UI displayed | 5280 | 5580 | 6012 |
| Awal Activity hingga notifikasi raster pertama | 5289 | 5590 | 6026 |
| Callback konten hingga notifikasi raster | 1440 | 1708 | 1814 |

Callback post-frame menandakan widget berisi data sudah dibangun. Pengguna baru dapat melihat konten setelah raster dan komposisi. Selisih sebelum raster dan peringatan Choreographer sebanyak 75–268 frame terlewat per peringatan sesudah perubahan menunjukkan beban startup debug masih tinggi. Tidak ada isolasi biaya GPU, shader, JIT atau decoding tiap gambar. PSS sesudah cold 319.989–324.806 KiB. Memori host yang tersedia pernah sekitar 1 GiB dari 27,7 GiB saat build dan regresi berjalan bersama di luar benchmark. Kontensi dan cache awal masuk akal sebagai faktor variasi, tetapi tidak ada rekaman host historis untuk membuktikan penyebab angka lama.

## Perubahan dan batas

- Pada jalur normal, persiapan basis zona waktu dan notifikasi pengingat sebelumnya menahan runApp. Sekarang dimulai setelah raster pertama. Pengingat dan FCM berbagi inisialisasi lokal yang sedang berjalan. Kegagalan memungkinkan percobaan ulang. Operasi pengingat yang memerlukan inisialisasi menunggu dan memeriksa generasi sesi. Verifikasi identitas tetap diperlukan untuk konten privat.
- Tema dan flag onboarding menggunakan satu hasil SharedPreferences dengan batas waktu lima detik dan fallback baca lokal. Keputusan yang sudah tersedia menghindari pembaruan widget khusus untuk mengaktifkan beranda. Uji dengan token tertunda membuktikan permintaan publik dapat dimulai sekali tanpa menunggu identitas. API client tidak melakukan verifikasi jarak jauh sebelum runApp. Firebase tetap opsional. Tidak ada splash tambahan, perubahan animasi, pramuat gambar massal atau penurunan otorisasi.
- Review melewati Firebase, pengingat asli, keystore nyata dan jaringan. Rentang sessionRead menyertakan pekerjaan event loop dan pembuatan widget. Tidak boleh ditafsirkan sebagai durasi I/O penyimpanan aman. Rute ini tidak mengukur penghematan langsung dari penundaan pengingat. Untuk kesimpulan produksi diperlukan perangkat fisik, build profil berizin dan backend terisolasi. Lihat FINAL_02_APPROVAL_REQUIRED.md.

SHA-256 APK lama `f1416c7ebbd2e13ab14c3ab6df1056daa7abe109d7bd8c687cf1c224fe636b4f`. APK baru lokal dan terpasang `313835323cd0314f7322c554f9da9549071cf18887fbc44bb8fc255d47dd57e0`. Pemasangan in-place dengan install -r berhasil. Login akun aktif tidak diperiksa.
