# SiagaNow · Hotspot pribadi

## Rilis 4 · 18 Desember 2026

APK 1.0.0+4 berukuran 70.909.425 byte, SHA-256 `850d3a3bca49f9beb38c492c6818abf5e0402b1c4a80ad1aa22f89f382402850`. ID aplikasi dan tanda tangan sama dengan v3. Pasang langsung sebagai pembaruan. Salinan v3 ada di `C:/College/SiagaNowMobile/build/exhibition/SiagaNow-v3.apk`. Endpoint pengunjung v3 sudah dihentikan. Salinan APK lama saja tidak mengembalikan backend v3.

Pada laptop ini templat pengunjung sudah dibuat. Pada salinan proyek baru, bila `storage/app/private/visitor-v4/blank.sqlite` belum ada, jalankan `php scripts/exhibition/prepare-visitors.php` sekali dari root Laravel. Skrip membuat skema kosong di SQLite memori dan menolak menimpa templat. Login pengunjung lewat alamat Wi-Fi launcher membuat salinan sementara per sesi. Untuk mengulang demonstrasi, keluar dan masuk kembali. Gunakan data latihan saja. Lihat [hasil pembandingan](VISITOR_PARITY_V4.md).

## Persiapan

1. Aktifkan hotspot pada HP yang menjalankan aplikasi dan sambungkan laptop ke hotspot itu. Pertahankan DHCP dan DNS otomatis. Gunakan jaringan milik sendiri dan akun khusus pameran karena HTTP tidak terenkripsi.
2. Buka [start-exhibition.bat](start-exhibition.bat). Launcher mengenali Wi-Fi fisik, menolak alamat publik atau pilihan ambigu, lalu menampilkan alamat dan URL tes. Jika aturan firewall harus diperbarui, setujui dialog Windows untuk skrip firewall khusus SiagaNow. PHP tetap berjalan tanpa hak administrator. Jendela launcher boleh ditutup sesudah pemeriksaan berhasil.
3. Buka URL yang ditampilkan pada browser HP. Saat penyiapan, URL-nya http://192.168.18.7:8000/api/exhibition. Cari pesan “Koneksi SiagaNow berhasil.” Tes ini tidak memerlukan akun.
4. Pada HP buka http://192.168.18.7:8000/SiagaNow.apk atau gunakan URL unduhan di launcher bila IP berubah. Rute ini hanya mengirim APK pameran yang hash-nya cocok. Jika browser memblokir unduhan HTTP, gunakan Quick Share untuk berkas yang sama. Buka APK pada HP dan ikuti dialog pemasangan. Hanya izinkan sumber pemasangan yang Anda gunakan dan cabut izin setelahnya. Bila Android menolak karena tanda tangan berbeda, pertahankan instalasi dan data yang sudah ada.
5. Pada aplikasi buka **Menu → Pengaturan → Pengaturan Server**, atau pilih **Pengaturan Server** dari halaman masuk. Masukkan IPv4 laptop saja dan port 8000, tanpa http atau /api. Pilih **Tes Koneksi** lalu **Simpan server**. Saat server berubah aplikasi kembali ke Beranda dan login ulang diperlukan untuk fitur akun.

## Jika alamat berubah

Jalankan lagi launcher setiap kali laptop berganti alamat hotspot. Periksa IP di jendela launcher meskipun tidak ada peringatan. Launcher membandingkan IP dengan bawaan APK, bukan preferensi yang disimpan di HP. Ubah alamat di aplikasi tanpa membuat APK baru. Server lama milik launcher ini dapat diganti saat alamat berubah. Jika port 8000 dipakai proses lain, launcher berhenti agar tidak menutup aplikasi yang salah.

## Batas akses

