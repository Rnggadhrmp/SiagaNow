# MOTION-05 · 17 Desember 2026

## A · Baseline

Kedua repositori main memiliki perubahan awal yang dipertahankan. Pengukuran sebelum perubahan memakai APK FINAL-02 dengan SHA terverifikasi, emulator-5554 API 37 dan rute debug /review/weather. Median lima cold 5.989 ms dan lima HOT 382 ms. CDP Chrome headless pada HTML Blade sintetis dan aset saat ini mencakup home, stats serta guide di 1440×900 dan 390×844. Tidak ada pengujian berat bersamaan. Detail menunggu pengukuran sesudah.

Rencana Android menyentuh lib/main.dart, lib/widgets/siaganow_page_background.dart, lib/widgets/motion/weather_art.dart, lib/widgets/motion/data_motion.dart, lib/screens/shelter_map_widgets.dart dan tes. Rencana web menyentuh resources/views/welcome.blade.php, resources/views/partials/dashboard-home.blade.php, public/css/siaganow-design.css, resources/css/motion.css, resources/js/app.js dan tes. Tidak mengubah admin, backend atau kontrak.

## B, E, F, H · Android

Kontur bergeser 12,8 dp dalam siklus 32 detik. Lapisan statis dipisahkan dengan RepaintBoundary. Tab ke-3 tetap membuka kontak, dengan lingkaran 56 dp di dalam area sentuh dan ring 3 dp. Animasi cuaca memakai sampel raster terbatas untuk menyesuaikan frekuensi gambar dekoratif saat berat. Ukuran decode pratinjau shelter dibatasi dan angka hanya diperbarui jika bilangan tampil berubah. Verifikasi berjalan.

## B, C, D, G, H · Web warga

Kontur SVG memakai siklus 32 dan 38 detik. Filter blur bernilai nol dan pemuatan Leaflet tanpa target di beranda dilepas. Marker mengikuti titik pada PNG asli, dibatasi pada skenario Sumatera Barat. Tidak ditemukan poligon berproyeksi untuk gambar tersebut. Warna penanda dan label berubah saat dipilih. Angka berbagi satu jadwal frame. Pengungkapan cincin hanya pada skenario. Pengujian mencakup fallback tanpa data dan data latihan. Panel admin tidak diubah. Android lulus 42 tes terarah setelah perbaikan getter koordinat dalam tes.

## I · Pengukuran antara dan koreksi

Pengujian pertama lulus 375 Flutter, 57 Node, 11 Laravel dan 21 asersi ekspor, analisis bersih. APK debug antara dipasang in-place dengan hash cocok. Pada varian sumber pertama, CPU proses beranda turun tetapi kontak diam memakai 20,5% satu inti karena kontur. Interval kontur disesuaikan ke 250 ms dengan langkah kurang dari satu piksel fisik di emulator dan periode tetap 32 detik. Chrome sentuh pada reduced motion mengalihkan klik marker ke gambar karena reset transform hover global. Posisi tombol kini ditentukan langsung oleh top/left. Isolasi dua grup awan kecil diuji untuk mengurangi layout saat cuaca terlihat. Pengujian dan pengukuran akhir menyusul.

## I · Regresi dan instalasi akhir

Build Vite berhasil, 58 tes Node dan 11 tes Laravel (331 asersi) lulus. Ekspor Blade terisolasi lulus 21 asersi. Chrome memeriksa 16 halaman × 2 lebar × 2 tema dalam mode gerak terbatas. Semua 64 kondisi tanpa overflow dokumen, gambar rusak atau error JavaScript. Empat peringatan ukuran internal di beranda terkait label yang melewati tombol 44 px dan tooltip absolut yang masuk dari kanan. Tooltip terpilih tetap dalam kartu saat diukur pada 320, 390 dan 1440 px. Delapan skenario terarah lulus termasuk penutupan lewat Escape, sentuhan kedua, tanpa cakupan, animasi satu kali dan teks akhir.

Analisis Flutter akhir bersih. Pada pengulangan suite, satu tes isolasi foto gagal saat kembali ke akun sintetis A. Seluruh 8 tes foto lulus saat diulang sendiri. Tidak mengubah logika akun. APK debug utama dari lib/main.dart dipasang dengan install -r, SHA-256 terpasang cocok 64bef7dbcdbab9d62267b113c1e8465c305bf3d300294d0c7815c42a2c8954d4. Pengukuran akhir dipisahkan dari tes dan perekaman.

## I · Profil kedua dan verifikasi perangkat

