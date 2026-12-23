# MOTION-05B · Pengukuran 17 Desember 2026

## Kesimpulan

**Target performa tercapai sebagian.** Pengukuran baru membandingkan versi MOTION-05 (A) dengan APK dan frontend akhir (E) pada sesi yang sama. Ringkasan Android memakai kedua lintasan dengan semua event frame digabung. Rincian tiap lintasan dan kandidat antara tetap disertakan.

| Ukuran | A | E |
| --- | ---: | ---: |
| Median cold, 5 sampel (ms) | 6601 | 7442 |
| Median HOT, 5 sampel (ms) | 616 | 1177 |
| CPU beranda, dua lintasan (% satu inti) | 81,80 / 57,89 | 31,65 / 46,02 |
| P95 raster beranda (ms) | 80,43 | 51,26 |
| P95 build navigasi (ms) | 51,68 | 32,83 |
| P95 raster navigasi (ms) | 66,82 | 71,14 |
| P95 raster gulir (ms) | 47,37 | 73,04 |
| Raster gulir di atas 16,67 ms | 79,4% | 92,1% |
| Klik tema web beranda desktop / seluler, proksi (ms) | 94 / 82 | 25,2 / 26,7 |
| LCP beranda desktop / seluler (ms) | 1760 / 212 | 1740 / 196 |
| CLS maksimum | 0 | 0 |

## Metode

Satu emulator API 37 x86_64, APK utama debug, penyimpanan dan API sintetis. A adalah sumber MOTION-05. E adalah pemasangan akhir. Masing-masing memakai am start -S -W lima kali (cold, PID baru) lalu HOME dan am start -W dengan PID sama lima kali (HOT). Marker SNBoot relatif terhadap create. Waktu create → plugins mencakup penyiapan engine dan Activity. Marker plugins → registered mengukur registrasi plugin. Tidak tersedia waktu engine murni. Host mengirim sentuhan terpisah sesudah marker homeFrame dan raster. Uji ini memberi batas observasi interaktivitas, bukan TTI persis. Data FINAL-02 historis menggunakan emulator dan rute sama, sesi host berbeda.

Dua lintasan tiap versi, masing-masing beranda diam 5 detik, empat geseran, Menu → Darurat → Beranda → Darurat, diam 4 detik, kembali ke Beranda dan aplikasi di latar 3 detik. CPU proses relatif satu inti. Build serta raster Flutter.Frame dipisahkan. Persentil P95 nearest rank, ambang 16,67 ms pada 60 Hz. Pengambilan trace detail terpisah agar overhead instrumentasi tidak masuk ke tabel utama. Tidak menjalankan suite berat atau perekaman saat benchmark.

## Referensi awal

FINAL-02 mencatat cold 6410 dan HOT 351 ms. MOTION-05 mencatat cold 7212 dan HOT 569 ms untuk SHA-256 6640c79fb2b507bb3ba276dfaa0cb07198755659b8776bfa1fd4c9ea60e43214. Perbedaan bahkan pada biner identik cukup besar. Tabel A dan E menggunakan kondisi uji sesi ini. Pengulangan pertama dan kedua dilaporkan terpisah agar biaya pemanasan tidak hilang. Pendinginan perangkat, proses lain di host, JIT, cache dan penjadwalan tidak diatur ulang.

### Interpretasi probe awal

