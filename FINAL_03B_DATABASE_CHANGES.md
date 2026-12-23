# FINAL-03B · Perubahan penyimpanan

## Skema tambahan

Berkas database/migrations/2026_12_18_000001_add_product_fields.php menambahkan empat kolom nullable. users.avatar_path berupa string privat, family_groups.meeting_point berupa JSON, shelters.occupied berupa unsigned integer dan shelters.facilities berupa JSON. Tidak ada pengisian data massal. Sisa kapasitas dihitung saat dibaca. Kode admin menolak hunian negatif, nilai di atas kapasitas atau hunian tanpa kapasitas.

Avatar diperiksa berdasarkan MIME, ukuran sampai 2 MiB, dimensi 1–4096 piksel per sisi, lalu didekode dan disimpan sebagai JPEG maksimum 1024 piksel melalui GD pada disk local privat. Perubahan memakai kunci baris. Objek baru dibuang jika transaksi gagal, objek lama dibuang setelah penggantian berhasil. Audit operasional tetap perlu memantau kegagalan penghapusan berkas.

Notifikasi memerlukan migrasi FINAL-03 database/migrations/2026_12_17_230000_create_report_status_notifications_table.php. Ketersediaan skema lama diperiksa oleh aplikasi. Kemampuan edit profil dan pengelolaan keluarga dapat belum tersedia di backend yang belum dimigrasi. Tidak memeriksa status database aktif.

## Prosedur untuk lingkungan yang telah diotorisasi

1. Verifikasi tujuan secara terpisah, cadangkan database dan disk privat, uji pemulihan, pastikan GD serta izin storage dan verifikasi migrasi sebelumnya. Hentikan penulisan selama perubahan skema.
2. Pada staging terisolasi periksa php artisan migrate:status dan tinjau SQL php artisan migrate --pretend --path=database/migrations/2026_12_18_000001_add_product_fields.php sebelum menjalankan php artisan migrate dengan path yang sama. Jangan menerapkan migrasi aktif berdasarkan catatan ini.
3. Uji pembacaan lama, profil, foto, pemilik, izin anggota dan dua jenis hunian kosong. Perubahan shelter memerlukan verifikasi ulang dengan sumber dan URL yang sah sebelum dipublikasikan.
4. Untuk rollback hentikan penulisan dan salin isi empat kolom beserta referensi media. Hanya bila migrasi ini benar-benar paling akhir, tinjau php artisan migrate:rollback --step=1 --pretend dan jalankan tanpa --pretend pada target yang diotorisasi. down menghapus empat kolom dan nilainya, tanpa menghapus media atau tabel notifikasi. Pulihkan salinan bila dibutuhkan.

## Bukti

SQLite berkas terisolasi melalui bootstrap uji memeriksa driver dan path sebenarnya melalui PRAGMA. Migrate, rollback satu langkah dan migrate ulang lulus. Tiga akun petugas dan dua baris shelter tetap ada. ProductCompletionTest juga memeriksa operasi turun dan naik serta respons skema lama pada SQLite memori. Belum diuji pada mesin target dengan penulisan paralel. Tidak mengakses database aktif atau mengubah .env.
