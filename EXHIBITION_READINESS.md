# SiagaNow · Panduan pameran FINAL-01

**Keputusan 17 Desember 2026 — layak bersyarat untuk demonstrasi terisolasi, belum layak untuk operasi keselamatan publik.** Gunakan aplikasi yang telah terbuka dan galeri sebagai cadangan. Untuk demo dengan dua pengguna yang berbicara ke server Android sungguhan, tahap ini belum memberikan izin atau bukti kesiapan.

## Sebelum pengunjung datang

- [ ] Ekstrak ZIP. Buka GALERI.html secara lokal. Pastikan galeri tampil dengan koneksi dimatikan di komputer presentasi. Tidak ada form aktif atau koneksi ke layanan pada galeri.
- [ ] Siapkan minimal dua menit untuk membuka emulator. Pastikan SDK API 37, paket com.example.siaga_now_mobile, build debug yang sesuai dan tiga skala animasi tetap 1×. Jangan menghapus aplikasi, membersihkan data atau menampilkan informasi akun asli.
- [ ] Untuk sesi demo khusus, setelah memastikan tidak ada pekerjaan pengguna terbuka, gunakan hanya rute review yang tersedia di build debug. Perintah berikut menghentikan proses sebelumnya dan membuka data sintetis di memori. Jangan membuka ikon normal sebagai jalan pintas jika isolasi gagal.

```powershell
$adb = "$env:LOCALAPPDATA/Android/Sdk/platform-tools/adb.exe"
& $adb -s emulator-5554 shell am start -S -W -n com.example.siaga_now_mobile/.MainActivity --es route /review/weather
```

- [ ] Pastikan label Skenario SiagaNow muncul. Bila ADB melaporkan timeout, tunggu tampilan dan cek label sebelum melanjutkan. Bila tampilan tetap kosong, muncul akun nyata, status ANR atau label tidak sesuai, beralih ke galeri. Jangan mencoba ulang berkali-kali di depan pengunjung.
- [ ] Gunakan galeri untuk demografi fiktif, web dan admin bila lingkungan demo khusus belum disediakan. File checksum pelatihan cocok saat diperiksa. Aktivasi mode demo di server utama tidak diperiksa. Tidak ada akun siap pakai atau kredensial dalam paket.
- [ ] Jangan membuka tautan luar, telepon, WhatsApp, pemilih media pribadi, GPS, pengiriman laporan, fungsi simulasi peringatan atau webcam produksi. Jangan menyalakan worker untuk menjalankan presentasi.

## Ketersediaan

| Materi | Bukti lokal dan penggunaan yang tepat |
|---|---|
| Warga dan admin | Dua pendaftar sintetis serta petugas admin hanya selama tes SQLite. Akun tidak dipertahankan. Tidak ada pemeriksaan akses akun aktif. |
| Keluarga | JSON latihan memuat empat anggota. Grup, penambahan dan penerimaan undangan diuji sebagai dua pengguna terpisah lewat bridge. |
| Laporan | Empat contoh pemilik dan bukti riwayat. Satu transaksi baru uji memeriksa status, admin, audit dan akun kedua. |
| Berita dan notifikasi | Enam berita Kabar Warga dan enam contoh notifikasi pelatihan. Gunakan bukti tes transaksi untuk konfirmasi baca dan publikasi. |
| Cuaca dan monitoring | Empat wilayah cuaca, empat pemantauan, empat peringatan dan empat contoh risiko memakai waktu skenario. Data tidak menunjukkan keadaan saat ini. |
| Shelter dan statistik | Enam shelter dan 20 kejadian latihan. Informasi tanpa verifikasi tetap dilabeli. |
| Kesiapsiagaan | Enam kontak contoh, enam butir checklist, delapan butir tas, panduan lokal serta ilustrasi. Jangan membaca nomor contoh sebagai nomor resmi. |
| AI | Hanya alur administratif, uji simulasi dan keadaan belum tersedia. Tidak ada bobot terverifikasi, kamera terkalibrasi atau endpoint foto yang disetujui. Jangan menjanjikan akurasi atau inferensi hidup. |

## Alur presentasi lima menit

1. Jelaskan label simulasi dan cakupan Sumatera Barat. Perlihatkan Beranda di Android yang sudah terbuka, ubah tema, buka cuaca, lalu kembali.
2. Perlihatkan galeri ilustrasi banjir, panduan dan checklist. Gunakan tangkapan peta shelter. Bedakan kapasitas contoh, lokasi terverifikasi dan rute luar.
3. Tunjukkan validasi laporan, tanda terima sintetis lalu riwayat. Jelaskan perubahan submitted → under_review → verified dan pemisahan alasan internal.
4. Perlihatkan notifikasi, skenario keluarga dan hasil uji di FINAL_INTEGRATION_REPORT.md. Status diperbarui dengan memuat ulang. Tidak ada push atau kontak sungguhan.
5. Tunjukkan panel admin dari galeri. Jelaskan penolakan observasi dan batas AI. Akhiri dengan daftar ketergantungan tersisa.

## Ketergantungan dan keputusan

- Website memerlukan server dan sesi untuk fitur privat. Ilustrasi dan pustaka Leaflet lokal tidak menjadikan seluruh website tersedia luring. Internet diperlukan untuk ubin peta, geocoding, penyedia cuaca, RSS dan situs resmi. Navigasi eksternal membutuhkan aplikasi atau browser yang sesuai.
- FCM memerlukan proyek, kredensial server terpisah, izin dan verifikasi penerimaan perangkat. AI memerlukan otorisasi, model, kalibrasi serta kebijakan privasi media. Jangan mengaktifkannya dalam demo ini.
- Rilis memerlukan signing yang benar, HTTPS, verifikasi cookie, uji perangkat fisik dan lingkungan staging dengan database sekali pakai berizin. Jadwalkan pengujian migrasi, pemulihan, worker dan operasi bersamaan sebelum menyebut siap produksi. Lihat 35 item terbuka dalam FINAL_AUD109_RECONCILIATION.md.
