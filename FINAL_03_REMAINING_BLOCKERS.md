# FINAL-03 · Batas yang tersisa

## Celah produk dan kontrak

- Profil web dan API menampilkan data akun, sementara foto Android disimpan lokal per akun. Belum terdapat kontrak penyuntingan dan media avatar lintas perangkat. Diperlukan keputusan mengenai perubahan identitas, validasi, hak baca, penghapusan dan retensi berkas. Tidak menambahkan route unggah publik.
- Grup keluarga belum mempunyai penyimpanan titik temu atau alur keluar oleh anggota. DELETE anggota adalah hak pemilik. Pengujian memastikan anggota tidak bisa memakai jalur pemilik. Perlu aturan transfer kepemilikan, pencabutan akses dan ruang lingkup lokasi.
- Rekaman shelter admin menyediakan kapasitas dan status, tanpa feed okupansi/fasilitas. Skenario tidak menjadi pengganti data riil. Zona, shelter dan tanda verifikasi di fixture adalah buatan untuk menguji filter. Skor risiko menunggu metode dan data yang disetujui.
- Notifikasi laporan disimpan lokal di backend dan API tersedia setelah migrasi. Pusat notifikasi yang ada khusus peringatan banjir. Butuh desain kontrak tampilan dan keputusan penggabungan jumlah belum dibaca sebelum memperluas kedua klien. Tidak ada notifikasi push baru.
- Pengujian offline mencakup edukasi, token selama gangguan serta cache cuaca server. Ketersediaan prakiraan setelah cold start tanpa jaringan tidak dibuktikan. Tidak ada hasil uji restart dengan kredensial pengguna yang tersimpan.

## Otorisasi terpisah

Database pengguna tidak dibuka. Migrasi baru, rehearsal mesin target beserta backup/restore, staging HTTPS dan concurrency, konfigurasi kredensial HMAC persisten, pengiriman FCM, provider cuaca, berita, geocoder dan routing, kebijakan foto AI, kamera dan kalibrasi, perangkat fisik serta signing rilis tetap terpisah. Hindari menjalankan migration pada database aktif sebelum target dan operasi disetujui secara spesifik. Tidak ada klaim kesiapan operasional atau akurasi keselamatan.

## Konteks performa

MOTION-05B menggabungkan dua lintasan debug. P95 build navigasi turun 51,68 → 32,83 ms tetapi raster navigasi naik 66,82 → 71,14 ms dan raster gulir naik 47,37 → 73,04 ms. Proporsi raster gulir di atas 16,67 ms naik 79,4% → 92,1%. Trace sebelumnya memperlihatkan waktu build dan layout gulir naik 143,0 → 185,2 dan 208,8 → 219,9 ms. Pada D dengan kedua dekorasi dihentikan sementara raster navigasi juga naik 41,42 → 69,89 ms. Ini mempersempit investigasi ke biaya saat isi layar berubah, layout, komposisi dan lingkungan GPU emulator. Pengukuran itu tidak memisahkan biaya GPU host dari perubahan aplikasi. Tidak ada dasar menyimpulkan cuaca satu-satunya penyebab atau mengubah gerak lagi. Tidak ada angka performa baru dari rekaman FINAL-03.
