# FINAL-03B · Matriks fitur

Status COMPLETE dalam tabel ini terbatas pada skenario yang disebutkan. Status rilis dan uji perangkat fisik tetap terpisah. Bukti dari FINAL-03 untuk alur yang tidak berubah tetap tersimpan pada matriks aslinya.

| Lingkup | FINAL-03 | FINAL-03B | Bukti dan batas |
|---|---|---|---|
| Profil dua klien | PARTIAL | COMPLETE | Nama dan telepon, JPEG privat dari PNG, versi, penggantian, penghapusan dan inisial. Chrome mengambil foto kiriman emulator. Emulator membaca ulang hasil penyimpanan web. Widget menguji pemilih dan editor Android, termasuk kegagalan. |
| Keluarga | PARTIAL | COMPLETE | Pemilik memilih lokasi manual atau shelter terbuka yang layak. Anggota membaca perubahan. Alih pemilik, penolakan pengabaian, keluar, penolakan akses lama, kedaluwarsa status dan izin kontak. Tidak ada antarmuka grup di web sebelumnya. |
| Shelter | PARTIAL | COMPLETE | Admin dan kontrak publik, verifikasi ulang, hunian tak diketahui/nol/penuh, fasilitas, status tutup, fokus marker, tampilan peta dan informasi terarsip. Tanpa pengesahan tujuan evakuasi dunia nyata. |
| Pemberitahuan laporan | PARTIAL | COMPLETE | HTTP Android, admin Chrome, pusat notifikasi dua klien, tanda baca 4 → 3 → 2, detail, hak akses dan paginasi. Tanpa pengiriman FCM. |
| Autentikasi dan percobaan ulang | COMPLETE terbatas | COMPLETE terbatas | Kegagalan sementara, token kedaluwarsa, akun ditangguhkan, keluar dan akun baru. Kunci pengiriman ulang lintas proses pada uji HTTP disediakan adaptor. Penyimpanan aman disimulasikan. |
| Akses luring | Panduan lokal | COMPLETE terbatas | Panduan web tersedia setelah kunjungan daring pada konteks aman. Android mempertahankan panduan lokal serta arsip publik berumur terbatas. Pemulihan arsip cuaca dan shelter diuji otomatis. |
| Navigasi Darurat | Berbeda di instalasi awal | COMPLETE | Lingkaran dan animasi pada navigasi utama, ketukan tepi atas, 5 tab, dua tema dan bukti visual emulator. Tidak memanggil nomor. |
| Beban paralel, perangkat fisik, penyedia data dan distribusi | PARTIAL | PARTIAL | Tidak ada bukti baru yang cukup untuk menutup hambatan rilis. |

Pemeriksaan lintas akun pada server tetap berlaku ketika kontrol antarmuka disembunyikan. Keluarga menyimpan status yang dilaporkan pengguna saja. Kontak dibaca lagi setelah pengecekan keanggotaan dan persetujuan. Aksi telepon dan WhatsApp memerlukan tindakan pengguna. Tidak ada uji panggilan nyata.
