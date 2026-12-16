# AI FLOOD MONITORING — WEBCAM SIMULATION

Implementasi 21 November 2026. Seluruh status/peringatan webcam adalah **SIMULASI**, bukan
peringatan resmi BPBD. Halaman monitoring tidak memiliki tombol konfirmasi atau kirim
peringatan. Review lama pada modul AI tidak menjadi prasyarat notifikasi otomatis.

## Arsitektur

```text
Admin berizin ai.manage
  ├─ Laravel: grant sesi webcam 120 detik (CSRF + autentikasi + RBAC)
  └─ getUserMedia → preview → JPEG 640×480 (~1 FPS)
       → FastAPI /infer (grant HMAC, rate limit, model sekali per proses)
       → YOLO waterline + staff gauge → kalibrasi pixel/cm
       → POST /api/ai/detections (Bearer server-only)
       → MySQL: observasi + state per kamera terkunci + event UUID + audit
       → Laravel: confidence, freshness, threshold, frame berurutan, hysteresis
       → database queue flood-alerts → FCM HTTP v1 → topic simulasi
       → Android: foreground lokal / background FCM / tap membuka event

Admin polling 3 detik → level, grafik observasi, deteksi, peringatan, health
Flutter /api/home → kartu AI yang sama → polling feed 5 detik saat simulasi tersedia
```

Tidak ada token ingest di Blade, JavaScript, grant payload, atau Flutter. Browser hanya
mendapat grant berumur pendek; grant ditandatangani server, terikat sumber kamera dan
ID sesi. Memulai sesi baru menggantikan sesi sebelumnya; ingest sesi lama ditolak oleh
Laravel. Stop mencabut sesi dan menyimpan UNKNOWN. Tab ditutup/kamera terputus menghentikan
media tracks dan mengirim stop best-effort. Bila stop gagal, freshness 10 detik tetap
mengubah feed menjadi UNKNOWN. Browser tidak menentukan status peringatan.

## File dan migration

Laravel baru:

- `config/flood.php`: konfigurasi simulasi dan FCM.
- `app/Console/Commands/InitializeFloodWebcam.php`: setup lokal idempotent, tanpa mencetak secret.
- `app/Http/Controllers/Admin/WebcamMonitoringController.php`: halaman, polling, sesi, stop.
- `app/Services/FloodAlertEngine.php`: state machine per kamera dan audit konfigurasi.
- `app/Services/FloodPushService.php`: OAuth service account dan FCM HTTP v1.
- `app/Jobs/SendFloodAlert.php`, `app/Models/FloodAlertEvent.php`: antrean dan outbox peringatan.
- `resources/views/admin/ai/webcam.blade.php`, `public/js/flood-webcam.js`: dashboard webcam.
- `tests/Feature/WebcamFloodTest.php`, `tests/browser/flood-webcam.test.cjs`.

Laravel diperluas: controller ingest yang ada, `AiDetection`, `AiCameraSource`,
`FloodDetectionService`, routes web/console, layout/sidebar admin, tabel riwayat `/admin/ai`,
dan `.env.example`. Boost diperbarui sesuai instruksi repository (`composer.json`, lock,
dan guideline `CLAUDE.md`). API dan tabel observasi lama tetap dipakai.

Migration aditif `2026_11_21_000001_add_webcam_flood_measurements.php`:

- `ai_camera_sources.monitoring_state` JSON untuk sesi dan stabilisasi status.
- `ai_detections`: `water_level_cm`, `is_simulation`, `model_name`, `model_version`, `detection_metadata`.
- `flood_alert_events`: event UUID unik, deteksi unik, status sebelum/sesudah, lokasi,
  level, waktu, status pengiriman dan ID provider. Tabel ini riwayat peringatan otomatis,
  bukan duplikat tabel observasi atau peringatan manual.

Python: folder `ai-flood-service/app/` berisi `main.py`, `detector.py`, `water_level.py`,
`alert_mapping.py`, `schemas.py`; disertai tests, models, konfigurasi training, requirements,
lock dependencies, contoh environment, dan README anotasi.

Flutter (`C:\College\SiagaNowMobile`): `lib/main.dart`,
`lib/services/flood_messaging.dart`, `test/flood_messaging_test.dart`,
`pubspec.yaml`, `pubspec.lock`, dan manifest Android. Pengingat keluarga yang sudah ada
tetap memakai channel sendiri. Firebase Core 5.2.0 dan Messaging 17.1.0 dipasang.

