# MOTION-05 · Pengukuran

Baseline debug Android 5 cold dan 5 HOT. Selama beranda tampak, 309 event Flutter.Frame dalam jendela idle sekitar 5 detik dan 67,05% satu inti proses. P95 raster 20,15 ms. Latar kontak tanpa cuaca sebelumnya diam. Chrome mencatat 14 permintaan beranda, termasuk pemuatan ganda Leaflet tanpa elemen home-map. Pengukuran performa dipisahkan dari perekaman.

## Pengukuran antara

- Revisi antara 1 memakai interval kontur 125 ms. CPU kontak 20,50% satu inti mendorong perubahan ke 250 ms.
- Revisi antara 2 memakai interval 250 ms. Lima nilai HOT tambahan 632, 496, 597, 605 dan 565 ms. Sesudah lima putaran Menu → Darurat → Beranda, PSS naik dari 315,1 ke 334,0 MiB. Ulang lintasan menghasilkan raster median / P95 beranda 4,15 / 13,96 ms, gulir 20,03 / 33,90 ms dan navigasi 19,46 / 37,45 ms. Pengukuran ini mendorong penyimpanan hasil raster kontur sebagai satu gambar bersama.
- Pada revisi antara 2, tugas utama Chrome beranda 390 px saat diam memakan 340,2 ms dalam 1,45 detik. Percobaan DOM di halaman sama dengan permukaan SVG terpisah untuk awan menurunkan jumlah layout saat diam dari 17 ke 0 pada 390 px dan 18 ke 0 pada 1440 px. Kecepatan callback pada percobaan ini berbeda dari benchmark. Gunakan data akhir lintasan lengkap untuk penilaian.


## Android · Debug

Emulator-5554, API 37 x86_64, 6 vCPU, 1080×2400, 60 Hz, skala sistem 1×. Satu paket com.example.siaga_now_mobile. Setiap tahap diverifikasi melalui SHA-256 APK lokal dan base.apk terpasang. Rute debug terisolasi /review/weather, tanpa sesi atau jaringan pengguna. Pengukuran berurutan tanpa rekaman video, build, atau suite berat bersamaan.

Waktu dalam ms. Lima cold dengan proses baru dan lima HOT sesudah HOME dengan PID sama. Field kind warm dalam JSON mengacu ke HOT dari Android. Cold menggunakan event wm_activity_launch_time, HOT memakai am start -W TotalTime. Marker SNBoot relatif ke create mengukur frame beranda dan callback raster. Satu percobaan cold tambahan mengirim tap detail cuaca setelah kedua marker. Waktu tap di sisi host termasuk ADB, batas observasi interaksi, bukan waktu persis siap menerima input. FINAL-02 melaporkan 6410 / 351 ms pada sesi berbeda.

| Tahap | Cold | Median | HOT | Median | homeFrame median | raster median | Tap dikirim / screenshot |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Awal | 6660, 6223, 5969, 5321, 5989 | 5989 | 371, 382, 407, 368, 402 | 382 | 3594 | 5050 | 6577 / 8344 |
| Antara 1 | 5534, 5328, 5355, 5201, 5534 | 5355 | 424, 436, 409, 389, 347 | 409 | 3148 | 4395 | 7434 / 9157 |
| Antara 2 | 6655, 5439, 6340, 5920, 5864 | 5920 | 528, 615, 750, 680, 512 | 615 | 3370 | 5068 | 7022 / 9094 |
| Akhir | 6995, 7430, 6627, 7212, 7429 | 7212 | 502, 569, 643, 572, 486 | 569 | 4375 | 6109 | 7567 / 9631 |

- before · 313835323cd0314f7322c554f9da9549071cf18887fbc44bb8fc255d47dd57e0
- after · 0292b073033db86c6a4b1a6b600bb098924a28df51ff8e4bd9f8f69520895cf5
- stage2-final · 64bef7dbcdbab9d62267b113c1e8465c305bf3d300294d0c7815c42a2c8954d4
- final · 6640c79fb2b507bb3ba276dfaa0cb07198755659b8776bfa1fd4c9ea60e43214

### Frame dan sumber daya

Event Flutter.Frame dari VM debug. Median / P95 (nearest rank) dalam ms per frame yang dirender, termasuk waktu elapsed lintas tahap. Pipeline UI dan raster diperiksa terpisah terhadap 16,67 ms. Sampel bergantung pada frekuensi pembaruan. Tidak adanya event saat diam atau aplikasi tersembunyi tidak menyatakan 0 ms. Empat swipe, lalu Menu → Darurat → Beranda → Darurat, jeda 1,25 detik. Kunjungan awal dalam debug mencakup JIT.