- Pada A, HomePage dan Menu ikut dibangun saat membuka Darurat. Memasang ulang widget berbeda dari membuat ulang State. Tab memakai kunci stabil, lazy mounting dan TickerMode sebelum serta sesudah perubahan. Tidak ada bukti lima State atau mesin peta dibuat ulang setiap sentuhan. Pengukuran emulator tidak membuka tile peta live. Pemeriksaan form, map dan sesi dilengkapi tes terisolasi.
- A saat beranda diam menampilkan 29 paint dan 6 build dalam jendela trace. Bagian utama yang berulang ialah RenderCustomPaint dan komposisi. Shader dan jalur dasar sudah tersimpan. Penghitungan posisi dan operasi gambar kecil tetap berulang. Pengujian B menghasilkan CPU 17,88% satu inti dibanding kontak statis 0%. C yang dilakukan setelah berganti tab menunjukkan raster sangat berbeda dari awal. Jangan menjumlahkan biaya B dan C atau menyimpulkan selisih ini dari satu efek saja.
- Pada halaman statistik A, pengukur rAF mencatat 210 penghitungan gaya dalam jendela diam. Tanpa loop itu, CDP melaporkan enam penghitungan dan nol layout, sama seperti panduan. Kontur saja di desktop berada di kisaran 4–5 ms pekerjaan utama per 1,08 detik. Tidak ada dasar untuk menghapus efek. Tabel mempertahankan metode MOTION-05 serta kontrol tanpa rAF.
- LCP A desktop beranda adalah figma-dashboard-news.jpeg, selesai diterima sekitar 70 ms dari awal, sementara FCP dan LCP sama-sama 1760 ms. Waktu transfer JPEG tidak menjelaskan seluruh penundaan. Di seluler LCP adalah judul. Preload dibatasi pada lebar minimal 1121 px menggunakan URL sama untuk mempertahankan satu request. Percobaan lima klik per kondisi mencatat hasil campuran. Median proksi statistik 28,5 → 25,3 ms, panduan 20 → 22,6 ms. Lihat compare.json untuk angka lengkap.

## Penilaian jalur eksekusi

- Shell Flutter memakai Stack dengan daftar kunjungan, kunci stabil dan TickerMode. Navigasi ke Darurat tetap berdurasi nol. Pengaktifan Family masih dikirim saat masuk dan keluar. Pembaruan akun tetap mengganti konfigurasi berdasarkan sesi. Widget beranda membaca ulang waktu kedaluwarsa cuaca saat kembali. Tidak ada cache konten lintas akun.
- Beranda sudah membatasi lebar dekode thumbnail ke 160 piksel dan memakai cache gambar Flutter. Trace tidak membuktikan adanya dekode ulang di setiap tap. Tidak ada alasan untuk menambah cache kedua atau menghapus clip, bayangan, opacity transisi atau lazy loading. Penghitungan controller di bawah mengandung objek yang menunggu garbage collection.
- Batas repaint cuaca tetap memisahkan teks dan suhu. Lapisan dasar hanya mengikuti ukuran, kondisi dan warna. Sinar memakai satu path. Data tetes, shader dan jalur awan tetap digunakan ulang. MotionViewport, TickerMode, status aplikasi dan preferensi aksesibilitas menentukan kapan pembaruan diizinkan. Pada langit cerah di perangkat lambat, jarak nominal ujung sinar per langkah sekitar 19 × (88/64) × 1,28 × π/2 × 0,08/12 dp.
- SharedPreferences dipakai bersama untuk tema dan onboarding. Pembacaan lokal dibatasi waktu. Verifikasi token terpisah dari izin memuat konten publik. Inisialisasi reminder sesudah frame pertama dan messaging sesudah runApp sudah ada pada jalur normal dan tidak dijalankan pada fixture. Uji ini tidak mengukur penyimpanan kredensial nyata, Firebase atau latensi backend.
- Chrome tidak menunjukkan layout berulang saat diam. Kontur memakai transform CSS. Pengamatan viewport, pemicu chart satu kali dan handler penanda tetap digunakan. Pengurangan pekerjaan dipusatkan pada kalkulasi gaya tema dan pembacaan token durasi. Tidak ada penggantian gambar maupun pengurangan resolusi.

## Hasil web dan pemeriksaan visual

Beranda desktop mencatat klik ke dua frame 94 → 25,2 ms. Pada lebar 390 hasilnya 82 → 26,7 ms. Kontrol empat klik desktop juga membaik di ketiga halaman. Median RecalcStyle per jendela interaksi turun dari 72,88 ke 36,49 ms pada beranda, 62,26 ke 26,60 ms pada statistik dan 70,44 ke 30,63 ms pada panduan. Proksi dua frame tidak mengukur seluruh durasi visual snapshot.

