# HTML Coding Agent Pack — Codex + OpenCode

Paket ini berisi 6 agent spesialis yang kompatibel dengan proyek HTML/CSS/JavaScript biasa (tanpa mengasumsikan React, Vue, atau framework tertentu).

## Isi tim

| Agent | Fokus | Hak kerja |
|---|---|---|
| `codebase_explorer` | Memetakan struktur, alur halaman, dependensi, dan risiko | Baca saja |
| `frontend_engineer` | Implementasi HTML, CSS, JavaScript, dan responsive UI | Boleh mengedit |
| `ui_ux_auditor` | Audit visual, konsistensi, layout, dan usability | Baca saja |
| `accessibility_auditor` | Audit semantik HTML, keyboard, kontras, dan ARIA | Baca saja |
| `qa_tester` | Menentukan dan menjalankan pemeriksaan/build/test yang tersedia | Baca + perintah uji; tidak mengedit |
| `code_reviewer` | Review bug, regresi, keamanan front-end, dan maintainability | Baca saja |

**Pola kerja yang disarankan:** Explorer memetakan proyek → Frontend Engineer menjadi satu-satunya penulis kode → QA dan auditor memeriksa → Frontend Engineer memperbaiki temuan → Code Reviewer melakukan pemeriksaan akhir.

Jangan menjalankan beberapa agent penulis pada file yang sama secara bersamaan. Itu menambah konflik, bukan otomatis menambah kualitas.

---

## A. Pasang ke Codex

### Pilihan 1 — hanya untuk satu proyek (disarankan)
Salin folder `.codex` dari paket ini ke root proyek kamu. Hasilnya:

```text
project-kamu/
├── .codex/
│   ├── agents/
│   │   ├── codebase_explorer.toml
│   │   ├── frontend_engineer.toml
│   │   ├── ui_ux_auditor.toml
│   │   ├── accessibility_auditor.toml
│   │   ├── qa_tester.toml
│   │   └── code_reviewer.toml
│   └── config.toml
└── ...
```

Jika proyek sudah punya `.codex/config.toml`, jangan timpa. Gabungkan bagian `[agents]` secara manual.

### Pilihan 2 — tersedia untuk semua proyek
Salin enam file `.toml` ke:

```text
%USERPROFILE%\.codex\agents\
```

Jika folder belum ada, buat sendiri. Pengaturan `max_concurrent_threads_per_session` dapat ditambahkan ke `%USERPROFILE%\.codex\config.toml`, tetapi gabungkan dengan konfigurasi yang sudah ada, jangan mengganti seluruh file.

### Cara memanggil
Buka proyek di Codex, lalu minta secara eksplisit, misalnya:

```text
Gunakan codebase_explorer untuk memetakan struktur proyek dan file yang
terkait dengan halaman dashboard. Jangan ubah file dulu. Laporkan temuan
dengan path file dan risiko.
```

Untuk pekerjaan fitur:

```text
Gunakan codebase_explorer untuk investigasi awal. Setelah laporannya,
delegasikan implementasi hanya kepada frontend_engineer. Setelah selesai,
jalankan qa_tester, ui_ux_auditor, accessibility_auditor, dan
code_reviewer untuk pemeriksaan. Tunggu semua hasil dan perbaiki temuan
yang valid. Jangan ubah area di luar scope.
```

Codex dapat memakai custom agent project-scoped dari `.codex/agents/`. Subagent mewarisi sandbox dan izin dari sesi induk; instruksi “jangan edit” bukan pengganti sandbox read-only. Periksa permintaan izin sebelum menyetujuinya.

---

## B. Pasang ke OpenCode

Salin folder `.opencode` dari paket ini ke root proyek:

```text
project-kamu/
├── .opencode/
│   ├── agents/
│   │   ├── codebase_explorer.md
│   │   ├── frontend_engineer.md
│   │   ├── ui_ux_auditor.md
│   │   ├── accessibility_auditor.md
│   │   ├── qa_tester.md
│   │   └── code_reviewer.md
│   └── opencode.jsonc
└── ...
```