## Setup Windows dan menjalankan sistem

Dari root Laravel:

```powershell
composer install
# Terapkan hanya migration fitur ini jika ada migration lain yang belum ditinjau:
php artisan migrate --path=database/migrations/2026_11_21_000001_add_webcam_flood_measurements.php
php artisan flood:webcam-init
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

`flood:webcam-init` memakai ulang sumber bernama Laptop Webcam Simulation atau ID yang
telah dikonfigurasi. Sumber baru diberi lokasi berlabel simulasi; ubah lokasi deskriptif
melalui form metadata kamera yang sudah tersedia jika diperlukan. Command membuat
kredensial acak 64 karakter untuk setiap nilai yang belum diisi.
`FLOOD_AI_WEBCAM_SIGNING_KEY` menandatangani grant dan `FLOOD_AI_INGEST_TOKEN`
mengotorisasi pengiriman Python ke Laravel. Masing-masing nilai harus sama pada
pasangan Laravel/Python dan berbeda dari kredensial lain, termasuk token analisis
laporan. Format yang tidak valid atau nilai yang dipakai ulang perlu diperbaiki
secara manual. Nilai lama yang valid dipertahankan, begitu pula pengaturan akun
dan kalibrasi.

Terminal kedua:

```powershell
cd C:\College\SiagaNow\ai-flood-service
python -m venv .venv
.venv\Scripts\python.exe -m pip install -r requirements-lock.txt
.venv\Scripts\python.exe -m uvicorn app.main:app --host 127.0.0.1 --port 8091 --workers 1
```

Terminal ketiga dan keempat, dari root Laravel:

```powershell
php artisan queue:work database --queue=flood-alerts,default --timeout=45 --tries=3
php artisan schedule:work
```

Antrean memakai koneksi `database` secara eksplisit, walaupun default project `sync`.
Scheduler memulihkan event pending bila proses berhenti setelah commit sebelum dispatch.
Job mengklaim event sekali sebelum send; pekerjaan ganda tidak mengirim ulang. Bila
pengiriman timeout dan penerimaan FCM tidak bisa diketahui, status `delivery_unknown`
tidak diulang otomatis. Ini memilih pencegahan duplikasi dengan kemungkinan pesan tidak
terkirim pada kegagalan ambigu; bukan jaminan exactly-once FCM. Worker yang terputus saat
`sending` juga ditandai `delivery_unknown` oleh scheduler setelah lima menit.

Jika Windows PHP bermasalah menulis temp, gunakan direktori workspace:

```powershell
$env:TEMP = (Resolve-Path storage/framework/tmp).Path
$env:TMP = $env:TEMP
```

## Kamera browser

1. Login dengan akun existing yang memiliki `ai.manage` di `/admin/login`.
2. Buka `/admin/ai/webcam-simulation` melalui sidebar Webcam Simulasi.
3. Pilih kamera, arahkan ke wadah/penggaris tetap, lalu Mulai Monitoring dan izinkan kamera.
4. Preview aktif; frame dikompresi JPEG 75% dan hanya satu request berjalan pada satu waktu.
5. Hentikan Monitoring untuk menghentikan track dan mengubah status menjadi UNKNOWN.

Gunakan origin `http://localhost:8000` atau `http://127.0.0.1:8000` pada mesin yang menjalankan
Python. Untuk deployment HTTPS, Python juga harus dapat diakses browser melalui HTTPS;
hindari mixed content. `127.0.0.1` selalu merujuk mesin browser. Sesuaikan
`FLOOD_WEBCAM_SERVICE_URL`, Python `CORS_ORIGINS` (origin eksplisit, tanpa wildcard), dan
`LARAVEL_INGEST_URL` bila port/host berubah. Izin ditolak, kamera tidak ada, kamera sibuk,
track ended/mute dan service tidak tersedia memiliki pesan kegagalan. Tidak ada streaming
video mentah ke Laravel atau penyimpanan frame.

## Kalibrasi dan threshold

Nilai berikut **contoh latihan**, bukan ambang resmi. Jangan menyalin nilai pixel tanpa
mengukur posisi pada frame 640×480 Anda sendiri:

```dotenv
FLOOD_CALIBRATION_ID=wadah-laptop-v1
FLOOD_CALIBRATION_BOTTOM_Y=300
FLOOD_CALIBRATION_TOP_Y=100
FLOOD_CALIBRATION_GAUGE_X=320
FLOOD_CALIBRATION_MIN_CM=0
FLOOD_CALIBRATION_MAX_CM=20
FLOOD_ALERT_WASPADA_CM=10
FLOOD_ALERT_SIAGA_CM=15
FLOOD_MIN_CONFIDENCE=0.7
FLOOD_CONSECUTIVE_FRAMES=3
FLOOD_HYSTERESIS_CM=1
FLOOD_NOTIFICATION_COOLDOWN_SECONDS=300
FLOOD_WEBCAM_FRESH_SECONDS=10
```

Rumus: `min_cm + (bottom_y - waterline_y)/(bottom_y - top_y)*(max_cm - min_cm)`.
Air di pixel 200 pada contoh di atas berarti estimasi 10 cm. Referensi pixel mengacu pada
frame hasil resize, bukan ukuran video native. Dataset harus mengikuti anotasi waterline
pita tipis dan segmen penggaris dalam README Python. Kalibrasi tidak membaca angka/OCR
pada penggaris secara otomatis. Pergeseran referensi, referensi ambigu/tidak tampak,
model/versi/kalibrasi kosong, confidence rendah, dan nilai di luar rentang → UNKNOWN.

Laravel mengabaikan `risk_status` kiriman Python untuk webcam. Default tiga frame valid
berturut-turut diperlukan untuk berpindah status. Turun dari Siaga perlu level di bawah
`siaga - hysteresis`; turun dari Waspada perlu level di bawah `waspada - hysteresis`.
UNKNOWN langsung berlaku ketika invalid; pemulihan memerlukan frame valid berurutan.
Timestamp terlambat/tidak berurutan tidak mengubah state. Cooldown per tingkat mencegah
peringatan Waspada berulang namun tetap mengizinkan eskalasi ke Siaga. UNKNOWN → tingkat
bahaya yang sudah stabil juga diperingatkan, tanpa memperlakukan UNKNOWN sebagai Normal.

Setiap perubahan status mempunyai UUID dan riwayat; pemulihan normal tidak mengirim push.
Pengaturan ditampilkan read-only. Setelah mengubah `.env`, jalankan `php artisan config:clear`,
restart worker, hentikan/mulai sesi webcam agar grant baru memakai kalibrasi terbaru.
Fingerprint konfigurasi dicatat ke audit saat pertama digunakan pada evaluasi/sesi;
perubahan file environment offline tidak bisa dicatat sebelum proses Laravel membacanya.
Simpan ID kalibrasi baru setiap kali posisi/objek berubah.

## FCM Android

1. Buat/siapkan proyek Firebase dan Android app dengan package yang sama dengan aplikasi
   (`com.example.siaga_now_mobile` pada repository ini). Aktifkan Cloud Messaging API v1.
2. Simpan service-account JSON pada lokasi privat di server, lalu set
   `FLOOD_FCM_CREDENTIALS=C:/private/firebase-service-account.json`. Jangan simpan file ini
   di `public`, repository, Python, browser atau Flutter. Service account harus memiliki
   izin mengirim FCM untuk proyek tersebut.
3. Jalankan queue worker dan scheduler. Tanpa credentials job menjadi `not_configured`,
   bukan terkirim. File credentials ada hanya berarti `credentials_present_unverified`.
4. Konfigurasikan Flutter memakai konfigurasi **client** Firebase, misalnya JSON lokal:

```json
{
  "SIAGANOW_FCM_ENABLED": true,
  "FIREBASE_API_KEY": "client-api-key-from-firebase",
  "FIREBASE_APP_ID": "android-client-app-id",
  "FIREBASE_MESSAGING_SENDER_ID": "project-sender-id",
  "FIREBASE_PROJECT_ID": "project-id",
  "SIAGANOW_FCM_TOPIC": "siaganow-demo-all-users",
  "SIAGANOW_API_URL": "http://10.0.2.2:8000/api"
}
```

```powershell
cd C:\College\SiagaNowMobile
flutter pub get
flutter run --dart-define-from-file=C:\private\siaganow-firebase-client.json
```