Foto desktop mulai diambil pada 30 → 23 ms dan diterima pada 70 → 67 ms. LCP beranda 1760 → 1740 ms, masih di atas referensi historis 1616 ms. TaskDuration selama muat beranda desktop memburuk dari 383,2 ke 995,4 ms meskipun Script, Layout dan RecalcStyle turun. Sumber sisa waktu belum terisolasi. Long task terbesar beranda desktop 189 → 180 ms, seluler 107 → 111 ms. LCP statistik seluler 156 → 164 ms. Satu lintasan per lebar tidak cukup untuk mengklaim perbaikan LCP yang konsisten. CLS tetap nol di semua lintasan. Jumlah request tetap 11 di beranda dan 6 pada masing-masing halaman lain.

Angka diam statistik dan panduan jauh lebih rendah saat alat ukur tidak melakukan polling tiap frame. Pada jendela ini perbaikannya kecil, dari 7,10 ke 6,43 ms dan dari 6,34 ke 5,84 ms per 1,08 detik. Variasi kontrol beranda antara 22,44 dan 132,14 ms di A menunjukkan sensitivitas terhadap fase gerak. Data ini tidak membuktikan bahwa semua beban GPU telah teratasi.

Pada tangkapan penuh beranda 390 px, selisih menonjol berada di sekitar y 1500–2100 pada kartu provinsi. Kartu tampak lebih pucat dan bergeser beberapa piksel saat masuk. Setelah scroll ke penanda, jeda 900 ms dan interaksi sentuh, tangkapan 390 px dengan tooltip hanya berselisih rata-rata 0,009 tingkat warna per kanal pada skala 0–255. Versi reduced motion identik. Tidak ada perubahan geometri yang menetap di pasangan ini. Lihat metrics/visual.json untuk pengukuran gambar JPEG, termasuk perbedaan alami jam sistem dan fase gerak.

## Temuan Android

- Median cold bertambah 841 ms dibanding A dan 1032 ms dibanding FINAL-02. HOT bertambah 561 dan 826 ms. Tahap create → plugins sudah lebih lambat 238 ms sebelum widget Dart dibangun, sedangkan registrasi plugin lebih cepat 63 ms. Create → runApp memburuk 214 ms dan create → raster 712 ms. Median tidak aditif. Sebagian keterlambatan terjadi sebelum frame Flutter dan sebagian sesudah konten dibangun. Belum ada bukti yang memisahkan efek beban host dari perubahan aplikasi pada metrik tersebut.
- Tap pada uji peluncuran terpisah dilakukan pada 8091 → 7751 ms dari perintah host. Kedua tangkapan berikutnya menampilkan detail cuaca. Sampel tunggal ini hanya membuktikan respons saat disentuh. Tidak dipakai untuk membatalkan hasil lima cold.
- Pada trace E, beranda diam tidak menampilkan build, dengan 18 paint dan 18 komposisi. Di A ada 6 build dan 29 paint. Ketika membuka Darurat, shell, Beranda dan Menu tidak tampak lagi di daftar build E. Total fase build saat kembali 206,9 → 95,0 ms. Layout kunjungan Menu meningkat 247,5 → 309,1 ms. Tabel frame utama tanpa instrumentasi berat menunjukkan P95 build navigasi pertama membaik 100,59 → 39,57 ms, tetapi pengulangan memburuk 19,16 → 30,69 ms. Keuntungan tidak merata.
- Gulir pertama memperlihatkan penurunan P95 raster 110,57 → 80,36 ms sekaligus kenaikan median 25,33 → 50,54 ms. Pada pengulangan P95 memburuk 35,19 → 66,90 ms. Jalur raster interaktif tetap menjadi hambatan. Kontak selama diam dan beranda ketika tidak digulir tidak mewakili biaya menggeser seluruh viewport.
- Kedua trace mencatat satu home dan satu news. Demikian pula tiap cold. Jumlah ImageInfo saat pengulangan E tetap 6 → 6. Ini konsisten dengan pemakaian ulang, tetapi tidak mengukur tiap decode native. Pada lintasan E kedua terdapat enam controller dan enam ticker tambahan dalam profil alokasi tanpa pemaksaan GC. Tidak ada frame latar di kedua lintasan. Tidak ada kesimpulan kebocoran dari hitungan VM ini.

### Mengapa perubahan ini dipertahankan

