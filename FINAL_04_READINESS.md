# FINAL-04 · Kesiapan per 18 Desember 2026

**Siap masuk validasi perangkat fisik dan staging terisolasi. Rilis produksi belum disetujui.** Pekerjaan FINAL-03B menggunakan build debug, kredensial uji dan media sintetis. Ada satu paket Android com.example.siaga_now_mobile pada emulator-5554. Backend utama tetap pada port 8000.

## Urutan yang disarankan

1. Gunakan FINAL_04_PHYSICAL_DEVICE_CHECKLIST.md. Konfirmasikan perangkat sasaran dan lingkungan staging terpisah. Verifikasi rencana migrasi, pemulihan media, GD dan izin storage sebelum uji tulis. Jangan memakai data aktif.
2. Ulangi percobaan unggah foto, putus koneksi saat pemeriksaan sesi, restart dengan penyimpanan aman asli, perpindahan akun, pemulihan kunci laporan dan perpindahan kepemilikan serentak. Periksa koneksi pulih setelah mode luring. Pastikan grup tak lagi dapat diakses sesudah keluar.
3. Ukur frame build dan raster P50/P95, jank, memori, suhu serta waktu cold/hot pada perangkat nyata. Bandingkan skenario identik untuk Beranda, cuaca, perpindahan tab, peta dan denyut Darurat dalam dua tema serta pengurangan gerak. Simpan jejak sebelum memutuskan optimasi.
4. Verifikasi sumber resmi shelter dan kebencanaan, provider rute, penerimaan push bila diaktifkan, serta konfigurasi signing dan HTTPS pada tahap rilis tersendiri. Jangan menandai simulasi sebagai data resmi.

## Kriteria keluar

Catat perangkat dan versi, hasil akses lintas pengguna, bukti rollback mesin target, jejak kinerja dan keputusan pemilik produk untuk hambatan AUD-109. Pertahankan status PARTIAL sampai bukti yang dibutuhkan tersedia. Tidak membuat aplikasi atau server permanen tambahan.