Tombol berhasil membuka kontak saat disentuh 5 piksel fisik dari puncak merah di mode gestur dan tiga tombol. Tema gelap, detail cuaca dan tombol kembali diverifikasi. Mode gestur dipulihkan, ketiga skala tetap 1×. Rekaman pertama dapat diputar. Revisi kedua menghasilkan median cold 5920 ms, HOT 615 ms (ulang 597 ms), raster beranda 6,90 ms, scroll 18,66 ms dan navigasi 20,10 ms. PSS 315,1 hingga 334,0 MiB dalam lima putaran. Beban beranda turun tetapi P95 masih tinggi. Uji berikutnya membatasi raster kontur bersama ke sisi 1440 piksel, dengan tint dinamis selama pergantian tema. Pada web, percobaan lapisan SVG di Chrome mengurangi hitungan layout diam dari 17 dan 18 menjadi 0 di kedua lebar. Perubahan lanjutan juga menyentuh resources/views/partials/weather-symbol.blade.php.

## I · Cache dan lapisan cuaca

Cache akhir menyimpan satu raster saat warna tema stabil, dibatasi 1,5× dan sisi terpanjang 1440 px. Perubahan ukuran atau tema membuang raster lama. Saat tema bertransisi, painter memakai path lama dan tint per frame. Tekanan memori membebaskan cache. Teks, gambar konten dan aksi sentuh tidak ikut diraster. APK debug terbarui in-place dengan hash cocok 6640c79fb2b507bb3ba276dfaa0cb07198755659b8776bfa1fd4c9ea60e43214. Analisis bersih dan 42 tes terarah lulus.

Di web, dua permukaan SVG kecil membawa jalur awan yang sama. Kilau badai ikut bergerak bersama awan depan. Hujan, matahari, malam dan kondisi tidak diketahui mempertahankan maknanya. Build Vite, tes Node, Laravel dan delapan skenario Chrome lulus kembali. Dua belas pengujian ikon di 390 px mencakup waktu tidak valid serta uji perangkat terbatas (hujan lebat 10 menjadi 7 garis). Perubahan ini menggantikan percobaan will-change pada grup SVG.

## Berkas dan cakupan

| Area | Berkas |
| --- | --- |
| Tampilan web | resources/views/welcome.blade.php, resources/views/partials/dashboard-home.blade.php, resources/views/partials/site-navbar.blade.php, resources/views/partials/weather-symbol.blade.php |
| Interaksi dan gaya | resources/js/app.js, resources/css/motion.css, public/css/siaganow-design.css |
| Tes web | tests/Feature/ResidentTrainingTest.php, tests/browser/resident-motion.test.cjs |
| Aplikasi | lib/main.dart, lib/widgets/siaganow_page_background.dart, lib/widgets/motion/weather_art.dart, lib/widgets/motion/data_motion.dart, lib/screens/shelter_map_widgets.dart |
| Tes aplikasi | test/dynamic_motion_test.dart, test/feature_lifecycle_layout_test.dart |
| Catatan web | MOTION_05_PROGRESS.md, MOTION_05_PERFORMANCE.md, CODEX_PROGRESS.md, IMPLEMENTATION_STATUS.md, IMPLEMENTATION_PROGRESS.md |
| Catatan aplikasi | CODEX_PROGRESS.md, STATUS_IMPLEMENTASI.md, IMPLEMENTATION_PROGRESS.md |

- Penanda memakai koordinat relatif pada ilustrasi 308×138 yang sudah disetujui. Tidak ada pemetaan geospasial per piksel atau vektor provinsi lokal yang cocok. Tooltip skenario mengambil angka periode, kejadian, kecamatan dan jumlah terdampak per kejadian dari data yang sama. Tanpa dukungan data, marker tidak tampil. Android hanya memiliki keterangan wilayah pada bagian serupa.
- Cincin skenario 600 ms dan dua angka beranda serta tiga angka statistik dianimasikan saat pertama terlihat di web. Label aksesibilitas tetap menunjukkan nilai akhir. Android memperbarui teks statistik hanya jika bilangan tampilan berubah. Indikator penyelesaian menggunakan transisi yang sudah ada. Tidak ditemukan grafik batang, garis, pie atau filter grafik pada halaman warga yang memerlukan perlakuan tambahan. Ukuran darurat langsung tidak diinterpolasi.
- Cuaca Android menyampel 60 frame saat aktif. Bila setidaknya 15 raster melampaui 14 ms, pembaruan dekoratif memakai 33 ms untuk hujan dan 50 ms untuk kondisi lain. Ambang ini merupakan keputusan implementasi lokal. Interaksi langsung mempertahankan waktunya. Latar berhenti saat tersembunyi, tidak aktif atau pengurangan gerak dipilih.
- Navigasi tetap Beranda, Peta, Darurat, Keluarga, Menu. Di dalam SafeArea, lingkaran merah #DC2626 berukuran 56 dp dengan ikon putih 27 dp, ring 3 dp, elevasi lembut, area bar naik 10 dp, skala tekan 0,94 dan durasi 150 ms. Kontak terpilih memakai #B91C1C. Widget diuji pada lebar 320, 360, 412 dp termasuk teks 1,5× dan inset bawah 24/48 dp. Semantik diuji melalui widget. TalkBack langsung tidak dijalankan.
- Autentikasi, izin, data tersimpan, onboarding, tagline, tab peta dan kontrak API tetap. Penelusuran startup mock menunjukkan home dan news masing-masing satu kali per cold. Tidak menambah cache data privat, mesin peta atau dependensi. Tidak menguji layanan aktif. Tidak ada uninstall, hapus data, aplikasi kedua, server permanen, perubahan signing, commit, push atau reset Git.

