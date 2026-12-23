# FINAL-02 · Urutan demonstrasi pameran

**PARTIAL untuk demonstrasi langsung.** Gunakan data simulasi berlabel sepanjang sesi. Jelaskan bahwa sistem ini tidak menjadi dasar keputusan keselamatan. Jangan menghubungi nomor darurat, menggunakan koordinat pengunjung, mengirim push, merekam kamera atau menerima unggahan nyata.

Siapkan Chrome dengan hasil render fixture, tangkapan emulator debug, dan bukti transaksi terisolasi. W adalah halaman Blade hasil ekspor dari SQLite sementara dengan jaringan browser diintersep. M adalah APK debug pada emulator di rute review terisolasi. T adalah widget dengan mock. K adalah kernel Laravel dan fixture. B adalah transport uji Dart–kernel. Setiap proses uji memakai data sementara sendiri. Akun sintetis tidak tersedia di aplikasi aktif.

| Urutan dan pintu masuk | Peran dan lingkungan | Sasaran | Bukti dan batas | Cadangan bila luring |
|---|---|---|---|---|
| 1 · Web / | Publik W | Tampilkan ringkasan, label simulasi dan pintasan | Beranda terang dan gelap diperiksa. Tidak menguji domain produksi | Tangkapan home |
| 2 · Android beranda | Publik M | Tampilkan konten dan buka cuaca | Rute review dengan penyimpanan dan respons terisolasi. Startup akun normal belum diukur | Tangkapan APK |
| 3 · Beranda → Cuaca | Publik M, W, B | Tampilkan kondisi dan keterbatasan sumber | API 503 dan fallback simulasi cocok dengan web. Belum ada verifikasi BMKG staging | Gambar latihan, sebutkan waktu dan sumber |
| 4 · /maps | Publik W, B | Tampilkan peta interaktif dan zona | Leaflet dan marker lokal tampil, zona QC ditemukan. Permintaan tile diblokir. Tidak menjamin rute aman | Jelaskan overlay pada gambar tanpa basemap |
| 5 · Peta → Shelter | Publik W, T, B | Cari shelter dan periksa status | Nama dan koordinat fixture cocok. GPS serta ketersediaan lapangan belum diverifikasi | Kartu contoh tanpa arahan langsung |
| 6 · /risk-check atau Cek Risiko | Warga W, T, K | Tampilkan formulir dan status pending | Layar dan kontrak penundaan tersedia. Tidak menampilkan skor rekaan | Tunjukkan formulir dan jelaskan status |
| 7 · /report atau Buat Laporan | Warga A W, B | Kirim bukti dan terima satu ID | PNG sintetis, validasi dan replay teruji. Tidak ada upload Android melalui HTTP | Tampilkan urutan 422, 201, 200, 409 tanpa pengiriman |
| 8 · /admin/reports → detail | Admin berizin K, B | Tinjau lalu verifikasi | Controller dan jejak audit diperiksa. Tidak ada perubahan laporan aktif | Tunjukkan hasil review tersanitasi |
| 9 · /report/status atau Riwayat Laporan | Warga A W, B | Perbarui riwayat | ID dan status verified cocok, catatan internal tidak terlihat, riwayat B terpisah | Tabel transaksi tersanitasi |
| 10 · Keluarga Siaga | Pemilik A dan anggota B T, B | Undang, terima, ubah status, perbarui | A membaca safe dari B setelah undangan. Sebelum bergabung ditolak. Tidak membuktikan bantuan dikirim | Tampilkan urutan status sintetis |
| 11 · Kontak darurat | Warga T | Baca daftar dan jelaskan tindakan | Uji widget memakai pengganti pemanggil. Nomor operasional memerlukan verifikasi | Buka daftar tanpa menekan panggilan |
| 12 · Menu → Edukasi Bencana | Publik T, W | Baca materi latihan | Navigasi widget dan panduan web teruji. Isi bukan arahan terkini | Materi lokal terbundel |
| 13 · Menu → Daftar Periksa Siaga | Warga T | Tandai lalu buka kembali | Penyimpanan dan reset terisolasi diuji sintetis. Jangan reset data pengunjung | Daftar lokal, tanpa sinkronisasi server |
| 14 · /statistik-kejadian | Publik W | Jelaskan angka dan cakupan | Tata letak fixture ditinjau, dataset resmi belum tersedia | Gambar dengan label simulasi |
| 15 · /admin/ai/webcam-simulation dan detail laporan | Admin berizin W, K, Python | Bedakan pengamatan, confidence, level dan analisis foto | Uji sintetis, keadaan UNKNOWN dan jalur galat. Model dan kalibrasi lapangan belum terbukti | Tampilkan tangkapan UNKNOWN dan hasil uji saja |

Akhiri dengan menjelaskan batas data dan perbedaan antara verifikasi laporan, status keluarga dan peringatan resmi. Jika layanan gagal, beralih ke bukti lokal berlabel. Gambar atau tabel cadangan tidak berarti aplikasi memiliki antrean offline untuk transaksi.
