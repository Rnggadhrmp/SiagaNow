# FINAL-03B · Kontrak aplikasi

Rute API privat memakai autentikasi dan pemeriksaan akun aktif yang sudah ada. Rute web privat memakai sesi dan formulir POST dengan CSRF. Klien hanya boleh menampilkan data setelah otorisasi. Pemeriksaan versi sesi di Flutter mengabaikan jawaban dari akun sebelumnya.

| Metode dan path | Ketentuan dan hasil |
|---|---|
| GET /api/user | Objek data milik sendiri menambah profile_editable, avatar_version dan bila tersedia unread_count gabungan. Kegagalan kueri pemberitahuan tidak membatalkan identitas. |
| POST /api/profile dan POST /profil | Parsial. name maksimal 255, phone yang berubah 8–15 digit dan + opsional, avatar tunggal atau remove_avatar=1. Pembatasan 12/menit. Email dan identitas pemilik tidak dapat diubah. API memberi data profil, web kembali dengan umpan balik. |
| GET /api/profile/avatar dan GET /profil/avatar | Hanya foto pengguna yang sedang masuk. Parameter opsional v harus cocok dengan versi. JPEG privat tanpa cache. Foto tidak tersedia atau versi salah menghasilkan 404. |
| GET /api/family-groups dan /api/family-memberships | Tambahan family_management_available dan meeting_point di grup. Nilai kosong jika belum ditetapkan atau shelter tak lagi layak. |
| PUT /api/family-groups/{id}/meeting-point | Pemilik memilih shelter_id yang masih dapat dinavigasi atau nama name, latitude dan longitude. Lokasi manual tidak dilacak. |
| POST /api/family-groups/{id}/transfer | member_id terhubung dan confirm=true. Perubahan dalam transaksi dan pemeriksaan ulang pemilik. |
| POST /api/family-groups/{id}/leave | confirm=true, anggota aktif selain pemilik. Pemilik mendapat 409. Akses setelah keluar ditolak. |
| GET /api/shelters | capacity, occupied, remaining, status, facilities, latitude, longitude, source, source_url, verified_at, updated_at, is_simulation dan can_navigate. remaining dihitung jika kapasitas dan hunian diketahui. Nol eksplisit berbeda dari null. Lokasi simulasi, penuh atau tutup tidak boleh diarahkan. |
| GET /api/report-notifications | Daftar privat per 30 dengan next_cursor, unread_count, created_at dan read_at ISO UTC. ID harus terkait akun dan laporan yang masih dimiliki. Cursor tidak sah 422. |
| POST /api/report-notifications/{id}/read | Idempoten. GET detail tidak menulis tanda baca. |
| GET /api/reports/{id} dan /report/status/{id} | Detail terbatas milik sendiri. Data admin, alasan internal dan path bukti tidak ikut dikirim. |
| GET /notifications?category=reports dan POST /notifications/reports/{id}/read | Enam entri per halaman web, kembali ke halaman semula. Kategori banjir terpisah. |
| GET /api/preparedness | Kontrak lama. Service worker hanya menyimpan isi panduan anonim, tanpa autentikasi. Halaman pribadi tetap membutuhkan koneksi. |

Status laporan mengikuti nilai backend under_review, verified, rejected dan closed. Notifikasi dalam aplikasi terpisah dari push. Login lama dan perlindungan akun ditangguhkan tetap berlaku. Tidak ada perubahan konfigurasi host produksi.
