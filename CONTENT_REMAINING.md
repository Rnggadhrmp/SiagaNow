# CONTENT-01 · Batas dan pemulihan

Tidak ada penghambat untuk menjalankan latihan lokal. Data latihan bersifat fiktif. Satu profil disediakan, tanpa kredensial. Sesi web dan proses Android terpisah. Riwayat, centang, tanda baca dan kabar baru tidak disinkronkan antarperangkat. Uji keluarga beberapa akun memakai pengguna buatan PHPUnit dan SQLite dalam memori.

- Tidak ada koordinat GPS, rute selain contoh S1, tautan berita luar, nomor telepon, bacaan air M2 atau kabar terakhir U04. Foto S4–S6 tidak disediakan. Tidak dibuat pengganti. Angka terdampak dapat menghitung orang yang sama beberapa kali.
- Verifikasi dibatasi pada Chrome, pengujian widget dan emulator. Tidak dilakukan uji perangkat fisik, pengujian pembaca layar, pembandingan piksel dengan Figma, build rilis, pengiriman FCM, permintaan layanan resmi atau akses basis data aktif.
- APK debug menolak izin Internet. Layanan debug Dart gagal membuka soket loopback dengan SocketException errno 1. Halaman latihan tetap berjalan. Hot reload dan koneksi debugger tidak diuji. Ada peringatan deprekasi plugin Gradle/Kotlin pada build. Tidak ada dependensi yang diperbarui.
- Jika sumber berubah, jalankan kembali cek.py dan peluncur. Periksa kembali kecocokan angka penerimaan, referensi ID, urutan bagian edukasi dan SHA-256, lalu bangun ulang APK latihan.

## Pemulihan

Pilih Atur ulang latihan di Profil untuk memulai ulang. Hentikan proses peluncur web dengan Ctrl+C di terminal peluncur. Gunakan aplikasi biasa untuk kembali ke mode normal. APK latihan memiliki ID terpisah `com.example.siaga_now_mobile.exhibition`. Tidak perlu mengubah .env, menjalankan seeder, memulihkan basis data atau mengganti APK utama.

Untuk menarik kode secara selektif, tinjau daftar berkas di CONTENT_IMPLEMENTATION.md. Lepaskan hanya pengikatan latihan pada Blade dan lib/main.dart serta kondisi siaganowExhibition pada kedua berkas Gradle. Pisahkan berkas khusus latihan setelah memastikan tidak ada suntingan lain. Pertahankan riwayat dan perubahan Gemini. Tidak ada reset Git, commit, push, migrasi aktif atau deploy dalam pekerjaan ini.