| Tahap | Aktivitas | n | Build | Raster | Elapsed | Build >16,67 | Raster >16,67 |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Awal | home | 309 | 1.41 / 3.37 | 15.57 / 20.15 | 27.22 / 33.61 | 0 | 94 |
| Awal | scroll | 240 | 2.47 / 12.81 | 15.06 / 18.38 | 26.77 / 36.08 | 9 | 52 |
| Awal | nav | 158 | 3.32 / 15.08 | 14.05 / 23.92 | 26.99 / 38.10 | 6 | 38 |
| Awal | contacts | 0 | – | – | – | 0 | 0 |
| Awal | background | 0 | – | – | – | 0 | 0 |
| Antara 1 | home | 119 | 1.56 / 4.68 | 4.70 / 20.10 | 12.68 / 28.88 | 0 | 10 |
| Antara 1 | scroll | 209 | 2.95 / 11.86 | 13.74 / 19.98 | 26.55 / 34.79 | 4 | 45 |
| Antara 1 | nav | 141 | 4.07 / 15.18 | 14.69 / 23.81 | 27.24 / 77.69 | 6 | 44 |
| Antara 1 | contacts | 34 | 2.89 / 6.43 | 6.78 / 15.85 | 17.53 / 26.83 | 0 | 1 |
| Antara 1 | background | 0 | – | – | – | 0 | 0 |
| Antara 2 | home | 123 | 1.43 / 4.49 | 6.90 / 26.76 | 14.06 / 39.55 | 0 | 24 |
| Antara 2 | scroll | 162 | 3.13 / 18.49 | 18.66 / 31.96 | 38.55 / 59.24 | 10 | 96 |
| Antara 2 | nav | 107 | 3.87 / 23.87 | 20.10 / 33.92 | 42.19 / 74.61 | 6 | 70 |
| Antara 2 | contacts | 17 | 2.27 / 4.00 | 6.14 / 15.35 | 14.50 / 28.34 | 0 | 0 |
| Antara 2 | background | 0 | – | – | – | 0 | 0 |
| Akhir | home | 122 | 1.42 / 3.55 | 6.37 / 24.43 | 13.55 / 35.55 | 0 | 16 |
| Akhir | scroll | 155 | 3.61 / 16.94 | 18.55 / 30.93 | 39.76 / 66.75 | 8 | 95 |
| Akhir | nav | 96 | 4.06 / 74.51 | 18.68 / 33.95 | 45.91 / 89.56 | 7 | 57 |
| Akhir | contacts | 17 | 2.74 / 11.38 | 8.20 / 20.03 | 22.22 / 39.76 | 0 | 1 |
| Akhir | background | 0 | – | – | – | 0 | 0 |

CPU proses relatif satu inti dari /proc, beranda 5 dtk, kontak 4 dtk, setelah HOME 3 dtk. PSS dari dumpsys meminfo sebelum dan setelah navigasi. VM getAllocationProfile menunjukkan jumlah objek awal / akhir termasuk yang tidak aktif dan belum dikoleksi. Angka ini tidak mengukur ticker aktif. Tidak ada penghitungan rebuild seluruh pohon atau pembuktian kebocoran memori dari satu lintasan.

| Tahap | CPU beranda / kontak / latar (%) | PSS sebelum / sesudah (MiB) | AnimationController | Ticker |
| --- | --- | --- | --- | --- |
| Awal | 67.05 / 0.0 / 1.63 | 329.1 / 347.0 | 67 / 219 | 60 / 212 |
| Antara 1 | 45.72 / 20.5 / 1.96 | 331.1 / 349.2 | 64 / 208 | 57 / 200 |
| Antara 2 | 51.58 / 9.77 / 1.95 | 332.2 / 343.8 | 64 / 208 | 57 / 200 |
| Akhir | 49.09 / 14.59 / 2.26 | 330.6 / 343.3 | 64 / 207 | 57 / 200 |

## Chrome headless

Satu lintasan per halaman dan lebar per tahap, 1440×900 dan 390×844. HTML Blade latihan terisolasi, aset lokal, jaringan dicegat. FCP, LCP, klik hingga dua requestAnimationFrame, long task dan interval rAF dalam ms. CLS tanpa satuan. Nama animasi aktif, Event Timing dan jumlah layout di JSON. Permintaan termasuk respons lokal. Variasi proses awal, cache dan penjadwalan memengaruhi hasil. rAF di headless tidak menyatakan refresh layar fisik atau FPS pengguna.

