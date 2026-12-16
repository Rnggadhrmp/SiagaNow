# SiagaNow Agent Pack V2 — Codex + OpenCode

Paket ini merupakan penyempurnaan dari `HTML-Coding-Agent-Pack` yang sebelumnya dipasang. Paket lama berorientasi pada proyek HTML/CSS/JavaScript biasa. V2 disesuaikan dengan arsitektur dan alur kerja SiagaNow: Laravel/Blade, backend/API, database, Flutter Android, admin, dan prototipe AI/YOLO.

## Apa yang diperketat di V2?

- Instruksi proyek dibuat spesifik untuk SiagaNow, bukan template HTML generik.
- Ada tahapan wajib sebelum mengedit: pemeriksaan working tree, pemetaan alur, bukti masalah, rencana file, dan acceptance criteria.
- Satu agent saja yang menjadi penulis untuk satu task; auditor dan reviewer bersifat read-only.
- Ada aturan khusus untuk Laravel/database, API/security, Flutter/Android, UI/UX, dan YOLO.
- Agent dilarang mengarang data, hasil test, hasil screenshot, atau klaim visual.
- Ada perlindungan eksplisit untuk `.env`, database aktif, migrasi destruktif, Git reset/clean/push, dan perubahan di luar scope.
- Riwayat implementasi harus ditambahkan, bukan ditimpa.
- Ada prompt siap pakai untuk audit, implementasi, QA, dan global design audit.

## Isi paket

```text
SiagaNow-Agent-Pack-v2/
├── AGENTS.md
├── SIAGANOW_CONTEXT.md
├── README-ID.md
├── WORKFLOW_CHECKLIST.md
├── PROMPTS/
│   ├── 01-read-only-audit.md
│   ├── 02-web-implementation.md
│   ├── 03-backend-api.md
│   ├── 04-flutter-android.md
│   ├── 05-ai-yolo.md
│   └── 06-global-design-audit.md
├── .codex/
│   ├── config.toml
│   └── agents/
│       ├── codebase_explorer.toml
│       ├── laravel_web_engineer.toml
│       ├── backend_api_engineer.toml
│       ├── flutter_android_engineer.toml
│       ├── ai_cv_engineer.toml
│       ├── ui_ux_auditor.toml
│       ├── accessibility_auditor.toml
│       ├── security_reviewer.toml
│       ├── qa_tester.toml
│       ├── code_reviewer.toml
│       └── siaganow_coordinator.toml
└── .opencode/
    ├── opencode.jsonc
    └── agents/
        ├── siaganow.md
        ├── codebase_explorer.md
        ├── laravel_web_engineer.md
        ├── backend_api_engineer.md
        ├── flutter_android_engineer.md
        ├── ai_cv_engineer.md
        ├── ui_ux_auditor.md
        ├── security_reviewer.md
        ├── qa_tester.md
        └── code_reviewer.md
```

## Cara memasang di Windows

### 1. Backup konfigurasi yang sudah ada

Sebelum menyalin, backup file/folder berikut jika sudah ada:
- `AGENTS.md`
- `.codex/`
- `.opencode/`

Jangan menghapus agent lama sebelum memeriksa apakah masih digunakan.

### 2. Extract paket

Extract ZIP. Salin isi folder `SiagaNow-Agent-Pack-v2` ke root repository:

```text
C:\College\SiagaNow\
```

Hasil minimal:
```text
C:\College\SiagaNow\AGENTS.md
C:\College\SiagaNow\SIAGANOW_CONTEXT.md
C:\College\SiagaNow\.codex\
C:\College\SiagaNow\.opencode\
```

### 3. Penting: gabungkan, jangan timpa konfigurasi lama

Jika `AGENTS.md` sudah ada, gabungkan instruksi yang masih relevan. Hindari dua aturan yang saling bertentangan.

Jika `.codex/config.toml` sudah ada, gabungkan tabel `[agents]`; jangan membuat tabel `[agents]` kedua.