Initializer menggunakan `FirebaseOptions` eksplisit; jangan memasukkan service-account
private key atau token ingest ke dart-define. `SIAGANOW_FCM_ENABLED` default false supaya
build tanpa konfigurasi tetap berjalan. Android adalah target push yang diimplementasikan;
web/desktop tidak meminta izin atau subscribe. iOS memerlukan setup APNs lanjutan.
Untuk HP USB, gunakan base URL `http://127.0.0.1:8000/api` dan `adb reverse tcp:8000 tcp:8000`.

Izinkan notifikasi Android. Perangkat subscribe ke topic yang sama setelah izin diberikan;
registrasi ulang men-subscribe topic lagi. Foreground menggunakan channel high-importance
`flood_simulation` melalui local notifications. Background/terminated memakai notification
payload FCM, tanpa menampilkan notifikasi lokal kedua. Tap dari foreground/background/
cold-start membuka detail event yang bersangkutan, termasuk ID, lokasi, level, waktu,
sumber, SIMULASI, dan penjelasan bahwa event historis bukan status terkini. ID event
digunakan untuk deduplikasi foreground dan Android notification tag. Pengguna yang belum
mengizinkan notifikasi/tidak subscribe tidak dapat dijamin menerima pesan.

Status `accepted_by_fcm` berarti provider menerima request; FCM topic tidak memberi jumlah
perangkat penerima. Tidak ada angka pengiriman yang dibuat-buat. Background membutuhkan
perangkat dengan layanan Google dan konfigurasi Firebase yang cocok. Force-stop oleh OS,
koneksi offline, dan kebijakan baterai dapat memengaruhi penerimaan.

## Endpoint dan kompatibilitas

| Endpoint | Fungsi / proteksi |
| --- | --- |
| `GET /admin/ai` | Modul metadata/riwayat lama dipertahankan |
| `GET /admin/ai/webcam-simulation` | Monitoring, auth + RBAC `ai.manage` |
| `GET /admin/ai/webcam-simulation/data` | Feed kamera konfigurasi, riwayat event, health; RBAC |
| `POST /admin/ai/webcam-simulation/session` | Grant singkat/renew; CSRF, RBAC, 20/min |
| `POST /admin/ai/webcam-simulation/stop` | Cabut sesi, UNKNOWN; CSRF, RBAC, 20/min |
| Python `GET /health` | Status model, nama/versi; tanpa secret |
| Python `POST /infer` | Raw JPEG, grant bearer; 500 KB, satu worker, ~1 FPS |
| `POST /api/ai/detections` | Endpoint lama; Bearer ingest server-only, 60/min |
| `GET /api/flood-detections` | Feed publik lama dengan field pengukuran tambahan |
| `GET /api/home` | Kontrak lama `flood_detection` dipertahankan |

Payload webcam menambah `is_simulation=true`, `session_id`, `water_level_cm`, `model_name`,
`model_version`, `detection_metadata` (calibration_id, reason, detections, waterline_y,
latency_ms). Tetap menggunakan field lama `camera_source_id`, `external_reference`,
`risk_status`, `confidence`, `observed_at`. Ingest lama untuk kamera selain sumber webcam
tetap kompatibel, tidak memicu peringatan otomatis webcam. Nilai historis tersedia sebagai
`observed_water_level_cm`; nilai saat ini `water_level_cm` menjadi null ketika stale.
Sumber nonaktif ditolak. Konten lokasi/label ditampilkan dengan escaping/textContent.

## Pengujian dan kondisi runtime

Perintah wajib dan hasil akhir dicatat pada bagian verifikasi di bawah setelah seluruh
perubahan selesai. Tes unit/feature memakai data uji terisolasi, bukan bukti model terlatih.

Runtime lokal yang sudah disiapkan:

- Migration fitur webcam diterapkan pada MySQL lokal tanpa reset atau penghapusan data.
- Sumber `Laptop Webcam Simulation` ID 1 dibuat; token acak disimpan privat pada kedua `.env`.
- Kalibrasi/threshold sengaja belum diisi karena objek ukur belum dikalibrasi.
- HTTP health Python berhasil dan mengembalikan `MODEL_NOT_CONFIGURED`.
- HTTP Laravel feed berhasil dengan `waiting` dan `unknown`, tanpa observasi rekaan.
- Browser tanpa sesi admin diarahkan ke login. Uji visual dashboard terautentikasi dan
  responsive desktop/tablet belum dilakukan karena sesi login admin tidak tersedia.