| Tahap | Halaman | Lebar | FCP / LCP | CLS | Klik | Long tasks (ms) | Frame median / P95 | Request | Animasi | Heap MiB |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Awal | home | 1440 | 1616 / 1616 | 0 | 50.4 | 204 | 7.0 / 7.1 | 14 | 11 | 2.35 |
| Awal | home | 390 | 96 / 220 | 0 | 35.5 | 111 | 7.0 / 7.3 | 14 | 11 | 3.14 |
| Awal | stats | 1440 | 88 / 208 | 0 | 25.7 | 71 | 6.9 / 7.1 | 6 | 8 | 1.75 |
| Awal | stats | 390 | 80 / 144 | 0 | 26.2 | 67 | 6.9 / 7.1 | 6 | 8 | 1.79 |
| Awal | guide | 1440 | 88 / 148 | 0 | 27 | 60 | 6.9 / 7.1 | 6 | 8 | 1.78 |
| Awal | guide | 390 | 88 / 156 | 0 | 19.3 | 71 | 6.9 / 7.1 | 6 | 8 | 1.82 |
| Antara 1 | home | 1440 | 1584 / 1584 | 0 | 30.8 | 175 | 7.0 / 7.2 | 11 | 11 | 1.8 |
| Antara 1 | home | 390 | 84 / 188 | 0 | 25.6 | 103 | 7.0 / 7.2 | 11 | 11 | 1.84 |
| Antara 1 | stats | 1440 | 80 / 196 | 0 | 23.6 | 72 | 6.9 / 7.1 | 6 | 8 | 1.75 |
| Antara 1 | stats | 390 | 84 / 160 | 0 | 21.1 | 76 | 6.9 / 7.1 | 6 | 8 | 1.8 |
| Antara 1 | guide | 1440 | 80 / 136 | 0 | 21.7 | 58 | 7.0 / 7.2 | 6 | 8 | 1.78 |
| Antara 1 | guide | 390 | 76 / 132 | 0 | 22.4 | 60 | 6.9 / 7.1 | 6 | 8 | 1.83 |
| Antara 2 | home | 1440 | 1556 / 1556 | 0 | 48.8 | 170 | 6.9 / 7.1 | 11 | 11 | 1.8 |
| Antara 2 | home | 390 | 72 / 172 | 0 | 25.8 | 100 | 6.9 / 7.2 | 11 | 11 | 1.84 |
| Antara 2 | stats | 1440 | 72 / 180 | 0 | 20.7 | 59 | 7.0 / 7.1 | 6 | 8 | 1.75 |
| Antara 2 | stats | 390 | 76 / 136 | 0 | 19.1 | 63 | 6.9 / 7.2 | 6 | 8 | 1.8 |
| Antara 2 | guide | 1440 | 84 / 148 | 0 | 22 | 62 | 6.9 / 7.1 | 6 | 8 | 1.78 |
| Antara 2 | guide | 390 | 72 / 136 | 0 | 25.3 | 63 | 6.9 / 7.1 | 6 | 8 | 1.83 |
| Akhir | home | 1440 | 1768 / 1768 | 0 | 61.7 | 193 | 6.9 / 7.1 | 11 | 11 | 1.79 |
| Akhir | home | 390 | 100 / 256 | 0 | 66.4 | 146 | 6.9 / 7.1 | 11 | 11 | 1.84 |
| Akhir | stats | 1440 | 112 / 252 | 0 | 51 | 78 | 7.0 / 7.1 | 6 | 8 | 1.75 |
| Akhir | stats | 390 | 96 / 168 | 0 | 41.6 | 76 | 6.9 / 7.1 | 6 | 8 | 1.8 |
| Akhir | guide | 1440 | 96 / 160 | 0 | 31.3 | 68 | 6.9 / 7.1 | 6 | 8 | 1.78 |
| Akhir | guide | 390 | 108 / 168 | 0 | 24.6 | 70 | 7.0 / 7.1 | 6 | 8 | 1.83 |

Waktu CDP dalam ms untuk Task / Script / Layout / RecalcStyle per jendela. Muat hingga DOMContentLoaded, font siap dan 1,7 detik. Diam 1,45 detik. Interaksi mencakup pergantian tema dan scroll. TaskDuration mewakili aktivitas thread utama, termasuk probe rAF, bukan keseluruhan CPU/GPU. Heap JS akhir tidak mencakup semua tekstur.