B memperlihatkan CPU kontur 17,88 → 11,13% dan raster P95 21,63 → 10,99 ms. Kontak tanpa kontur tidak menghasilkan frame. C memperlihatkan CPU cuaca 72,70 → 39,48%, raster P95 121,25 → 79,42 ms. Pada kandidat antara, CPU C sempat naik menjadi 87,23%, sehingga interval langit cerah pada perangkat lambat disesuaikan dan pengukuran diulang penuh. Pada pengujian empat detik semua efek, CPU membaik 43,68 → 31,14%, namun P95 raster memburuk 16,20 → 33,12 ms. Di D dengan dekorasi dihentikan hanya selama probe, build P95 56,00 → 15,18 ms disertai regresi raster P95 41,42 → 69,89 ms. Raster yang mahal tetap terlihat bahkan ketika kedua dekorasi berhenti. Data tidak mendukung penghapusan gerak. Variasi lintasan dan biaya layout, paint serta komposisi saat berpindah halaman masih perlu diteliti pada perangkat yang mendukung profile.

Semua pengukuran Android dilakukan pada emulator debug sdk_gphone64_x86_64 API 37 dengan Impeller OpenGL ES. Tidak tersedia perangkat fisik terotorisasi. Angka di sini tidak dapat dipakai untuk menyatakan performa release. Angka desimal pada tabel hasil ekspor memakai titik.

## Startup

| Versi | Cold ms | Median | HOT ms | Median | Tap / bukti detail ms |
| --- | --- | --- | --- | --- | --- |
| A | 6601, 6428, 6824, 6641, 6365 | 6601 | 600, 1186, 575, 663, 616 | 616 | 8091 / 10080 |
| E | 7634, 7442, 6624, 7768, 6856 | 7442 | 1074, 1421, 1217, 1177, 1155 | 1177 | 7751 / 10050 |

Estimasi request → proses memakai wm_activity_launch_time dikurangi durasi peluncuran, dipasangkan dengan am_proc_start paket dan waktu create. Kolom homeFrame adalah callback setelah build dengan data tersedia. Display mengacu ke callback Flutter UI Android, raster ke waitUntilFirstFrameRasterized. Beberapa interval tumpang tindih.

| Tahap startup | Awal median ms | Akhir median ms |
| --- | --- | --- |
| requestToProcStart | 105 | 69 |
| procToCreate | 807 | 878 |
| requestToCreate | 876 | 983 |
| create → plugins | 974 | 1212 |
| plugins → registered | 188 | 125 |
| registered → created | 141 | 116 |
| created → dart | 75 | 69 |
| dart → binding | 159 | 174 |
| binding → preferences | 51 | 52 |
| create → runApp | 1586 | 1800 |
| runApp → localDecision | 144 | 151 |
| localDecision → sessionRead | 1470 | 1535 |
| runApp → homeResponse | 1707 | 1730 |
| create → homeFrame | 3825 | 4003 |
| create → display | 5361 | 6074 |
| create → raster | 5380 | 6092 |

## Flutter.Frame

Median / P95 dalam ms. Elapsed lintas pipeline tidak sama dengan biaya build atau raster terpisah. Jumlah event dipengaruhi frekuensi animasi. Tanda – berarti tak ada sampel. A1 dan E1 adalah lintasan pertama, A2 dan E2 menggunakan proses dan tab yang telah dikunjungi.

