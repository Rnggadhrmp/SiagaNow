# FINAL-02 · Keputusan dan izin yang tersisa

**PARTIAL** — IMP-02.17, IMP-06.08, IMP-06.09, IMP-06.10, IMP-06.17, IMP-08.03, IMP-08.05, IMP-09.06, IMP-10.90

**BLOCKED** — IMP-00.04, IMP-01.13, IMP-06.13, IMP-06.14, IMP-06.18, IMP-07.90, IMP-08.01, IMP-08.02, IMP-08.04, IMP-08.08, IMP-08.90, IMP-08.91, IMP-09.01, IMP-09.02, IMP-09.03, IMP-09.04, IMP-09.05, IMP-09.90, IMP-10.01

**WAITING_DEPENDENCY** — IMP-10.02, IMP-10.91

Tidak ada keputusan berikut yang diasumsikan sudah diberikan. Gunakan pengelola rahasia, jangan kirim nilai kredensial lewat dokumen ini.

## C · Kredensial atau layanan eksternal (5)

- **IMP-08.01** Pilih penyedia berizin, geometri penutupan resmi, kebijakan kedaluwarsa dan fallback tanpa rute. Uji staging setelah ada kontrak.
- **IMP-08.02** Sediakan endpoint staging, identitas terpisah, spesifikasi model, bukti validasi dan persetujuan retensi foto.
- **IMP-08.03** Penerima eksternal harus menolak kredensial silang dan lama setelah rotasi. Perlu operator dan otorisasi staging.
- **IMP-08.90** Setujui staging BMKG, kode wilayah dan kuota. Verifikasi CAP, cakupan sebagian, waktu berlaku, kadaluwarsa dan selisih fixture.
- **IMP-08.91** Sediakan proyek demo, kredensial terbatas, topik simulasi dan perangkat berizin. Catat penerimaan provider, tampilan foreground/background, buka dan baca secara terpisah.

## D · Infrastruktur berizin (6)

- **IMP-00.04** DBA perlu menyerahkan ekspor skema dan agregat tanpa identitas dengan waktu, engine serta cakupan. Izin baca khusus diperlukan bila ekspor tidak ada.
- **IMP-02.17** DBA perlu membuktikan asal grant historis dan menyetujui rekonsiliasi terbatas flood.simulate serta latihan pada salinan mesin target.
- **IMP-10.01** Pemilik perlu menetapkan ID dan versi final, pengelola kunci, penyimpanan rahasia serta jalur distribusi uji. Larangan pembuatan kunci tetap berlaku.
- **IMP-10.02** Perlu domain TLS staging, konfigurasi cookie/proxy, manifest release gabungan dan persetujuan pengerasan transport.
- **IMP-10.90** DBA perlu memberi target sekali pakai serupa produksi, backup sintetis dan izin operasi terperinci. Latih konkurensi, rollback, restore, invariant admin dan grant.
- **IMP-10.91** Sediakan staging, pemeriksaan health, uji akses dan perjalanan nyata, restore, penandatanganan dan persetujuan pemilik rilis.

## E · Data resmi atau validasi ahli (7)

- **IMP-09.01** Ahli perlu meninjau metode, data masukan, validasi wilayah dan syarat penggunaan sebelum hasil risiko boleh diterapkan.
- **IMP-09.02** Sediakan rig tetap, bacaan referensi, distorsi, sesi terpisah dan kriteria penerimaan ahli.
- **IMP-09.03** Pemilik model perlu menyerahkan bobot disetujui, hash, versi, label, hak penggunaan dan hasil evaluasi. Tidak ada unduhan otomatis.
- **IMP-09.04** Sediakan izin, manifest hash, asal anotasi dan pembagian lintas sesi atau setup sebelum evaluasi atau pelatihan.
- **IMP-09.05** Otoritas harus memasok definisi, cakupan waktu, lisensi, versi, koreksi dan persetujuan publikasi.
- **IMP-09.06** Perlu daftar instansi per wilayah, sumber, verifikator, tanggal tinjau ulang dan mekanisme koreksi.
- **IMP-09.90** Sediakan dataset berlisensi, CRS, geometri valid, kapasitas, versi, penanggung jawab, masa berlaku dan prosedur penarikan.

## F · Keputusan eksplisit (12)

- **IMP-01.13** Pemilik produk perlu memilih identitas login, format kanonis, wilayah, kepemilikan dan penanganan benturan. Audit agregat lama sebelum rancangan constraint.
- **IMP-06.08** Tentukan arti perlu bantuan, siapa yang melihat, durasi dan lokasi. Jangan menjanjikan pengiriman bantuan.
- **IMP-06.09** Konfirmasi penghentian kontrak polling warga atau tetapkan sumber publik baru, interval dan siklus hidup. Pengujian admin tidak menggantikan AC Android.
- **IMP-06.10** Tentukan apakah kontrak polling warga dipensiunkan atau definisikan sumber publik, status gagal dan masa berlaku. Jangan bocorkan observasi privat.
- **IMP-06.13** Setujui kategori status publik, arti data tersimpan dibanding layanan langsung, pesan aman dan kebijakan akses sebelum mengubah DTO.
- **IMP-06.14** Putuskan apakah diperlukan dan tentukan sumber, masa berlaku, izin lokasi serta tujuan tautan.
- **IMP-06.17** Konfirmasi cakupan produk untuk kedua feed dan paritas peta atau shelter. Permukaan informasi teruji tidak menghitung rute.
- **IMP-06.18** Pilih kanal verifikasi, masa berlaku, pencabutan sesi, pembatasan permintaan, penyedia uji dan kontrak web/API.
- **IMP-07.90** Berikan revisi Figma, pemetaan frame, toleransi dan akses. Desain tetap beku.
- **IMP-08.04** Setujui pemberitahuan, persetujuan, minimisasi metadata, tujuan, penyedia, lokasi penyimpanan, penghapusan dan audit sebelum mengirim foto.
- **IMP-08.05** Penanggung jawab kalibrasi perlu memilih maksimum terukur atau menyatakan secara eksplisit bahwa tidak ada batas atas tambahan.
- **IMP-08.08** Pilih penyedia dan setujui pengurangan ketelitian, pemberitahuan, kebijakan kuota dan retensi sebelum pemakaian publik.

## Izin lintas tugas

- Demo lokal hanya menggunakan fixture. Untuk jaringan nyata setujui target uji disposable, endpoint atau listener, port, jendela, pemilik dan pemusnahan data sebagaimana FINAL_02_INTEGRATION.md. Tidak memakai database aktif atau menjalankan server baru dalam fase ini.
- IMP-05.06 tetap memerlukan persetujuan cutover media warisan jika operasi tersebut diminta kelak. Pengujian TalkBack perangkat dan pembaca layar desktop perlu lingkungan uji dan izin perubahan preferensi bila diperlukan.
- Pengukuran performa produksi perlu izin untuk perangkat uji fisik, konfigurasi profil dengan identitas dan penandatanganan kompatibel, endpoint terisolasi, jejak tersanitasi serta rencana kembali ke build sebelumnya. Jangan menimpa data sesi pengguna. Tidak ada izin tambahan yang diperlukan untuk benchmark debug yang selesai di sini.
