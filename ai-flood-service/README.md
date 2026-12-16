# SiagaNow webcam flood inference

Service ini khusus **SIMULASI webcam**, terpisah dari analisis foto laporan warga.
Panduan lengkap: [AI_FLOOD_WEBCAM_SIMULATION](../docs/AI_FLOOD_WEBCAM_SIMULATION.md).

## Windows

Jalankan dari folder `ai-flood-service`:

```powershell
python -m venv .venv
.venv\Scripts\python.exe -m pip install -r requirements-lock.txt
# .env dibuat oleh `php artisan flood:webcam-init` dari root Laravel.
.venv\Scripts\python.exe -m uvicorn app.main:app --host 127.0.0.1 --port 8091 --workers 1
.venv\Scripts\python.exe -m unittest discover -s tests -v
```

Lock dependencies mencatat lingkungan Windows/Python 3.13 yang diuji. `requirements.txt`
menyediakan rentang dependency untuk platform lain. Jalankan **satu worker**: model dan
lock inference berada di proses yang sama. Satu slot diterima sebelum service membaca
body. Permintaan bersamaan ditolak dengan 429 tanpa membaca body di aplikasi. Satu JPEG
640×480 dibatasi 500.000 byte dengan batas waktu baca 15 detik. Slot tetap terisi ketika
model bekerja dan ketika service menunggu respons Laravel. Pembatas jarak antar-frame 0,9
detik tetap berlaku per proses. Reverse proxy, koneksi server, dan proses lain dapat
memiliki buffering atau antrean sendiri. Ukur dan koordinasikan ingress terlebih dahulu
jika deployment perlu lebih dari satu worker. Kapasitas global belum ditentukan.

`GET /health` tidak menghasilkan deteksi dan mengembalikan status, nama/versi model,
`ready`, serta `frame_size=[640,480]`. `POST /infer` membutuhkan grant sesi HMAC
120 detik dari admin Laravel, bukan token ingest mentah. Grant mengikat kamera, sesi,
kalibrasi, dan minimum confidence. Isi `FLOOD_AI_WEBCAM_SIGNING_KEY` yang sama di
Laravel dan Python untuk penandatanganan grant. Isi `FLOOD_AI_INGEST_TOKEN` yang
berbeda di kedua service untuk komunikasi Python → Laravel. Jangan memasukkan
token analisis foto laporan ke lingkungan webcam.
Frame tidak disimpan. URL ingest ditentukan server, tidak dapat diubah browser.
Service memeriksa disconnect dan kedaluwarsa grant sebelum mulai bekerja, sebelum setiap
pengiriman Laravel, dan sebelum mengembalikan hasil. Stop tidak menghentikan thread model
yang sudah berjalan. Hasilnya dibuang, dan permintaan Laravel yang sudah dikirim tunduk
pada validasi sesi dan izin terkini di Laravel.

## Model dan dataset

Tidak ada dataset atau weights banjir dalam repository. Service sengaja tidak mengunduh
model COCO secara otomatis. Model tidak ada → `MODEL_NOT_CONFIGURED`, tanpa nilai cm.
Set `YOLO_MODEL_PATH`, `YOLO_MODEL_VERSION`, dan class mapping di `.env` setelah pelatihan.
Mapping JSON berbentuk nama kelas asli → `water_surface` / `staff_gauge`.

Kontrak anotasi untuk implementasi bounding box ini:

- `water_surface`: pita tipis pada meniskus/garis permukaan air, **bukan seluruh area air**.
  Tinggi pita maksimal 20 pixel pada frame 640×480; titik ukur adalah pusat vertikal pita.
  Pita harus melintasi koordinat horizontal penggaris yang dikalibrasi.
- `staff_gauge`: seluruh segmen penggaris yang dipakai kalibrasi, dari skala bawah hingga
  atas. Detektor harus melihat kedua ujungnya; toleransi posisi vertikal 15 pixel.
  Nilai pengganti harus berupa angka finite dan nonnegatif. Batas maksimum pengganti
  memerlukan keputusan kalibrasi. Laravel tetap menerbitkan nilai 15 pixel.
- Satu penggaris dan satu waterline yang lolos confidence diperlukan; beberapa kandidat
  menghasilkan UNKNOWN agar pengukuran tidak memilih objek yang salah.
- Kalibrasikan pada frame hasil resize 640×480 tanpa mirror. Kamera, wadah dan penggaris
  harus tetap; perspektif/kemiringan memerlukan kalibrasi ulang. Jangan menggunakan cm
  dari model umum atau bounding box genangan.

Simpan data sendiri di `datasets/flood/images/{train,val,test}` dan label YOLO di
`datasets/flood/labels/{train,val,test}`. Label: `class_id center_x center_y width height`,
semua koordinat dinormalisasi 0–1. Sertakan kondisi gelap, refleksi, air bening/keruh,
occlusion, wadah kosong, dan frame tanpa referensi. Pisahkan sesi/wadah/pencahayaan
antara train dan test; jangan membocorkan frame bersebelahan ke kedua subset.

```powershell
.venv\Scripts\python.exe training/train.py --base C:\models\local-base.pt --data training/dataset.yaml --epochs 100
```

Base model hanya untuk transfer learning. Pasang `best.pt` hasil training yang telah
divalidasi, bukan base model. Ukur precision/recall kelas dan galat cm terhadap skala
yang dibaca manusia pada data uji terpisah, termasuk false alert, kehilangan referensi,
dan pergeseran kamera. Catat dataset, versi model, hasil evaluasi, serta keterbatasan.
Tidak ada klaim akurasi centimeter atau keberhasilan model fisik pada implementasi ini.
Script training menolak base weights/config dataset yang bukan file lokal agar Ultralytics
tidak mengunduh model secara implisit. Default run memakai seed 26 dan output
`training/runs/siaganow-waterline`; opsi `--seed`, `--project`, dan `--name` dapat diubah
secara eksplisit untuk eksperimen yang terdokumentasi.

Tes menggunakan frame sintetis dan model double untuk memeriksa kontrak, tidak menjadi
bukti bahwa weights banjir nyata sudah tersedia atau akurat.