- Migration lama `2026_11_16_000001_create_report_ai_analyses_table` sudah pending sebelum
  tugas ini dan tidak diterapkan oleh migration webcam yang dibatasi path.

Masih memerlukan: dataset beranotasi, weights dan versi model yang dievaluasi, wadah/
penggaris/kamera tetap untuk kalibrasi nyata, nilai threshold latihan yang dipilih,
credentials Firebase server dan client, serta perangkat Android untuk verifikasi push.
Tidak ada klaim bahwa YOLO fisik, akurasi cm, izin/live preview kamera nyata, atau FCM
foreground/background sudah berhasil diuji pada perangkat.

## Verifikasi Phase 25 — 21 November 2026

- Audit menemukan catatan overlay/crop Phase 24 belum ada pada source awal Phase 25. Dashboard kini memiliki canvas overlay untuk bbox `water_surface`/`staff_gauge`, confidence, dan garis waterline. Frame 16:9 di-center-crop ke 4:3 dan preview memakai crop visual yang sama; overlay dibersihkan saat stop.
- JavaScript syntax lulus dan **8/8** tes lifecycle/crop/overlay lulus. Python compile lulus dan **14/14** tes lulus. FastAPI nyata berhasil start; `/health` HTTP 200 tetap `MODEL_NOT_CONFIGURED`.
- Laravel full suite **64 tes / 408 assertion lulus**, 123 route terdaftar, Blade cache berhasil, dan 108 file PHP lolos syntax. Test state machine mencakup NORMAL→WASPADA, NORMAL→SIAGA, WASPADA→SIAGA, stabilisasi penurunan, hysteresis, cooldown, UNKNOWN, idempotensi, queue, serta FCM ambiguous tanpa retry duplikat.
- Flutter `pub get` berhasil, analyzer bersih, **61/61** tes penuh dan **3/3** tes messaging terfokus lulus. APK debug 229.234.499 byte berhasil dibangun melalui Gradle workaround. Tidak ada perangkat ADB, jadi APK belum dipasang pada sesi ini.
- Dependency aktual `firebase_messaging 17.1.0` menandai `onTokenRefresh` deprecated dan meminta `onRegistered`; source memakai `onRegistered` untuk subscribe topic kembali setelah registrasi token.
- Status eksternal tetap: **0** weights `.pt`/`.onnx`, model version kosong, kalibrasi/threshold kosong, service-account FCM tidak tersedia, client Firebase tidak tersedia. MySQL memiliki satu sumber webcam, 0 observasi simulasi, dan 0 event. Tidak ada inferensi/push palsu.

Pengujian fisik webcam, alignment overlay, akurasi cm, FCM foreground/background/cold-start, dan tap event belum terverifikasi. Seluruh tampilan/notifikasi harus tetap berlabel SIMULASI.

## Stabilisasi Phase 26 — 21 November 2026

- Laravel menyimpan `session_expires_at` bersama session ID. Ingest menerima sesi hanya selama expiry masih di masa depan; stop menghapus keduanya. Token ingest kurang dari 32 karakter dianggap tidak configured oleh middleware dan feed.
- Python membatasi bbox ke frame 640×480 dan membuang bbox/confidence non-finite, terbalik, atau di luar kontrak. Measurement malformed menghasilkan UNKNOWN reason. Health menambah `ready` dan `frame_size`.
- Timeout/connect error saat POST Laravel dicoba ulang sekali memakai payload/external reference yang sama. HTTP rejection tidak diulang. Laravel idempotency memastikan retry tidak menggandakan observation/event.
- Training menolak base weights/config dataset yang bukan file lokal, memakai seed default 26, dan tidak mengunduh model. Dataset/weights produksi masih tidak tersedia.
- Flutter menolak payload push yang kehilangan lokasi/source, timestamp invalid, atau water level invalid/negatif. FCM tetap disabled tanpa client options.
- Hasil terbaru: Laravel **67 tes / 426 assertion**, Python **20/20**, JavaScript **8/8**, Flutter **61/61**, analyzer bersih, dan APK berhasil dibangun melalui workaround Gradle. FastAPI aktual merespons `MODEL_NOT_CONFIGURED`, `ready=false`, `frame_size=[640,480]`.

