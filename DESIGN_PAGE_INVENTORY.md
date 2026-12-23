# DESIGN-01 · Inventaris publik, 16 Desember 2026

Satu baris web per templat GET HTML, satu baris Android per tujuan layar termasuk setiap slide dan artikel edukasi. Varian data, status, alias navigasi, dialog dan lembar bawah dicatat terpisah. Admin dan endpoint media dikecualikan.

## Laravel · 16
Sumber di routes/web.php dan resources/views/*.blade.php. W03–W08 memerlukan akun aktif, W15–W16 untuk tamu.

|ID|Rute|Tampilan|Blade|Implementasi|Visual|
|---|---|---|---|---|---|
|W01|/|Beranda|welcome + partials/dashboard-home|Header C, tombol, jarak|Chrome T/G · home|
|W02|/maps|Peta, zona bahaya, pencarian, daftar dan popup shelter|maps|Header C, hasil, popup|Chrome T/G · maps|
|W03|/risk-check|Cek risiko, pencarian, peringatan dan hasil|risk-check|Header C, input, indikator|Chrome T/G · risk|
|W04|/report|Formulir, peta, bukti, validasi dan konfirmasi|report|Header C, input, tombol|Chrome T/G · report|
|W05|/report/status|Riwayat dan status laporan|report-status|Header C, status, metadata|Chrome T/G · history|
|W06|/profil|Profil dan keluar|profil|Header C, kisi dan aksi|Chrome T/G · profile|
|W07|/notifications|Notifikasi, baca/belum, paginasi|notifications/index|Header C, status baca, paginasi|Chrome T/G · notices|
|W08|/notifications/{event}|Detail, tandai dibaca|notifications/show|Detail, metadata, aksi|Chrome T/G · notice|
|W09|/berita-kebencanaan|Berita, kategori dan paginasi|berita-kebencanaan|Header C, kategori, judul|Chrome T/G · news|
|W10|/berita/{article:slug}|Artikel, sumber dan berita lain|news/show|Judul, berita terkait|Chrome T/G · article|
|W11|/informasi-banjir|Banjir dan galeri|informasi-banjir|Header C, galeri dan daftar|Chrome T/G · flood|
|W12|/informasi-longsor|Tanah longsor|informasi-longsor|Header C, ikon dan panduan|Chrome T/G · landslide|
|W13|/statistik-kejadian|Statistik|statistik-kejadian|Header C, label statistik|Chrome T/G · stats|
|W14|/panduan-kesiapsiagaan|Panduan, checklist keluarga dan kontak darurat|panduan-kesiapsiagaan|Header C, checklist, darurat|Chrome T/G · guide|
|W15|/login|Masuk|auth/login|Fokus, sandi dan kontras|Chrome T/G · login|
|W16|/register|Daftar|auth/register|Urutan, fokus dan input|Chrome T/G · register|

Situs tidak memiliki rute terpisah untuk pemulihan kata sandi, edit akun, pengaturan, riwayat risiko, detail laporan, keluarga atau pencarian global. Hasil, pesan, tindakan darurat dan panel peta adalah bagian dari layar di atas. Navigasi, daftar kesiapsiagaan, tema, footer, tombol sandi dan tampilan data kosong dipakai lintas halaman.

## Flutter · 38
Berkas relatif terhadap SiagaNowMobile/lib. Hitungan tidak termasuk splash OS atau mode formulir di lembar autentikasi.

|ID|Layar|Berkas|Implementasi|Visual|
|---|---|---|---|---|
|A01|Splash|main.dart|Tema dan latar|Widget T/G · splash|
|A02|Intro risiko|main.dart|Intro adaptif|Widget T/G · intro1|
|A03|Intro peta|main.dart|Intro adaptif|Widget T/G · intro2|
|A04|Intro keluarga|main.dart|Intro adaptif|Widget T/G · intro3|
|A05|Beranda|main.dart|Header, cuaca dan navigasi|Widget T/G · home|
|A06|Peta dan daftar shelter|main.dart + screens/shelter_map_widgets.dart|Tema, peta dan panel|Widget T/G · map|
|A07|Darurat|screens/emergency_contacts_page.dart|Kontak dan tindakan|Widget T/G · emergency|
|A08|Keluarga|main.dart|Kartu, label, lembar|Widget T/G · family|
|A09|Menu|screens/resident_menu.dart|Tema dan baris menu|Widget T/G · menu|
|A10|Informasi shelter|screens/evacuation_screens.dart|Media dan rincian|Widget T/G · shelter|
|A11|Navigasi evakuasi|screens/evacuation_screens.dart|Peta dan peringatan|Widget T/G · navigation|
|A12|Tiba di shelter|screens/evacuation_screens.dart|Status dan tindakan|Widget T/G · arrival|
|A13|Notifikasi|screens/notification_center_page.dart|Daftar dan penghitung|Widget T/G · notifications|
|A14|Detail peringatan|screens/notification_center_page.dart|Rincian dan status|Widget T/G · notification|
|A15|Profil|main.dart|Identitas dan dialog|Widget T/G · profile|
|A16|Buat laporan|main.dart|Isian dan kesalahan|Widget T/G · report|
|A17|Laporan berhasil|main.dart|Tanda terima dua tema|Widget T/G · success|
|A18|Laporan saya|main.dart|Kartu dan status|Widget T/G · report-history|
|A19|Detail laporan|main.dart|Rincian dan teks|Widget T/G · report-detail|
|A20|Cuaca|main.dart|Cuaca dan ikon|Widget T/G · weather|
|A21|Peringatan dini dan ruas terdampak|screens/resident_menu.dart|Tema dan kartu|Widget T/G · notices|
|A22|Penilaian risiko, hasil dan riwayat|main.dart|Isian dan hasil|Widget T/G · risk|
|A23|Berita|main.dart|Judul dan paginasi|Widget T/G · news|
|A24|Detail berita|main.dart|Artikel dan sumber|Widget T/G · article|
|A25|Indeks edukasi|screens/resident_menu.dart|Tema dan artikel|Widget T/G · index|
|A26|Banjir|screens/resident_menu.dart|Tema dan artikel|Widget T/G · banjir|
|A27|Tanah longsor|screens/resident_menu.dart|Tema dan artikel|Widget T/G · longsor|
|A28|Risiko sekitar|screens/resident_menu.dart|Tema dan artikel|Widget T/G · risiko|
|A29|Cuaca ekstrem|screens/resident_menu.dart|Tema dan artikel|Widget T/G · cuaca|
|A30|Kesiapsiagaan dan pemulihan|screens/resident_menu.dart|Tema dan artikel|Widget T/G · siaga|
|A31|Evakuasi|screens/resident_menu.dart|Tema dan artikel|Widget T/G · evakuasi|
|A32|Rencana keluarga|screens/resident_menu.dart|Tema dan artikel|Widget T/G · keluarga|
|A33|Tas siaga|screens/resident_menu.dart|Tema dan daftar|Widget T/G · tas|
|A34|Checklist|screens/resident_menu.dart|Tema dan daftar|Widget T/G · checklist|
|A35|Bantuan|screens/resident_menu.dart|Tema dan daftar|Widget T/G · help|
|A36|Pengaturan|screens/resident_menu.dart|Tema dan daftar|Widget T/G · settings|
|A37|Tentang aplikasi|screens/resident_menu.dart|Tema dan daftar|Widget T/G · about|
|A38|Riwayat peringatan push|services/flood_messaging.dart|Tema dan metadata|Widget T/G · flood|

### Permukaan tambahan

- Masuk, daftar, pemulihan sesi, penjelasan izin, permintaan masuk, menu foto dan konfirmasi, privasi, keluar.
- Pratinjau shelter, pemilih keluarga setelah tiba, pilihan dan pengelolaan kontak darurat.
- Pembaruan status dan kontak keluarga, persetujuan, buat/ubah nama/gabung/undang/hapus grup, pengingat, tambah/edit/hapus anggota dan menu tindakan.
- Laporan baru/reset, lokasi, tanggal/jam/zona, jenis, tingkat, pemilih bukti. Reset tas dan checklist.
- Skeleton, pemuatan, gagal/coba lagi, kosong, validasi, simulasi, status baca, pilihan aktif/nonaktif, pagination dan snackbar merupakan keadaan tambahan. Lihat laporan QA untuk skenario yang diuji.

### Cara membaca bukti

T/G berarti terang dan gelap. Kata setelah titik tengah adalah kunci berkas dalam galeri. Chrome mengukur 7 ukuran per tema. Flutter merender 3 ukuran per tema. Peninjauan visual dilakukan melalui lembar kontak dan cuplikan terpilih. Cakupan per baris menunjukkan layar utama, tanpa menyiratkan semua kemungkinan data, dialog, atau alur sudah diuji.

Sebelas keadaan Flutter lain yang ditangkap meliputi masuk, daftar, validasi masuk, dialog edit foto profil, daftar shelter, keluarga tamu, keluarga kosong, buat, gabung, status dan kontak. Dialog sekunder lain di atas ditelusuri dari kode dan mendapat tema bersama. Tampilan OS dan pengiriman ke layanan nyata di luar bukti ini.
