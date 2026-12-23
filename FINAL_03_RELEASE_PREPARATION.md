# FINAL-03 · Persiapan rilis

**Belum siap rilis produksi.** APK utama dipulihkan ke build debug standar lib/main.dart pada com.example.siaga_now_mobile dengan SIAGANOW_API_URL=http://10.0.2.2:8000/api. SHA-256 sebelum uji, sesudah pemasangan ulang dan hasil pembacaan base.apk cocok.

`ff52af0ae0c9c0769c1027246599227c0256ba0ec2784c19e9603d51a003c4ae`

1. Tinjau migration dan API report-notifications dengan pemilik data. Sebelum rollout yang disetujui, uji mesin target, indeks, FK cascade, konflik transaksi, backup dan restore. Tidak ada backfill. Tanpa tabel, perubahan status lama tetap berfungsi dan endpoint baru memberi 503. Rollback tabel akan menghilangkan riwayat notifikasi itu.
2. Gunakan konfigurasi staging tersendiri, HTTPS, kunci fingerprint yang tersimpan dan strategi rotasi. Ketiadaan kunci menghasilkan 503 dalam uji ini. Periksa aturan jaringan dan signing release tanpa menggunakan kredensial debug.
3. Ulangi penonaktifan akun, batas lintas akun, retry upload dan verifikasi pemilik, termasuk dua request paralel dan peluncuran ulang proses pada perangkat khusus. Pastikan log, notifikasi dan tangkapan tidak membocorkan identitas.
4. Validasi pemberian izin layanan luar, sumber geografi, retensi gambar, kontrak provider, worker dan kuota sebelum menjalankan staging. Pisahkan penerimaan FCM dari pengiriman perangkat. Gunakan checklist FINAL-04 untuk pengukuran fisik.

Tidak ada commit, push, signing baru, perubahan port utama, deployment atau migrasi aktif.