| Versi | Skenario | n | Build | Raster | Elapsed | Build >16,67 | Raster >16,67 |
| --- | --- | --- | --- | --- | --- | --- | --- |
| A1 | home | 113 | 1.61 / 5.55 | 23.17 / 109.44 | 36.51 / 192.83 | 1 | 75 |
| A1 | scroll | 96 | 3.52 / 40.49 | 25.33 / 110.57 | 53.89 / 215.80 | 10 | 70 |
| A1 | nav | 69 | 6.07 / 100.59 | 27.97 / 123.89 | 53.81 / 232.15 | 8 | 58 |
| A1 | contacts | 17 | 2.41 / 5.76 | 6.10 / 15.53 | 15.13 / 31.59 | 0 | 0 |
| A1 | background | 0 | – | – | – | 0 | 0 |
| A2 | home | 124 | 1.65 / 4.79 | 9.37 / 31.53 | 18.28 / 40.98 | 0 | 36 |
| A2 | scroll | 161 | 3.04 / 9.04 | 26.68 / 35.19 | 51.81 / 70.39 | 1 | 134 |
| A2 | nav | 104 | 4.18 / 19.16 | 26.05 / 47.84 | 50.73 / 83.90 | 7 | 71 |
| A2 | contacts | 17 | 3.41 / 5.00 | 7.90 / 21.15 | 24.06 / 45.29 | 0 | 5 |
| A2 | background | 0 | – | – | – | 0 | 0 |
| E1 | home | 72 | 1.16 / 3.10 | 5.44 / 47.85 | 11.55 / 56.78 | 0 | 18 |
| E1 | scroll | 71 | 4.95 / 29.84 | 50.54 / 80.36 | 107.48 / 181.45 | 10 | 59 |
| E1 | nav | 61 | 5.67 / 39.57 | 44.47 / 71.14 | 94.54 / 158.28 | 6 | 48 |
| E1 | contacts | 16 | 2.22 / 6.46 | 8.94 / 24.41 | 18.58 / 59.75 | 0 | 2 |
| E1 | background | 0 | – | – | – | 0 | 0 |
| E2 | home | 80 | 1.14 / 3.15 | 15.10 / 51.26 | 22.51 / 60.22 | 0 | 37 |
| E2 | scroll | 93 | 4.09 / 12.85 | 48.98 / 66.90 | 100.59 / 119.57 | 0 | 92 |
| E2 | nav | 72 | 4.44 / 30.69 | 46.43 / 71.11 | 90.51 / 134.06 | 7 | 62 |
| E2 | contacts | 9 | 1.74 / 3.82 | 9.18 / 15.25 | 22.17 / 28.71 | 0 | 0 |
| E2 | background | 0 | – | – | – | 0 | 0 |

VM getAllocationProfile mencakup objek nonaktif dan yang belum dikoleksi. Jumlah objek bukan jumlah animasi aktif.

| Versi | CPU beranda / kontak / latar (%) | PSS awal / akhir MiB | Controller | Ticker |
| --- | --- | --- | --- | --- |
| A1 | 81.8 / 10.47 / 2.25 | 329.7 / 344.3 | 64 / 208 | 57 / 200 |
| A2 | 57.89 / 15.04 / 1.93 | 347.8 / 346.7 | 208 / 208 | 200 / 200 |
| E1 | 31.65 / 13.43 / 6.09 | 329.2 / 339.3 | 64 / 208 | 57 / 200 |
| E2 | 46.02 / 7.81 / 0.0 | 343.7 / 343.8 | 208 / 214 | 200 / 206 |

## Trace fase

Total ms per jendela terinstrumentasi, termasuk biaya perekaman VM. Nilai build, layout dan paint tidak dijumlahkan dengan subtree yang tumpang tindih. Kolom akhir menghitung kemunculan dalam ringkasan trace. Tanda – berarti tidak tampak pada data terpilih. Uji identitas widget memeriksa ulang hasil tersebut.

| Versi | Jendela | Build | Layout | Paint | Komposisi | App / Home / Menu |
| --- | --- | --- | --- | --- | --- | --- |
| A | home | 4.0 | 3.3 | 18.5 | 40.2 | – / – / – |
| A | menu | 290.5 | 247.5 | 126.1 | 13.5 | 1 / 1 / – |
| A | contacts | 374.6 | 180.9 | 119.7 | 18.6 | 1 / 1 / 1 |
| A | return | 206.9 | 14.5 | 230.1 | 34.4 | 1 / 1 / 1 |
| A | scroll | 143.0 | 208.8 | 92.9 | 31.0 | – / – / – |
| E | home | 0.0 | 0.7 | 7.1 | 18.8 | – / – / – |
| E | menu | 294.1 | 309.1 | 106.8 | 7.6 | – / – / 1 |
| E | contacts | 266.8 | 243.6 | 158.6 | 10.4 | – / – / – |
| E | return | 95.0 | 37.6 | 130.5 | 34.0 | – / 1 / – |
| E | scroll | 185.2 | 219.9 | 99.4 | 23.5 | – / – / – |