| Tahap | Halaman | Lebar | Muat | Diam | Interaksi |
| --- | --- | --- | --- | --- | --- |
| Awal | home | 1440 | 387.3 / 66.5 / 196.9 / 38.3 | 301.0 / 6.7 / 78.7 / 39.6 | 401.4 / 11.5 / 36.1 / 112.2 |
| Awal | home | 390 | 547.5 / 51.5 / 213.0 / 65.9 | 307.8 / 6.2 / 101.1 / 41.2 | 510.3 / 16.4 / 54.3 / 131.2 |
| Awal | stats | 1440 | 330.1 / 31.2 / 90.6 / 56.4 | 118.9 / 5.5 / 0 / 33.7 | 258.8 / 11.6 / 0.8 / 78.3 |
| Awal | stats | 390 | 328.9 / 31.5 / 87.8 / 52.8 | 124.8 / 5.8 / 0 / 35.8 | 296.4 / 13.1 / 1.6 / 91.4 |
| Awal | guide | 1440 | 273 / 23.9 / 67.4 / 52.4 | 126.1 / 6.3 / 0 / 35.9 | 252.7 / 10.9 / 0.8 / 79.7 |
| Awal | guide | 390 | 280.6 / 24.6 / 73.7 / 50.3 | 118.6 / 5.8 / 0 / 33.8 | 311.6 / 13.7 / 1.7 / 97.4 |
| Antara 1 | home | 1440 | 413.1 / 28.6 / 164.4 / 41.0 | 333.4 / 7.5 / 91.6 / 43.1 | 446.5 / 12.6 / 40.0 / 122.3 |
| Antara 1 | home | 390 | 569.8 / 24.4 / 225.5 / 68.7 | 306.5 / 6.4 / 105.8 / 38.7 | 549.3 / 17.9 / 60.5 / 130.3 |
| Antara 1 | stats | 1440 | 338.0 / 28.7 / 80.8 / 61.5 | 151.7 / 7.2 / 0 / 43.2 | 273.6 / 11.7 / 0.8 / 82.8 |
| Antara 1 | stats | 390 | 329.4 / 30.4 / 84.0 / 54.5 | 136.8 / 6.6 / 0 / 36.7 | 325.1 / 13.4 / 1.3 / 91.7 |
| Antara 1 | guide | 1440 | 298.3 / 23.2 / 64.7 / 58.9 | 132.8 / 6.6 / 0 / 37.2 | 322.2 / 13.4 / 0.8 / 95.7 |
| Antara 1 | guide | 390 | 282.8 / 23.4 / 61.1 / 54.0 | 144.7 / 7 / 0 / 40.2 | 343.3 / 14.5 / 2.2 / 104.0 |
| Antara 2 | home | 1440 | 370.1 / 23.2 / 169 / 33.7 | 245.1 / 5.8 / 66.3 / 35.6 | 358.8 / 10.8 / 31.4 / 98.4 |
| Antara 2 | home | 390 | 568.3 / 24.2 / 226.4 / 67.6 | 340.2 / 6.8 / 113.5 / 42.6 | 510.7 / 17.4 / 54.8 / 123.5 |
| Antara 2 | stats | 1440 | 307.4 / 29.0 / 68.2 / 56.4 | 124.0 / 6.5 / 0 / 35.4 | 261.3 / 10.7 / 0.6 / 82.4 |
| Antara 2 | stats | 390 | 330.8 / 30.7 / 69.5 / 59.8 | 132.1 / 6.3 / 0 / 37.0 | 335.9 / 13.9 / 1.6 / 100.9 |
| Antara 2 | guide | 1440 | 287.2 / 23.2 / 69.3 / 56.3 | 131.9 / 6.9 / 0 / 37.6 | 283.2 / 11.7 / 0.7 / 83.3 |
| Antara 2 | guide | 390 | 271.4 / 23.1 / 65.7 / 50.4 | 128.9 / 6.7 / 0 / 37.5 | 349.9 / 14.4 / 1.9 / 107.9 |
| Akhir | home | 1440 | 340.9 / 26.0 / 182.9 / 35.0 | 195.2 / 7.2 / 1.1 / 56.5 | 428.3 / 14.3 / 1.8 / 145.9 |
| Akhir | home | 390 | 486.4 / 35.1 / 139.5 / 95.8 | 235.6 / 8.8 / 0 / 69.5 | 616.0 / 22.2 / 9.7 / 197.6 |
| Akhir | stats | 1440 | 383.3 / 36.3 / 95.5 / 71.4 | 157.1 / 7.8 / 0 / 45.5 | 377.9 / 14.6 / 1.0 / 118.5 |
| Akhir | stats | 390 | 368.6 / 33.0 / 85.9 / 64.4 | 156.6 / 7.5 / 0 / 44.2 | 487.2 / 18.3 / 2.8 / 155.5 |
| Akhir | guide | 1440 | 331.2 / 28.5 / 75.8 / 64.4 | 143.2 / 7.5 / 0 / 40.2 | 360.3 / 13.9 / 1.1 / 114.2 |
| Akhir | guide | 390 | 335.5 / 27.5 / 76.8 / 64.1 | 167.1 / 7.7 / 0 / 45.6 | 480.3 / 18.6 / 2.6 / 152.0 |

