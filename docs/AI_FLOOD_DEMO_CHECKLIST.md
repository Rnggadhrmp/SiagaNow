# Checklist Demo AI Flood Webcam SiagaNow

Target demo: 22 November 2026. Seluruh hasil adalah **SIMULASI**, bukan peringatan resmi BPBD.

## Sudah dapat diverifikasi tanpa perangkat fisik

- [x] Laravel, Python, JavaScript, dan Flutter mempunyai automated tests.
- [x] FastAPI tanpa weights melaporkan `MODEL_NOT_CONFIGURED` dan tidak membuat nilai cm.
- [x] Invalid/stale/disconnected dipetakan ke UNKNOWN; client tidak menentukan status.
- [x] State machine, hysteresis, consecutive frames, cooldown, event UUID, queue, dan delivery ambiguous tercakup tes.
- [x] Crop 4:3 dan overlay bbox/confidence/waterline tercakup tes JavaScript.
- [x] Flutter dapat berjalan/build ketika Firebase dinonaktifkan.
- [x] Service-account, private key, token, dataset, dan weights tidak disimpan di repository.

## Persiapan laptop

- [ ] Gunakan charger dan nonaktifkan sleep otomatis selama demo.
- [ ] Pastikan PHP, Composer, Python virtualenv, Node, Flutter, Android SDK, MySQL, dan browser tersedia.
- [ ] Jalankan `php artisan test`, Python tests, JavaScript tests, dan Flutter analyzer/test sebelum demo.
- [ ] Pastikan port 8000 dan 8091 tidak dipakai proses lain.
- [ ] Gunakan `localhost`/`127.0.0.1` atau HTTPS agar browser mengizinkan kamera.
- [ ] Jangan menampilkan `.env`, service-account, token, atau private key pada layar/proyektor.

## Kamera, wadah, dan penggaris

- [ ] Siapkan webcam laptop yang dapat dipilih browser.
- [ ] Siapkan wadah transparan dengan sisi datar dan air yang dapat dinaikkan bertahap.
- [ ] Pasang penggaris centimeter tegak di dalam/di belakang wadah; skala terlihat jelas.
- [ ] Kunci posisi laptop, wadah, penggaris, zoom, pencahayaan, dan jarak selama kalibrasi/demo.
- [ ] Hindari glare, refleksi kuat, kamera miring, autofocus berulang, dan objek lain menyerupai penggaris.
- [ ] Pastikan area target yang terlihat sesuai crop tengah 4:3 pada preview.

## Dataset dan YOLO

- [ ] Anotasi `water_surface` sebagai pita tipis pada meniskus, bukan seluruh area air.
- [ ] Anotasi `staff_gauge` pada seluruh segmen referensi dari skala atas ke bawah.
- [ ] Sertakan negative frames, wadah kosong, refleksi, occlusion, air bening/keruh, dan pencahayaan berbeda.
- [ ] Pisahkan sesi/wadah/pencahayaan train, validation, dan test untuk mencegah leakage.
- [ ] Jalankan training hanya dengan base weights lokal; pipeline menolak file base yang tidak ada dan tidak mengunduh otomatis.
- [ ] Evaluasi precision/recall per kelas, false alert, kehilangan referensi, pergeseran kamera, dan galat cm pada test set terpisah.
- [ ] Salin weights hasil evaluasi ke lokasi privat/terkelola dan isi `YOLO_MODEL_PATH`, `YOLO_MODEL_NAME`, `YOLO_MODEL_VERSION`, serta `YOLO_CLASS_MAPPING`.
- [ ] Periksa `/health`: harus `READY`, nama/versi benar, `ready=true`, dan `frame_size=[640,480]`.

## Kalibrasi

- [ ] Catat `FLOOD_CALIBRATION_ID` baru untuk setup fisik ini.
- [ ] Pada frame 640×480 hasil crop, ukur `TOP_Y`, `BOTTOM_Y`, dan `GAUGE_X`.
- [ ] Isi `MIN_CM` dan `MAX_CM` sesuai angka penggaris pada dua titik referensi.
- [ ] Pastikan `top_y < bottom_y`, gauge berada di dalam frame, dan rentang cm meningkat ke atas sesuai rumus.
- [ ] Uji minimal tiga tinggi air yang dibaca manusia; catat selisih model terhadap penggaris.
- [ ] Isi threshold Waspada dan Siaga khusus latihan, dengan Waspada < Siaga dan masih dalam rentang kalibrasi.
- [ ] Jalankan `php artisan config:clear`, restart FastAPI/queue, lalu stop/start sesi webcam untuk grant baru.
- [ ] Jangan mengklaim akurasi cm sebelum pembandingan fisik selesai.

## Laravel dan dashboard Admin

- [ ] Jalankan migration status; webcam migration harus `Ran`. Jangan gunakan `migrate:fresh`.
- [ ] Jalankan Laravel pada port 8000 dan login dengan akun existing yang memiliki `ai.manage`.
- [ ] Buka `/admin/ai/webcam-simulation`; pastikan label SIMULATION MODE terlihat.
- [ ] Pastikan health Laravel/database terhubung dan FCM jujur (`not_configured` atau credentials present).
- [ ] Pilih kamera, izinkan akses, lalu mulai monitoring.
- [ ] Periksa preview, overlay aktual, confidence, water level, status, grafik observasi, dan event history.
- [ ] Pastikan tidak ada tombol approve/kirim manual.

## Queue dan Firebase