## Isolasi gerak

Probe VM hanya pada proses debug sintetis. Full 4 detik. B menghentikan pembaruan cuaca hanya dalam proses uji untuk mengukur kontur saja. navBoth menjalankan Menu ↔ Darurat dengan kontur, lalu D mengulangnya tanpa kontur dan tanpa cuaca yang memang di luar tab. Static mengamati kontak selama 4 detik setelah kontur dihentikan. Kembali ke beranda mengaktifkan cuaca untuk C dengan kontur tetap berhenti. Proses dimulai ulang setelah pengujian. Jendela berbeda, urutan dan fluktuasi host menyebabkan biaya tidak dapat dijumlahkan. Tidak ada flag atau endpoint pengujian baru di aplikasi.

| Versi | Isolasi | n | CPU % | Build | Raster |
| --- | --- | --- | --- | --- | --- |
| A | full | 84 | 43.68 | 1.73 / 5.66 | 4.82 / 16.20 |
| A | B-contours | 18 | 17.88 | 3.71 / 13.15 | 10.73 / 21.63 |
| A | navBoth | 72 | – | 4.99 / 69.64 | 23.70 / 39.02 |
| A | D-nav | 78 | – | 5.19 / 56.00 | 26.98 / 41.42 |
| A | static | 0 | 0.0 | – | – |
| A | C-weather | 75 | 72.7 | 1.49 / 4.04 | 21.19 / 121.25 |
| E | full | 55 | 31.14 | 1.44 / 3.65 | 5.99 / 33.12 |
| E | B-contours | 17 | 11.13 | 2.15 / 5.58 | 6.65 / 10.99 |
| E | navBoth | 50 | – | 6.17 / 17.58 | 43.61 / 78.43 |
| E | D-nav | 56 | – | 7.31 / 15.18 | 46.91 / 69.89 |
| E | static | 0 | 0.0 | – | – |
| E | C-weather | 53 | 39.48 | 1.40 / 2.67 | 13.94 / 79.42 |

## Chrome headless

HTML Blade terisolasi, semua request dicegat. Desktop 1440×900 dan seluler 390×844, satu lintasan berurutan per kombinasi. FCP, LCP, klik hingga dua rAF, durasi long task dan median / P95 interval rAF dalam ms. CLS tanpa satuan. Klik merupakan proksi, bukan INP. JS MiB adalah heap pada akhir lintasan. URL lokal, cache, GPU dan cold start Chrome membatasi generalisasi hasil.

| Versi | Halaman | Lebar | FCP / LCP | Elemen | Klik | Long tasks | rAF | CLS | Req | JS MiB |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| A | home | 1440 | 1760 / 1760 | IMG | 94 | 189 | 6.9 / 7.4 | 0 | 11 | 1.79 |
| A | home | 390 | 108 / 212 | H1 | 82 | 107 | 7 / 7.2 | 0 | 11 | 1.84 |
| A | stats | 1440 | 120 / 256 | H1 | 69.1 | 65 | 7 / 7.2 | 0 | 6 | 1.76 |
| A | stats | 390 | 104 / 156 | P | 60.6 | 63 | 6.9 / 7.2 | 0 | 6 | 1.8 |
| A | guide | 1440 | 120 / 196 | LI | 62.5 | 66 | 6.9 / 7.2 | 0 | 6 | 1.78 |
| A | guide | 390 | 104 / 168 | LI | 63.6 | 65 | 6.9 / 7.1 | 0 | 6 | 1.83 |
| E | home | 1440 | 1740 / 1740 | IMG | 25.2 | 180 | 6.9 / 7.3 | 0 | 11 | 1.8 |
| E | home | 390 | 84 / 196 | H1 | 26.7 | 111 | 6.9 / 7.1 | 0 | 11 | 1.84 |
| E | stats | 1440 | 80 / 200 | H1 | 25.4 | 66 | 6.9 / 7.2 | 0 | 6 | 1.76 |
| E | stats | 390 | 88 / 164 | P | 25.6 | 77 | 7 / 7.3 | 0 | 6 | 1.8 |
| E | guide | 1440 | 84 / 152 | LI | 26.3 | 68 | 6.9 / 7.1 | 0 | 6 | 1.78 |
| E | guide | 390 | 80 / 144 | LI | 27.5 | 62 | 6.9 / 7.1 | 0 | 6 | 1.83 |