## I · Pengukuran akhir

Lima cold dan lima HOT serta uji tambahan lima HOT dan lima siklus tab telah selesai. Penurunan biaya beranda saat diam terukur pada kedua platform. Startup debug, scroll, perpindahan tab, LCP dan klik tema tidak membaik secara konsisten. Hasil rinci termasuk revisi antara, anggaran per frame, batasan dan metrik mentah dicatat dalam MOTION_05_PERFORMANCE.md dan direktori metrics pada paket bukti. Pengukuran dilakukan sebelum merekam ulang antarmuka.

## I · Pemeriksaan UI terakhir

- Chrome memeriksa beranda, peta, risiko, pelaporan, riwayat, profil, daftar dan detail notifikasi, berita, artikel, banjir, longsor, statistik, panduan, masuk dan daftar pada 1440 dan 390 px, tema terang dan gelap. Hasil ulang 64 kondisi konsisten dengan pemeriksaan sebelumnya. Tile eksternal menggunakan placeholder lokal. Pengamatan visual halaman penuh mencakup bagian atas, tengah dan bawah beranda. Cakupan khusus 320 px diuji pada beranda dan marker.
- Emulator 1080×2400, 420 dpi. Sentuhan di y=2137 (gestur) dan y=2074 (tiga tombol) mengenai area merah di atas permukaan navbar dan membuka Kontak Darurat. Aksi telepon tidak dijalankan. Detail Cuaca → Back kembali ke Beranda. Tombol dan teks terlihat pada kedua tema. Gestur dipulihkan dan ketiga skala animasi diverifikasi 1×. SHA-256 lokal serta terpasang tetap cocok setelah pengujian.

## Bukti runtime

| Rekaman | Durasi | Cakupan |
| --- | --- | --- |
| android-navigation.mp4 | 20,92 dtk | Gestur, tekan bagian atas Darurat, kontak, Menu, Beranda, cuaca cerah, tema terang/gelap dan gulir |
| web-cuaca-kontur.webm | 14,88 dtk | Hujan lebat pada fixture, gerak kontur dan tema |
| web-cakupan.webm | 8,93 dtk | Reveal ilustrasi, hover, fokus, pemilihan dan Escape |
| web-sentuh.webm | 8,38 dtk | Gulir lewat cincin skenario dan penghitung, buka/tutup rincian melalui sentuhan |
| web-statistik.webm | 6,88 dtk | Masuk halaman statistik, angka, tema dan gulir |

Rekaman diputar kembali di Chrome dan frame sampel diperiksa. Resolusi rekaman Android 540×1200, Chrome desktop 1160×900 dan Chrome sentuh 390×844. Durasi lebih pendek dari siklus penuh kontur. Gerak sangat halus dan kompresi dapat mengurangi kejelasan garis. Uji widget dan transform DOM melengkapi pemeriksaan visual. Angka berasal dari fixture terisolasi. Tidak ada data lapangan yang diklaim. Folder screens memuat perbandingan before/final dan kondisi tambahan. Folder metrics memuat hasil mentah dan qa memuat ringkasan regresi. Lihat commands.md untuk percobaan dan koreksi.

## Hasil · 17 Desember 2026

**COMPLETE untuk implementasi, instalasi, QA terisolasi dan rekaman. PARTIAL untuk kelancaran 60 Hz dan percepatan menyeluruh.** Flutter analyze bersih. Pengulangan suite lengkap dengan dua worker lulus 375 tes, termasuk tes isolasi foto. Kegagalan sebelumnya tetap dicatat. Flutter menampilkan peringatan kebijakan tile OpenStreetMap dari flutter_map. Tidak ada perubahan pada konfigurasi penyedia tile. Hasil web akhir mencakup 58 tes Node, 11 tes Laravel dan 331 asersi, satu ekspor fixture dengan 21 asersi, 64 kondisi layout, delapan skenario interaksi dan 12 skenario cuaca. Semua lulus dengan catatan ukuran internal peta di atas. Target performa belum tercapai secara merata. Bukti lokal SIAGANOW_MOTION_05_PERFORMANCE_REVIEW.zip tidak memuat APK, kredensial atau database.
