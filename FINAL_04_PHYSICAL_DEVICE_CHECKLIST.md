# FINAL-04 · Profiling perangkat fisik

Belum dijalankan. Gunakan perangkat khusus yang diotorisasi dan staging sintetis yang disetujui.

- [ ] Catat model, SoC/GPU, versi OS, refresh rate aktual, renderer Flutter, SHA build, suhu, daya, kondisi jaringan dan skala animasi tanpa mengubah preferensi.
- [ ] Pisahkan build profile dari klaim release. Jangan menimpa instalasi pribadi. Pastikan tidak ada akun atau provider nyata dalam fixture.
- [ ] Bandingkan revisi MOTION-05 dan MOTION-05B secara berselang-seling pada hardware sama. Lakukan pemanasan konsisten. Ambil sedikitnya lima cold dan lima HOT, pisahkan UNKNOWN dan catat ANR.
- [ ] Rekam waktu proses, Activity, registrasi plugin, runApp, callback konten, raster dan respons input. Korelasikan dengan Perfetto atau Flutter DevTools. Hindari screen recording saat timing.
- [ ] Ulangi minimal tiga kali urutan beranda diam lima detik, empat geseran, Menu → Darurat → Beranda → Darurat, diam empat detik dan background. Pisahkan kunjungan awal dan ulang.
- [ ] Ambil build/layout/paint/compositing, raster, jank menurut refresh rate, CPU satu inti, PSS dan cache gambar sebelum dan sesudah 20 siklus. Periksa layer, clip, opacity serta dekode ulang di lintasan mahal.
- [ ] Uji A–E hanya di sesi diagnostik. Kembalikan seluruh efek. Bandingkan median, P95, jumlah frame, persentase terlewat dan variasi antarputaran.
- [ ] Periksa terang, gelap, reduced motion, cuaca, kontur, Darurat, formulir, peta, sesi dan konsistensi data. Uji kehilangan jaringan sesudah commit dan restart sebelum retry. Simpan bukti terpisah dan sanitasi lalu bersihkan fixture.