Waktu Task / Script / Layout / RecalcStyle dalam ms. Muat sampai font siap + 1,7 detik. Diam 1,45 detik dengan loop rAF seperti MOTION-05. Tema + gulir termasuk perpindahan tema dan gulir hingga akhir.

| Versi | Halaman | Lebar | Muat | Diam dengan probe | Tema + gulir |
| --- | --- | --- | --- | --- | --- |
| A | home | 1440 | 383.2 / 24.2 / 171.8 / 36.7 | 201.8 / 8.4 / 0 / 66.3 | 568.2 / 17.4 / 3.6 / 198.0 |
| A | home | 390 | 356.6 / 20.8 / 102.8 / 71.5 | 199.7 / 8.3 / 0 / 62.5 | 657.9 / 26.1 / 12.5 / 200.8 |
| A | stats | 1440 | 293.3 / 27.6 / 74.8 / 53.7 | 147.7 / 7.3 / 0 / 43.9 | 468.3 / 18.7 / 1.4 / 164.9 |
| A | stats | 390 | 303.9 / 27.8 / 70.5 / 53.8 | 159.2 / 7.5 / 0 / 46.4 | 601.0 / 24.6 / 3.2 / 195.6 |
| A | guide | 1440 | 310.0 / 26.0 / 77.3 / 59.8 | 171.7 / 9.8 / 0 / 50.6 | 525.3 / 22.1 / 1.5 / 174.0 |
| A | guide | 390 | 282.9 / 23.6 / 69.9 / 52.0 | 156.3 / 8.1 / 0 / 46.8 | 612.3 / 25.8 / 4.3 / 211.6 |
| E | home | 1440 | 995.4 / 23.6 / 162.7 / 35.9 | 142.8 / 6.3 / 0 / 45.6 | 298.5 / 10.9 / 1.4 / 97.5 |
| E | home | 390 | 357.9 / 24.1 / 105.7 / 71.9 | 152.7 / 6.1 / 0 / 47.9 | 407.6 / 17.4 / 7.2 / 119.8 |
| E | stats | 1440 | 289.4 / 28.6 / 75.0 / 51.6 | 120.7 / 6.6 / 0 / 35.8 | 243.2 / 10.3 / 0.9 / 76.6 |
| E | stats | 390 | 310.7 / 32.4 / 83.3 / 52.2 | 119.0 / 6.2 / 0 / 34.3 | 283.2 / 12.8 / 1.6 / 90.7 |
| E | guide | 1440 | 289.0 / 26.1 / 75.2 / 54.8 | 121.7 / 6.4 / 0 / 36.3 | 249.8 / 11.4 / 0.8 / 81.7 |
| E | guide | 390 | 270.4 / 24.5 / 64.8 / 50.1 | 122.0 / 6.2 / 0 / 35.6 | 312.1 / 13.8 / 1.8 / 101.5 |

### Kontrol tanpa loop rAF

Desktop 1440. TaskDuration dalam ms selama 1,08 detik per konfigurasi, memakai CDP tanpa polling rAF. Semua → hanya dua lapisan kontur → hanya efek lain → semua dijeda → semua berjalan lagi. Empat klik tema sesudah pemulihan, median latensi proksi dan waktu RecalcStyle per jendela 550 ms. TaskDuration tidak mengukur seluruh GPU. Bandingkan A dengan E pada metode sama.

| Versi | Halaman | Semua | Kontur | Lainnya | Statis | Semua ulang | Klik median | Style median |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| A | stats | 7.1 | 4.45 | 12.29 | 0.48 | 4.19 | 37.3 | 62.26 |
| A | guide | 6.34 | 4.28 | 9.1 | 0.6 | 4.01 | 39.25 | 70.44 |
| A | home | 22.44 | 4.39 | 105.2 | 0.39 | 132.14 | 36.65 | 72.88 |
| E | stats | 6.43 | 3.49 | 8.82 | 0.38 | 3.21 | 15.55 | 26.6 |
| E | guide | 5.84 | 3.16 | 6.59 | 0.2 | 2.94 | 18.95 | 30.63 |
| E | home | 11.55 | 3.16 | 5.04 | 0.22 | 3.05 | 22.25 | 36.49 |