- [ ] Simpan service-account JSON di luar repository/public dan isi `FLOOD_FCM_CREDENTIALS` pada server.
- [ ] Pastikan topic server sama dengan `SIAGANOW_FCM_TOPIC` client.
- [ ] Jalankan worker database untuk queue `flood-alerts,default` dan `php artisan schedule:work`.
- [ ] Periksa event `pending` berubah menjadi `accepted_by_fcm`, `not_configured`, `failed`, atau `delivery_unknown` sesuai hasil nyata.
- [ ] Jangan mengartikan `accepted_by_fcm` sebagai bukti semua perangkat menerima.
- [ ] Jangan mengulang event `delivery_unknown` secara manual tanpa memahami risiko notifikasi duplikat.

## HP Android dan Flutter

- [ ] Siapkan Firebase client options privat dan build dengan `SIAGANOW_FCM_ENABLED=true`.
- [ ] Pastikan package/app Firebase cocok dan Cloud Messaging API v1 aktif.
- [ ] Izinkan notifikasi Android dan pastikan perangkat mempunyai koneksi serta Google Play services.
- [ ] Jika memakai USB API, aktifkan `adb reverse tcp:8000 tcp:8000`.
- [ ] Verifikasi Home menampilkan status backend dan tidak mengubah UNKNOWN menjadi aman.
- [ ] Verifikasi foreground, background, cold-start, serta tap membuka event UUID/lokasi/waktu yang tepat.
- [ ] Pastikan satu event tidak menghasilkan notifikasi foreground ganda.

## Skenario demo

### Normal → Waspada

- [ ] Mulai dari level di bawah threshold dan tunggu jumlah frame stabil yang dikonfigurasi.
- [ ] Naikkan air melewati threshold Waspada.
- [ ] Verifikasi status baru muncul setelah consecutive frames, satu event UUID dibuat, dan maksimal satu push Waspada dikirim.

### Waspada → Siaga

- [ ] Naikkan air melewati threshold Siaga.
- [ ] Verifikasi event eskalasi berbeda dibuat dan satu push Siaga dikirim tanpa menunggu cooldown Waspada.

### Penurunan air

- [ ] Turunkan air melewati threshold dikurangi hysteresis.
- [ ] Verifikasi status tidak turun sebelum frame stabil terpenuhi.
- [ ] Verifikasi pemulihan tidak mengirim push bahaya baru.

### Kamera/service bermasalah

- [ ] Tekan stop dan verifikasi UNKNOWN serta overlay bersih.
- [ ] Cabut/tutup kamera dan verifikasi UNKNOWN, bukan NORMAL.
- [ ] Matikan FastAPI dan verifikasi pesan kegagalan tanpa status aman.
- [ ] Gunakan frame invalid/model tanpa weights dan verifikasi UNKNOWN/MODEL_NOT_CONFIGURED tanpa cm rekaan.

## Kriteria keberhasilan demo

- [ ] Overlay sesuai objek pada preview crop 4:3 dan tidak bergeser nyata.
- [ ] Pembacaan cm dibandingkan dan dicatat terhadap penggaris; keterbatasan disebutkan.
- [ ] NORMAL/WASPADA/SIAGA/UNKNOWN mengikuti threshold, consecutive frames, hysteresis, dan freshness.
- [ ] Setiap eskalasi menghasilkan satu event UUID dan tidak ada event/push duplikat.
- [ ] Android menerima notifikasi berlabel SIMULASI dan tap membuka detail event yang benar.
- [ ] Kamera mati, data stale, model hilang, atau frame invalid selalu menghasilkan UNKNOWN.
- [ ] Dashboard, notifikasi, dan penjelasan lisan tidak menyebut hasil sebagai peringatan resmi BPBD.

## Catatan hasil demo

- Tanggal/waktu:
- Calibration ID:
- Model name/version:
- Commit/working tree snapshot:
- Perangkat/browser:
- Hasil Normal→Waspada:
- Hasil Waspada→Siaga:
- Hasil penurunan:
- Hasil kamera mati:
- Provider message ID/event UUID (tanpa token):
- Galat cm yang diamati:
- Masalah dan tindak lanjut:

## Gate Phase 27A — sebelum pengujian fisik

### Completed

- [x] Camera smoke test: Integrated Camera terbaca, preview dan botol Aqua terlihat, JPEG mencapai FastAPI, serta Stop melepaskan stream.
- [x] FastAPI tanpa weights tetap `MODEL_NOT_CONFIGURED`, `ready=false`, frame 640×480, UNKNOWN tanpa cm rekaan.
- [x] Training hanya menerima base weights/dataset lokal dan seed default 26; tidak ada download otomatis.
- [x] Laravel dan Flutter menolak topic di luar namespace `siaganow-demo-*`.
- [x] FCM server memvalidasi struktur minimum service-account tanpa mencetak secret atau mengirim pesan.

### Blocked

- [ ] Sediakan dataset dengan label exact `water_surface` dan `staff_gauge`, split berdasarkan sesi, serta base weights lokal yang lisensinya disetujui.
- [ ] Setelah training, catat precision, recall, mAP50, mAP50-95 pada test split; salin `best.pt` ke `ai-flood-service/models/flood.pt` dan isi version/mapping.
- [ ] Simpan service-account di luar repository dan isi `FLOOD_FCM_CREDENTIALS`; jangan tampilkan JSON/private key.
- [ ] Siapkan dart-define Firebase Android privat dan gunakan topic yang sama, misalnya `siaganow-demo-physical-test`.

### Waiting for physical test

- [ ] Pasang penggaris/referensi tetap, ukur koordinat pada frame crop 640×480, lalu isi calibration ID dan threshold latihan.
- [ ] Verifikasi perubahan air Normal → Waspada → Siaga → turun, termasuk consecutive frames dan hysteresis.
- [ ] Verifikasi queue, Android foreground/background/cold-start, dan tap event dengan satu perangkat yang memang subscribe ke topic simulasi.