- Port tunggal TCP 8000 di alamat Wi-Fi laptop. Alamat gateway diasumsikan milik HP penyedia hotspot. Perangkat lain pada jaringan yang sama tidak diberi akses oleh router pameran. Jangan meneruskan port ke internet.
- Jika tes di laptop berhasil tetapi di HP gagal, pastikan HP adalah penyedia hotspot, IPv4 yang dimasukkan sesuai dan hotspot mengizinkan koneksi dari HP ke klien. Pastikan launcher melaporkan aturan firewall sesuai. Jangan mematikan firewall. HTTP tidak memverifikasi identitas server. Jangan masukkan kredensial produksi.
- Backend memakai kode Laravel yang ada. Mode debug dimatikan hanya di proses launcher. Tidak ada perubahan .env, skema, kredensial, DHCP atau DNS. Login dan pengiriman formulir yang dilakukan pengguna tetap mengikuti perilaku normal backend.
- Setelah pameran, hentikan proses PHP yang menjalankan scripts/exhibition/router.php di port 8000. Bila perlu hapus hanya aturan SiagaNow-Exhibition-Phone-8000 dari Windows Firewall. Jalankan kembali perintah pengembangan lama saat memerlukan server loopback.

## Build Android

Berkas standar berada di C:\College\SiagaNowMobile\build\app\outputs\flutter-apk\app-release.apk. Build memakai application ID com.example.siaga_now_mobile dan konfigurasi penandatanganan debug yang sudah ada pada mode release proyek. Ini paket pameran lokal. Tidak menyiapkan distribusi produksi.

```powershell
flutter build apk --release --build-number=4 --no-pub --dart-define=SIAGANOW_EXHIBITION=true --dart-define=SIAGANOW_API_URL=http://192.168.18.7:8000/api -t lib/main.dart
```

Sakelar build membatasi menu server dan izin HTTP LAN pada paket pameran. Rilis biasa menolak cleartext. Debug pengembangan mempertahankan localhost dan alamat emulator. Aplikasi menyimpan alamat secara lokal, memisahkan kunci sesi dari APK reguler dan memberi namespace baru setiap kali server diubah. Tidak mengirim logout atau kredensial lama ke alamat baru. Tes koneksi tidak mengikuti pengalihan dan tidak memakai token.

## Hasil verifikasi

- Riwayat sebelum v4. Versi 3 (1.0.0) mencakup cuaca wilayah dan Masuk sebagai Pengunjung. Ukuran 70.959.017 byte, SHA-256 `ccbcc480385da77b3da18e5d08daf6daf03eaa0dff7f4bf179ec0600d7c895ea`. Pasang sebagai pembaruan dari /SiagaNow.apk. Sesi pengunjung berakhir setelah 60 menit tanpa aktivitas server atau saat keluar. Perubahan hanya tersimpan di cache sesi pameran. Jangan masukkan informasi pribadi dalam simulasi.
- Arsip versi 1 berukuran 70.614.509 byte, SHA-256 `60cf7b63c704b76bb64e93ea54530450a2a2fd8eca2bb686b6c16e9ec8282d34`. Verifikasi apksigner v2 lulus. ARM64, ARMv7 dan x86_64 memuat alamat bawaan, menu dan probe. Unduhan dari laptop lewat URL hotspot menghasilkan hash yang sama. Jika APK diganti, rute unduh menolak artefak berbeda sampai hash yang disetujui diperbarui.
- Server API dan gambar diuji dari laptop. Windows mengonfirmasi satu aturan inbound khusus program PHP, alamat IP laptop dan gateway, antarmuka Wi-Fi serta TCP 8000. Tes dari ponsel fisik belum terkonfirmasi.
- 281 pengujian Laravel terisolasi, 59 JavaScript dan 389 Flutter reguler lulus. Uji terpisah dengan flag pameran lulus 9/9 termasuk HTTP anonim ke laptop. flutter analyze --no-pub bersih. Tidak menjumlahkan kedua suite Flutter karena sebagian kasus sama.
- Diagnosis awal flutter analyze --no-pub exit 1, enam kurawal kemudian diperbaiki. flutter test --no-pub dengan flag pameran untuk test/exhibition_server_test.dart awal exit 1 karena ketukan di luar viewport dan pada pengembangan kasus berikutnya karena pencocokan teks IPv4 juga menghitung hint. Pengujian akhir menggulir layar dan memeriksa kedua nilai controller. Pembacaan semua filter port firewall semula ditolak, pemeriksaan spesifik aturan berhasil. Pemeriksaan PHP dan autentikasi memakai data uji. Tidak mengirim login ke database aktif. Proses server uji localhost kedua yang muncul kembali ditutup setelah pemeriksaan identitas repo.