## Dua lintasan digabung

Distribusi dihitung ulang per frame dengan menggabungkan dua lintasan. Proporsi dinyatakan atas event yang terekam, bukan seluruh vsync. Penurunan jumlah frame dekoratif tidak menjamin kelancaran saat berinteraksi.

| Skenario | Fase | A median / P95 ms | A >16,67 | E median / P95 ms | E >16,67 |
| --- | --- | --- | --- | --- | --- |
| home | build | 1.62 / 5.24 | 1/237 (0,4%) | 1.15 / 3.15 | 0/152 (0,0%) |
| home | raster | 14.94 / 80.43 | 111/237 (46,8%) | 9.67 / 51.26 | 55/152 (36,2%) |
| scroll | build | 3.13 / 15.44 | 11/257 (4,3%) | 4.55 / 24.54 | 10/164 (6,1%) |
| scroll | raster | 26.60 / 47.37 | 204/257 (79,4%) | 49.71 / 73.04 | 151/164 (92,1%) |
| nav | build | 4.66 / 51.68 | 15/173 (8,7%) | 5.05 / 32.83 | 13/133 (9,8%) |
| nav | raster | 26.53 / 66.82 | 129/173 (74,6%) | 45.18 / 71.14 | 110/133 (82,7%) |
| contacts | build | 2.74 / 5.00 | 0/34 (0,0%) | 2.07 / 5.44 | 0/25 (0,0%) |
| contacts | raster | 6.64 / 20.48 | 5/34 (14,7%) | 9.18 / 18.81 | 2/25 (8,0%) |

CPU beranda A 81,8 / 57,89% dan E 31,65 / 46,02%. Kontak A 10,47 / 15,04% dan E 13,43 / 7,81%. Pengulangan HOT setelah start terpisah, dengan PID sama untuk kelima pengaktifan, mencatat 1167 / 1322 / 1182 / 1125 / 1194 ms (median 1182 ms). Jumlah tidak terklasifikasi 0. Sampel ini tidak dicampur dengan lima HOT utama.

PSS sesudah pengulangan HOT dan setiap siklus Menu → Darurat → Beranda dalam MiB masing-masing 311,3 / 318,7 / 321,0 / 325,4 / 327,8 / 327,3. PSS meliputi cache dan heap VM. Lima siklus tidak cukup untuk membuktikan stabilitas jangka panjang atau untuk menetapkan kebocoran.

## Cakupan bukti

Paket memuat 24 pasangan JPEG dalam screens, rekaman dalam recordings dan data mentah terpilih dalam metrics. Gambar Android 4 adalah cold kelima, scroll adalah posisi setelah empat geseran, interactive menunjukkan hasil tap pertama dan emergency adalah tab kontak. Rekaman awal dan cuplikan gelap, penanda, serta cuaca pembanding berasal dari MOTION-05. Berkas A lainnya diambil ulang sebelum perubahan. Foto emulator berukuran 540 × 1200 dari tampilan 1080 × 2400. Operasi JPEG serta fase animasi memengaruhi perbandingan. meanAbsoluteRGB adalah rata-rata selisih absolut kanal. over24pct adalah persentase piksel yang luminansi gambar selisihnya melampaui 24.

Pemeriksaan langsung Android mencakup beranda, Menu, Darurat termasuk tap di bagian atas lingkaran, detail cuaca, kembali, gulir, tema dan kembali dari latar. Pengujian web mencakup bagian atas, tengah dan bawah halaman, mode terang dan gelap, desktop dan lebar ponsel, statistik, kontur, cuaca, peta, tooltip, keyboard, sentuhan, data tidak tersedia dan reduced motion. Pengujian ini tidak mencakup seluruh interaksi pengguna masuk pada perangkat atau layanan eksternal. Pemeriksaan onboarding, keluarga, notifikasi dan alur laporan pada fase ini mengandalkan regresi otomatis. Tidak ada pengiriman laporan, panggilan darurat atau perubahan pengaturan sistem.