Tidak ada migration/data baru. Pengujian webcam/wadah/penggaris, akurasi cm, model READY, dan notifikasi provider/perangkat tetap menunggu kebutuhan eksternal. Checklist operasional: [AI_FLOOD_DEMO_CHECKLIST](AI_FLOOD_DEMO_CHECKLIST.md).

## Phase 27A — Final YOLO & FCM Readiness (21 November 2026)

### Completed

- Repository diperiksa tanpa audit ulang besar: `datasets/flood` dan `training/runs` tidak ada; folder `models` tidak berisi `.pt`/`.onnx`. Karena itu training/evaluasi tidak dijalankan dan tidak ada precision, recall, mAP50, atau mAP50-95 yang dikarang.
- Kontrak model tetap ketat: hanya weights lokal, model version wajib, mapping harus mencakup `water_surface` dan `staff_gauge`, dan `/health` hanya `ready=true` setelah model berhasil dimuat serta kedua kelas tervalidasi.
- Jalur 640×480, center crop, waterline sempit maksimum 20 px, posisi gauge, minimum confidence, pixel-to-cm, dan seluruh fallback UNKNOWN tetap siap serta lulus targeted tests.
- FCM server kini menolak konfigurasi sebagai tidak siap bila credential JSON tidak terbaca/tidak memiliki `project_id`, `client_email`, dan `private_key`. Pengiriman juga ditolak bila topic tidak berada pada namespace `siaganow-demo-*`.
- Flutter hanya subscribe ke topic `siaganow-demo-*`; topic produksi atau nama lain menghasilkan status `invalid_simulation_topic`. Foreground, background, cold-start, tap event, dan re-subscribe saat registrasi token tetap tersedia.
- Targeted tests: Laravel webcam **16 tes / 109 assertion**, Python **20/20**, dan JavaScript **8/8** lulus. Perintah Flutter terfokus/analyzer tidak menghasilkan output dan dihentikan setelah timeout lingkungan; APK tidak dibangun ulang karena perubahan hanya berupa validasi Dart kecil.

### Blocked