## Interpretasi · PARTIAL untuk target kelancaran

**Beranda lebih ringan saat diam pada kedua platform.** Di Android CPU proses turun 67,05 → 49,09% satu inti dan median raster turun 15,57 → 6,37 ms. Dengan pembaruan dekoratif adaptif, jumlah event frame turun dari 309 ke 122. Waktu tampilan konten dan masukan tidak dibatasi ke frekuensi dekorasi. Beban tidak hilang. Kontak yang tadinya statis kini memakai 14,59% satu inti. Setelah HOME tidak ada event frame selama tiga detik, sedangkan CPU proses 2,26% satu inti.

**Android belum konsisten pada 60 Hz.** P95 raster beranda meningkat 20,15 → 24,43 ms. Saat menggulir, 95 dari 155 raster melewati 16,67 ms. Saat navigasi, 57 dari 96 raster melampaui anggaran dan P95 build mencapai 74,51 ms. Cache bersama membatasi ukuran memori gambar kontur dan menghindari pembuatan ulang jalur. Perbandingan dua revisi terakhir tidak cukup untuk memisahkan efek cache dari beban mesin. Decode thumbnail dibatasi pada lebar 192 piksel. Biaya tile jaringan dan cache peta lapangan belum diukur.

Cold 5989 → 7212 ms dan HOT 382 → 569 ms. Pengiriman tap pada percobaan cold terpisah berhasil membuka detail cuaca pada tangkapan layar awal dan akhir. Penanda sebelum runApp juga melambat (median 1342 → 1556 ms dari create). Waktu sebelum build UI dan setelahnya sama-sama bervariasi. Penyebab perubahan startup tidak dapat diatribusikan ke satu komponen. Tidak ada ANR yang tercatat pada sampel cold. Setiap cold menghasilkan satu home dan satu news di rute mock.

**Beranda web.** Permintaan 14 → 11 tanpa target peta Leaflet. Script saat pemuatan turun dari 66,49 ke 25,99 ms di desktop dan 51,54 ke 35,07 ms di lebar 390 px. Jumlah layout diam turun dari 211 ke 2 dan 210 ke 0. Waktu tugas utama saat diam turun dari 300,97 ke 195,25 ms di desktop dan 307,83 ke 235,62 ms di seluler. Semua halaman benchmark mencatat CLS nol. Interval rAF P95 sekitar 7,1 ms, sementara pekerjaan panjang masih muncul. LCP beranda desktop meningkat dari 1616 ke 1768 ms dan seluler dari 220 ke 256 ms. Latensi klik tema meningkat 50,4 → 61,7 ms dan 35,5 → 66,4 ms. Beban diam statistik dan panduan juga meningkat. Tidak ada bukti percepatan menyeluruh.

Hasil hanya berlaku pada pengamatan debug emulator dan Chrome lokal. Profiling frame di perangkat fisik, build profile atau release, tes sesi dengan akun asli, trafik produksi, audit GPU khusus dan uji ketahanan jangka panjang tidak dilakukan. Prioritas investigasi berikutnya adalah frame kunjungan tab pertama, komposisi ketika scroll dan biaya snapshot tema.

## Pengulangan akhir

Sesudah start baru, lima HOT tambahan tercatat 498, 566, 558, 691 dan 558 ms (median 558 ms). PSS sebelum dan sesudah setiap siklus Menu → Darurat → Beranda sebesar 315,2 → 324,7 → 331,6 → 329,5 → 331,3 → 329,7 MiB. Ada peningkatan saat tab pertama kali dibuka. Empat sampel terakhir berada dalam rentang 2,1 MiB. Pengukuran pendek ini belum menjamin kestabilan jangka panjang. Refresh layar diperiksa terpisah lewat dumpsys display (renderFrameRate 60.000004, 420 dpi dari wm density). Kolom display pada probe JSON kosong karena parser awal mencari nama field lain.

Nama berkas bukti menggunakan before untuk baseline, after untuk revisi antara 1, stage2-final untuk revisi antara 2 dan final untuk hasil terpasang. Gunakan before dan final saat membandingkan. Rekaman dibuat di luar jendela pengukuran. Jumlah frame berkas video adalah hasil perekaman dan kompresi, sehingga tidak dipakai untuk menilai FPS aplikasi.
