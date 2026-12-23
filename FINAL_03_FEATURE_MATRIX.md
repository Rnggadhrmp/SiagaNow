# FINAL-03 · Matriks fitur

Status per alur dibatasi pada jenis bukti di kolom kedua. Angka 109 tugas mengikuti kriteria backlog asal dalam FINAL_03_AUD109_RECONCILIATION.md.

| Area | Bukti | Hasil | Batas |
| --- | --- | --- | --- |
| Registrasi, login, profil baca | HTTP Android, web, host | COMPLETE | Kredensial sintetis, token dan preferensi emulator di memori |
| Sesi, penangguhan, aktivasi, kedaluwarsa | Dashboard, cookie, bearer dan Android | COMPLETE | Persistensi lintas proses nyata belum diuji |
| Edit profil dan avatar tersinkron | Inspeksi route, widget foto lokal | PARTIAL | GET user dan halaman baca profil. Tidak tersedia API edit/unggah avatar |
| Laporan, lampiran, retry, konflik, audit | Android ApiService, browser petugas, SQLite fixture, riwayat kedua klien | COMPLETE | Header kunci disediakan adaptor uji, pending key UI diuji terpisah |
| Grup, undangan, status pribadi dan kontak | Empat sesi HTTP serta UI Android | COMPLETE | Keluar mandiri dan titik temu tidak tercakup |
| Keluar mandiri dan titik temu | Kontrak API dan penolakan hapus diri | PARTIAL | Hanya penghapusan oleh pemilik tersedia, model grup hanya menyimpan nama dan pemilik |
| Telepon, WhatsApp, navigasi | Tes Flutter dengan peluncur palsu | COMPLETE | Tidak ada panggilan, pesan atau navigasi nyata |
| Berita | Browser admin, tamu, HTTP dan tampilan Android | COMPLETE | RSS hanya fixture. Detail artikel web, daftar dan media di Android |
| Edukasi | Android dengan reverse dicabut | COMPLETE | Halaman edukasi dan detail banjir luring. Tautan luar tidak dibuka |
| Shelter dan zona | Admin, Leaflet, API Android, widget peta | PARTIAL | API rekaman admin tidak menyertakan okupansi, sisa kapasitas atau fasilitas. Preview skenario terpisah. Tidak mengambil GPS atau tile luar |
| Risiko | POST dan GET Android | PARTIAL | Pending, hasil null. Tidak ada skor tervalidasi |
| Notifikasi banjir | Dua akun, browser, API Android | COMPLETE | 33 simulasi admin, tanpa FCM. Sumber lain diuji terpisah |
| Perubahan status laporan | Transaksi Laravel dan API privat baru lewat emulator | PARTIAL | Persistensi dan tanda baca tersedia. Pusat notifikasi web dan Android masih khusus banjir |
| Cuaca | HTTP Android dengan upstream palsu, tes Laravel | PARTIAL | Timestamp UTC, label, lokasi, 503 dan cache hangat teruji. Provider nyata belum diuji |
| Foto AI dan webcam | HTTP izin admin, PHPUnit dengan doubles dan tes JS | PARTIAL | Persiapan request, antrean, timeout, penolakan input, pemisahan kredensial. Tanpa inferensi atau kamera nyata |
| Transport release, staging, peranti fisik | Di luar fixture | WAITING_DEPENDENCY | HTTP lokal debug saja |

## Bukti visual

Folder screens memuat tampilan browser dan perangkat. web-map adalah kondisi sebelum pemuatan ikon diperbaiki dan web-map-fixed adalah sesudahnya. Latar tile sengaja kosong karena layanan luar diblokir. Nama dan data di layar merupakan fixture. Rekaman admin-review mencakup pembaruan status melalui formulir dan android-workflows mencakup penggunaan menu setelah keputusan admin. Pemberian kunci, injeksi gangguan dan upload melalui harness tidak direkam sebagai sentuhan pengguna.