Jika `.opencode/opencode.jsonc` sudah ada:
- Jangan mengganti seluruh file.
- Gabungkan `default_agent`, `permissions`, dan konfigurasi lain dengan hati-hati.
- Jangan membuat duplicate JSON keys.
- Pertahankan konfigurasi provider, model, MCP, plugin, dan permission yang memang sudah dipakai.

### 4. Mulai ulang sesi

- Codex: buka/reload project dan mulai sesi baru agar project instructions serta custom agents dimuat.
- OpenCode: mulai sesi baru dari root repository. Pilih agent `siaganow` sebagai primary jika tersedia.

Codex custom agents berada di `.codex/agents/*.toml`. Setiap file harus mendefinisikan `name`, `description`, dan `developer_instructions`.
OpenCode project agents berada di `.opencode/agents/*.md`; format V2 memakai `mode`, `permissions`, dan Markdown body sebagai instruksi agent.

## Cara kerja yang disarankan

### Task kecil
Gunakan primary agent saja. Jangan memanggil seluruh spesialis untuk mengubah satu label atau memperbaiki satu typo.

### Task menengah
1. `codebase_explorer` — investigasi read-only.
2. Satu specialist writer — implementasi.
3. `qa_tester` — menjalankan pemeriksaan yang tersedia.
4. `code_reviewer` — review diff akhir.

Tambahkan `ui_ux_auditor` atau `security_reviewer` jika memang relevan.

### Task besar / lintas platform
1. Coordinator mengklasifikasikan scope.
2. Explorer memetakan setiap platform dan dependency.
3. Buat rencana terpisah per platform.
4. Kerjakan satu writer pada satu waktu untuk file yang saling terkait.
5. Auditor read-only memeriksa hasil.
6. QA menguji.
7. Reviewer memeriksa diff.
8. Update implementation records.

Jangan menjalankan dua writer secara bersamaan pada file atau area yang sama. Parallel review boleh; parallel editing yang overlap tidak disarankan.

## Batas keamanan yang perlu dipahami

- Instruksi “read-only” pada custom agent Codex bukan pengganti sandbox. Subagent Codex mewarisi sandbox dan approval dari sesi induk. Untuk audit yang benar-benar read-only, gunakan permission/sandbox read-only pada sesi induk.
- OpenCode V2 menyediakan permission rules untuk `read`, `edit`, `shell`, `subagent`, dan aksi lain. Konfigurasi paket meminta approval untuk shell secara default, melarang beberapa operasi destruktif, dan membatasi file `.env`.
- Jangan menyetujui perintah hanya karena agent meminta. Baca command dan targetnya.
- Jangan jalankan migrasi ke database aktif hanya karena automated test gagal.
- Paket ini tidak mengunci model/provider. Agent mengikuti konfigurasi model yang sudah dipakai masing-masing aplikasi.

## Prompt tes setelah instalasi

```text
Read AGENTS.md and SIAGANOW_CONTEXT.md first.

Perform a read-only initialization audit of this repository.
Inspect the current git status and diff, implementation records, project manifests,
Laravel routes, Flutter structure, admin area, and AI/YOLO integration only as needed.

Report:
1. Confirmed project architecture and versions.
2. Current implementation state from the actual records.
3. Latest completed task and next planned task.
4. Existing uncommitted changes that must be preserved.
5. Available build/test commands discovered from project files.
6. Important risks or unknowns.

Do not edit files.
Do not read or print secret values from .env files.
Do not run migrations, seeders, destructive commands, or application-data writes.
Do not commit or push.
Do not claim a check was run unless it was actually executed.
```

## Referensi format resmi

- Codex custom subagents: https://learn.chatgpt.com/docs/agent-configuration/subagents
- OpenCode instructions: https://opencode.ai/docs/instructions
- OpenCode agents: https://opencode.ai/docs/agents/
- OpenCode permissions: https://opencode.ai/docs/permissions/

Paket ini adalah instruksi kerja dan konfigurasi agent. Paket ini tidak memasang dependency, tidak mengubah source SiagaNow, dan tidak otomatis memberikan browser, emulator, MCP, atau akses ke model/provider yang belum dikonfigurasi.