- Dataset lokal beranotasi dan base weights lokal tidak tersedia. Kandidat publik ditemukan: [Staff Gauge_Water level](https://universe.roboflow.com/stick-gauge/staff-gauge_water-level/dataset/4) (object detection, CC BY 4.0) dan [water level gauge](https://universe.roboflow.com/watermeasurement/water-level-gauge-uodqb) (instance segmentation, CC BY 4.0). Class/annotation keduanya belum terbukti cocok dengan kontrak dua kelas SiagaNow dan tidak diunduh. Kandidat harus direview, diatribusikan, lalu direlabel bila perlu sebelum training.
- `YOLO_MODEL_PATH`, `YOLO_MODEL_VERSION`, class mapping aktual, service-account Firebase privat, dan Firebase client Android belum tersedia.
- Siapkan server: simpan JSON service account di luar repository (contoh `C:/private/siaganow-firebase-service-account.json`), lalu isi `FLOOD_FCM_CREDENTIALS` dan topic khusus seperti `FLOOD_FCM_TOPIC=siaganow-demo-physical-test`.
- Siapkan Android dengan menyalin `C:\College\SiagaNowMobile\firebase-client.example.json` ke lokasi privat di luar repository, ganti seluruh placeholder, lalu gunakan file privat itu melalui `--dart-define-from-file`. SDK mengelola token perangkat; token tidak boleh ditulis ke dokumentasi atau repository.

### Waiting for physical test

- Kalibrasi `TOP_Y`, `BOTTOM_Y`, `GAUGE_X`, `MIN_CM`, `MAX_CM`, threshold latihan, alignment overlay, dan galat cm tetap menunggu penggaris/referensi fisik serta kamera tetap.
- Status Normal/Waspada/Siaga/UNKNOWN, queue nyata, provider acceptance, penerimaan Android foreground/background/cold-start, dan tap event menunggu model, credential, perangkat, serta perubahan air nyata. Tidak ada broadcast yang dikirim pada Phase 27A.

## Phase 27B — Public Dataset Acquisition & YOLO Training (21 November 2026)

### Pemeriksaan kandidat

1. [Detect Staff Gauge v2](https://universe.roboflow.com/nattaphats-workspace/detect-staff-gauge/dataset/2), Nattaphats Workspace — Object Detection, **CC BY 4.0**, 130 output images: train 114, validation 11, test 5. Kelasnya `0`, `0.5_m`, `0.6m`, `0m`, `Detect-Staff-Gauge`, dan `water_surface`. Ini satu-satunya kandidat yang secara nama memiliki kedua target. Mapping sementara yang mungkin adalah `Detect-Staff-Gauge` → `staff_gauge`, tetapi wajib menunggu inspeksi bbox; kelas angka diabaikan. Dataset merupakan hasil dari 54 gambar overview, memakai resize stretch 640×640 dan augmentasi termasuk rotasi 90 derajat. Test set lima gambar terlalu kecil untuk klaim generalisasi dan hash/source grouping harus diperiksa setelah unduh untuk mencegah leakage antarturunan gambar.
2. [Staff Gauge_Water level](https://universe.roboflow.com/stick-gauge/staff-gauge_water-level) — Object Detection, **CC BY 4.0**, sekitar 1.011 gambar. Kelas yang dipublikasikan adalah `staff` dan digit 0–9; tidak ada `water_surface`. Dataset ini tidak digabungkan.
3. [Water Level Gauge v1](https://universe.roboflow.com/detection-project-g0wii/water-level-gauge-0mfyf/dataset/1) — Object Detection, **CC BY 4.0**, 1.177 output: train 1.029, validation 99, test 49. Kelas meliputi `water`, `water-gauge`, `gauge-left`, `gauge-right`, digit, dan reflection; tidak ada `water_surface`. Sesuai batasan, label `water` tidak dipetakan otomatis dan dataset tidak digabungkan.

### Status acquisition dan training

- `ROBOFLOW_API_KEY` dan `RF_API_KEY` tidak tersedia pada environment. Download route publik memerlukan login/API flow; direct HTTP menghadapi Cloudflare challenge. Tidak ada dataset yang diunduh dan tidak ada secret yang dicetak/disimpan.
- Tidak ada base weights lokal. `yolo11n.pt` resmi cocok secara arsitektur, tetapi Ultralytics menyediakannya di bawah AGPL-3.0 atau Enterprise; weights tidak diunduh karena dataset belum dapat diperoleh dan pilihan lisensi belum dikonfirmasi.
- Laptop memiliki NVIDIA GeForce RTX 3050 6 GB, tetapi environment aktual memakai `torch 2.15.0+cpu`, `cuda=false`. Training tidak dimulai agar tidak menghabiskan waktu CPU dan limit tanpa dataset yang lolos pemeriksaan.
- Tidak ada `best.pt`, confusion matrix, precision, recall, mAP50, mAP50-95, atau integrasi FastAPI baru. `/health` harus tetap `MODEL_NOT_CONFIGURED`; READY tidak diaktifkan.

### Kebutuhan spesifik untuk melanjutkan

- Sediakan `ROBOFLOW_API_KEY` hanya melalui environment pada sesi privat, dengan izin download dataset publik, lalu ekspor kandidat pertama dalam format YOLO11/Ultralytics.
- Setelah download: simpan arsip/source manifest, LICENSE dan attribution; audit seluruh bbox, remap hanya dua kelas yang terbukti benar; hitung corrupt/empty labels, distribusi per kelas, perceptual/exact duplicates, serta leakage berdasarkan gambar asal sebelum training.
- Bila audit lolos, gunakan YOLO11n resmi setelah lisensi disetujui, seed 26, early stopping/checkpoint, batch kecil untuk VRAM 6 GB, dan test split terpisah. Evaluasi per kelas dan false positive wajib mendahului penyalinan `best.pt` ke `ai-flood-service/models/flood.pt`.

## Referensi implementasi

- [Ultralytics prediction/Results](https://docs.ultralytics.com/modes/predict/)
- [FCM HTTP v1](https://firebase.google.com/docs/cloud-messaging/send/v1-api)
- [Flutter FCM receive/background/tap](https://firebase.google.com/docs/cloud-messaging/flutter/receive-messages)
- [Laravel queues dan afterCommit](https://laravel.com/framework/docs/13.x/queues)

## Phase 27C — Manual Flood Alert Simulation & Notification Testing — 23 November 2026

- Menu **Simulasi Peringatan Bencana** tersedia untuk permission RBAC `flood.simulate`; role Petugas Kebencanaan diberi permission itu melalui migration aditif, dan Super Admin tetap memiliki akses wildcard. Endpoint POST dibatasi 3 kiriman/menit, dengan validasi status, lokasi, tinggi air, dan pesan tambahan.
- `ManualFloodSimulationService` membuat UUID event pada `flood_alert_events`, dengan `source=admin_manual_simulation`, kamera/detection null, waktu, status, lokasi, tinggi air, pesan, dan status delivery. Audit log mencatat aktor dan event. Jalur ini tidak membuat observasi/kamera, tidak memanggil engine YOLO, dan tidak memengaruhi flood feed/state Home.
- Migration aditif membuat relasi event kamera/detection nullable dan menambahkan `source` serta `message`; tidak ada tabel atau endpoint kedua untuk penyimpanan event. Event manual dipisahkan dari event AI Webcam melalui kolom sumber.
- Job `SendFloodAlert` yang sama mengirim ke topic dengan namespace tervalidasi `siaganow-demo-*`; topic produksi ditolak. Judul dan isi payload menyertakan `[SIMULASI]`, status NORMAL/WASPADA/SIAGA, sumber, dan pesan admin. `accepted_by_fcm` berarti provider menerima request, bukan perangkat menerima push.
- Flutter menangani NORMAL/WASPADA/SIAGA, payload dengan pesan tambahan, foreground/background/cold-start dan membuka detail event. Deduplikasi foreground dan navigasi memakai event ID. Website menampilkan feed simulasi terpisah saat halaman dibuka; browser push belum tersedia.
- Tes Laravel manual + webcam regression: **20/20 lulus (143 assertions)**. Tes Flutter messaging: **4/4 lulus**.
- Status Firebase server: **not_configured**; tidak ada pengiriman nyata diklaim. Migration Phase 27C sudah diterapkan ke MySQL (batch 12) dan permission Petugas Kebencanaan/schema `source` terverifikasi. Migration report-AI `2026_11_16_000001` tetap Pending dan tidak disentuh.
- File Phase 27C: migration `2026_11_23_000001_add_manual_flood_simulation_events.php`, service/controller/view baru, update route/layout, `FloodPushService`, dashboard website, tes Laravel baru, dan messaging Flutter/test.

## Phase 27D — Notification Center, Audit Fix, and Donation UI Removal — 23 November 2026

- Fixed UUID audit logging without changing `admin_audit_logs.subject_id`: UUID events store `subject_id = null` and retain the UUID in `metadata.subject_uuid`. Manual submissions use a unique idempotency UUID; retries do not create another event, audit entry, or queue job.
- Added authenticated web and mobile notification centers backed by `flood_alert_events` and per-user read markers. Source labels distinguish `admin_manual_simulation` from `yolo_webcam`; manual entries show `[SIMULASI]`. The existing AI feed/state machine remains isolated.
- Flutter adds the Notifications tab/list, per-user read state, UUID event detail, tap/deep-link handling, and opened-event deduplication. Website adds authenticated `/notifications` history/detail in the existing in-app flow; browser push is not implemented.
- Removed donation navigation/pages/screens and the unused public catalog endpoint. Historical donation table, model, migrations, and stored records remain untouched. No database reset or account/password edits occurred.
- Added migration `2026_11_23_000002_add_notification_center_and_simulation_idempotency.php`; applied successfully to the active MySQL database (batch 13). Phase 27C migration is also Ran (batch 12); older report-AI migration remains Pending and untouched.
- Changed/added files include the audit logger, flood event/read models and notification services/controllers, notification routes/views, YOLO event source label, FCM payload service, manual simulation controller/service/view and migration, donation UI/routes, targeted Laravel/Flutter tests, and implementation documents. Flutter app changes are in `C:\College\SiagaNowMobile\lib` and `test`.
- Tests: targeted Laravel suite **30/30 passed (220 assertions)**; targeted Flutter notification/messaging/layout suite **24/24 passed**; `flutter analyze --no-pub`: **No issues found**. Existing MySQL UUID audit rollback smoke check passed. Flutter tests use fakes/mocks; they do not represent device push delivery.
- Firebase server credentials: **not configured**. No real FCM send or device receipt is claimed. FCM topic remains restricted to `siaganow-demo-*`; current website notification delivery is in-app feed/history only.