Jika root proyek sudah punya `opencode.json` atau `opencode.jsonc`, jangan membuat konfigurasi kedua dengan nama berbeda tanpa memeriksa cara OpenCode memuat config. Gabungkan isi `opencode.jsonc` paket ke konfigurasi yang ada.

Mulai ulang sesi OpenCode atau buka sesi baru. Agent akan muncul sebagai subagent. Bisa dipanggil dari agent utama, misalnya:

```text
Use @codebase_explorer to map the project. Do not edit anything.
```

Atau:

```text
Use @frontend_engineer to implement the agreed change. Then ask
@qa_tester, @ui_ux_auditor, @accessibility_auditor, and @code_reviewer
to inspect the result. Only frontend_engineer may modify project files.
```

Subagent OpenCode memakai model sesi induk kecuali model khusus dikonfigurasi. Paket ini sengaja tidak mengunci model/provider agar bisa mengikuti provider yang sudah kamu pasang.

---

## C. Prompt kerja siap pakai

### 1. Audit sebelum mengubah
```text
Audit proyek HTML/CSS/JavaScript ini. Gunakan codebase_explorer,
ui_ux_auditor, accessibility_auditor, dan code_reviewer secara paralel
untuk investigasi read-only. Jangan edit file. Kelompokkan temuan menjadi
critical, high, medium, low; sertakan path dan bukti.
```

### 2. Implementasi fitur
```text
Implementasikan [FITUR] pada [HALAMAN/AREA]. Pertama petakan file yang
terkait dan kontrak perilaku saat ini. Pertahankan struktur, gaya, dan
dependensi yang sudah ada. Hanya frontend_engineer yang boleh mengedit.
Jangan melakukan refactor luas. Setelah implementasi, minta QA dan auditor
memeriksa hasil. Perbaiki hanya temuan yang terbukti.
```

### 3. Perbaikan bug
```text
Investigasi bug [DESKRIPSI]. Jangan menebak. Reproduksi atau telusuri
kondisi pemicunya, tunjukkan file dan baris terkait, lalu usulkan akar
masalah. Setelah disetujui, lakukan patch sekecil mungkin dan validasi
bahwa tidak ada regresi.
```

### 4. Pemeriksaan akhir
```text
Lakukan pemeriksaan akhir tanpa mengubah kode: validitas struktur HTML,
konsol JavaScript bila browser tersedia, responsive layout, aksesibilitas,
tautan/aset yang rusak, dan regresi. Jalankan hanya perintah test yang
memang tersedia di proyek. Jangan mengarang hasil test.
```

---

## D. Prinsip kualitas dan batasan

- Baca `AGENTS.md` sebelum mulai; tambahkan ke root proyek jika ingin instruksi bersama untuk Codex dan OpenCode.
- Jangan mengasumsikan proyek memakai framework, bundler, package manager, atau test runner tertentu.
- Periksa `package.json`, README, struktur file, dan script yang benar-benar tersedia sebelum menjalankan perintah.
- Jangan menghapus, mengganti, atau memindahkan file tanpa alasan dan persetujuan yang jelas.
- Jangan mengubah API, konfigurasi deployment, kredensial, atau file `.env`.
- Jangan menyatakan build/test berhasil jika perintah tidak dijalankan atau gagal.
- Untuk screenshot/visual QA, gunakan browser tooling yang memang tersedia. Agent tidak otomatis mendapat browser.
- Buat commit atau backup sebelum perubahan besar.

## E. Catatan kuota

Lebih banyak agent tidak berarti model utama menjadi lebih pintar atau kuota bertambah. Setiap subagent dapat menambah penggunaan model. Untuk menjaga efisiensi sekaligus kualitas:
1. tugas kecil: gunakan agent utama saja;
2. tugas menengah: Explorer → Frontend Engineer → Reviewer;
3. tugas besar: Explorer + dua auditor read-only paralel, satu implementer, lalu QA/reviewer.

Paket ini tidak mengubah batas pemakaian akun Codex atau kuota provider OpenCode.
