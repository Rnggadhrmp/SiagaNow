# SiagaNow Shared Design System

Version: 2.0 (Exhibition Polish)  
Updated: 2026-12-13  
Platforms: Laravel Public Website, Laravel Administrator Dashboard, Flutter Android Application

---

## 1. Visual Identity & Principles

SiagaNow is a disaster preparedness and early warning platform focused on floods and landslides in West Sumatra, Indonesia. The visual system communicates **safety, trust, preparedness, reliability, accessibility, calmness during emergencies, and professionalism**.

### Core Identity Anchors (Preserved & Refined)
- **Scenic Landscape Continuity**: Public web pages and Android screens retain the West Sumatra misty forest/mountain landscape backdrop (`figma-dashboard-bg.png` / `landscape_background.png` + `header_waves.png`) and the official `siaganow-nature-emblem.png` emblem.
- **Custom Disaster Illustrations**: Preserve the custom warning, weather, soil, and landslide illustrations across web and Android.
- **Frosted Harmony + High-Contrast Paper**: Outer grouping frames use restrained translucent mint/paper (`rgba(230, 246, 238, 0.84)` with subtle rim border) while content cards use crisp white/luminous paper (`#FFFFFF` / `#F8FBF9`) so readability stays ≥ 7:1 even under stressful emergency use.
- **Honest Safety Semantics**: Never represent unknown, unavailable, stale, or simulated disaster data as confirmed safe. Semantic hazard colors are strictly isolated from brand greens.

---

## 2. Color Tokens (Cross-Platform Parity)

| Semantic Role | Hex / Value | Web Token (`siaganow-design.css`) | Admin Token (`siaganow-admin.css`) | Flutter Token (`SiagaNowSurfaceTokens`) |
|---|---|---|---|---|
| Primary Brand Forest | `#064E3B` | `--sn-forest` | `--green` | `forest` |
| Deep Forest (Dark Shell / Footer) | `#05382B` | `--sn-forest-deep` | `--deep` | `forestDeep` |
| Emerald Accent (Hover / Active) | `#047857` | `--sn-emerald` | `--main` | `emerald` |
| Bright Emerald (Subtle Indicator) | `#059669` | `--sn-emerald-bright` | `--emerald-bright` | `emeraldBright` |
| Soft Mint (Active Pills / Chips) | `#D1FAE5` | `--sn-sage` | `--mint` | `mint` |
| Pale Mint (Grouped Surfaces) | `#E9F7F0` | `--sn-surface-mint` | `--pale` | `mintSurface` |
| Luminous Paper (Cards / Canvas) | `#F8FBF9` | `--sn-paper` | `--paper` | `paper` |
| Raised Surface (Primary Cards) | `#FFFFFF` | `--sn-surface-raised` | `--surface` | `raised` |
| Primary Ink (Headings / Body) | `#0F2A24` | `--sn-ink` | `--ink` | `ink` |
| Secondary Muted Ink (Metadata) | `#3E5C52` | `--sn-muted` | `--muted` | `muted` |
| Neutral Hairline Border | `#C7DDD2` | `--sn-line` | `--line` | `border` |
| Danger / Bahaya / Siaga Ink | `#991B1B` | `--sn-status-danger` | `--danger` | `dangerInk` |
| Danger Surface / Border | `#FEF2F2` / `#F5C2C2` | `--sn-danger-bg` / `--sn-danger-border` | `--danger-bg` / `--danger-border` | `dangerSurface` / `dangerBorder` |
| Warning / Waspada / Simulasi Ink | `#854D0E` | `--sn-status-warning` | `--gold` | `warningInk` |
| Warning Surface / Border | `#FFFBEB` / `#EBD18A` | `--sn-warning-bg` / `--sn-warning-border` | `--warn-bg` / `--warn-border` | `warningSurface` / `warningBorder` |
| Success / Terverifikasi Ink | `#065F46` | `--sn-status-success` | `--ok` | `successInk` |
| Success Surface / Border | `#ECFDF5` / `#A7F3D0` | `--sn-success-bg` / `--sn-success-border` | `--ok-bg` / `--ok-border` | `successSurface` / `successBorder` |
| Info / Arsip Resmi Ink | `#0C4A6E` | `--sn-status-info` | `--info` | `infoInk` |
| Info Surface / Border | `#F0F9FF` / `#BAE6FD` | `--sn-info-bg` / `--sn-info-border` | `--info-bg` / `--info-border` | `infoSurface` / `infoBorder` |
| Unknown / Unavailable Surface | `#EEF3F0` | `--sn-unknown-bg` | `--unknown-bg` | `unknownSurface` |
| Keyboard Focus Accent | `#F0B429` | `--sn-focus` | `--focus` | `focusRing` |

### Brand Gradient (Headers & Intro Banners Only)
- `linear-gradient(130deg, #05382B 0%, #064E3B 54%, #0A6B52 100%)`
- Used exclusively for page intro banners, admin operational header, auth hero side panel, and profile/family hero banners. Never used on form inputs, tables, maps, or hazard severity encoding.

---

## 3. Typography Scale

- **Web & Admin Font Stack**: `"Inter", "Segoe UI", system-ui, -apple-system, sans-serif` (zero external CDN dependency for offline/isolated reliability).
- **Flutter Font Family**: `Poppins` (bundled locally in `assets/fonts/Poppins-*.ttf`).
- **Numeric Precision**: Apply `font-variant-numeric: tabular-nums` (Web/Admin) and `FontFeature.tabularFigures()` (Flutter) to all KPI counters, temperatures, coordinates, timestamps, and report IDs.
- **Minimum Legible Size**: `12px` minimum for metadata/badges (eliminating legacy 9px–10px microcopy).
  - Display / Hero H1: `clamp(26px, 3vw, 38px)` (Web), `22–24sp` (Flutter), weight `700–800`, tracking `-0.025em`.
  - Section H2: `18–20px` (Web/Admin), `17–18sp` (Flutter), weight `700`.
  - Card H3: `15–16px`, weight `700`.
  - Body Copy: `14–15px` (Web), `14px` (Admin), `13.5–14sp` (Flutter), line-height `1.55–1.65`.
  - Metadata / Labels / Badges: `12–13px`, weight `600–700`.

---

## 4. Spacing, Radii & Elevation

- **Spacing Scale**: `4 / 8 / 12 / 16 / 20 / 24 / 32 px`.
- **Radii**:
  - Inputs & Buttons: `10px` (Web/Admin), `12px` (Flutter).
  - Standard Cards: `14px`.
  - Grouped Panels & Banners: `16px`.
  - Status Pills / Chips: `999px` (or `8px` for structured metadata tags).
- **Elevation (Restrained)**:
  - Card: `0 2px 8px rgba(5, 56, 43, 0.06)`
  - Hover Card: `0 6px 18px rgba(5, 56, 43, 0.10)`
  - Hero / Intro Banner: `0 12px 32px rgba(5, 56, 43, 0.16)`
- **Touch Targets**: Minimum `44px × 44px` for all primary controls, nav links, mobile buttons, and Flutter interactive controls.

---

## 5. Component Specifications

### Navigation
- **Public Website**: Luminous frosted header (`rgba(248, 251, 249, 0.94)`), brand lockup on left, crisp navigation pills (`Beranda`, `Peta`, `Cek Risiko`, `Lapor`, `Kesiapsiagaan ▾`) + clear account actions (`Masuk` / `Daftar` or `Notifikasi` / `Profil` / `Keluar`). 8-destination preparedness mega-menu preserved with full keyboard Escape/focus compliance.
- **Admin Dashboard**: Deep forest persistent sidebar (`256px` desktop, slide-over drawer ≤ `980px`) with grouped operational sections and active left-accent mint pill. Sticky frosted white topbar with breadcrumb, role/user badge, and logout control.
- **Flutter Android**: Native bottom navigation bar (`Beranda`, `Rute`, `Laporan`, `Notifikasi`, `Darurat`) with `68px` height, crisp forest active indicator pill, and accessible semantics.

### Status Badges & Provenance
- Always pair color with explicit Indonesian text (`WASPADA`, `SIAGA`, `SIMULASI`, `DATA CONTOH`, `TIDAK TERSEDIA`, `KEDALUWARSA`, `TERVERIFIKASI`, `MENUNGGU TINJAUAN`).
- Never omit source attribution (`BMKG`, `BNPB`, `BPBD Sumatera Barat`, `Data contoh`, `Hasil model AI — bukan peringatan resmi`).

### States (Loading, Empty, Error, Offline, Unavailable)
- **Loading**: Restrained skeleton shimmer (respects `prefers-reduced-motion` / `MediaQuery.disableAnimationsOf`).
- **Empty**: Dashed hairline container, clear muted icon well, concise title + next-step guidance.
- **Error / Offline**: Clear semantic danger/warning surface with explicit retry button (`Coba muat kembali`) without fabricating fallback data.
- **Unavailable / Unknown**: Neutral slate-mint badge (`Belum tersedia` / `Unknown`) explaining why data is absent.

### Accessibility
- WCAG AA contrast (≥ 4.5:1 normal text, ≥ 3:1 large text/UI components).
- Dual-tone focus ring (`3px` paper inner + `6px` deep forest outer on light surfaces; `#F0B429` ring on dark surfaces).
- Full `prefers-reduced-motion` compliance across CSS and Flutter.

## DESIGN-01 · Acuan publik per 16 Desember 2026

Bagian ini memperbarui panduan lama hanya untuk web publik dan Android. Acuan visual adalah Beranda yang sedang dikerjakan dengan kontur topografi. Admin tidak berubah.

|Peran|Token CSS|Terang|Gelap|
|---|---|---|---|
|Kanvas|--sn-atmo-base|#F2F7F5|#07110F|
|Kartu|--sn-card-bg|#FFFFFF|#101D19|
|Bidang sekunder|--sn-card-inset-bg|#F3F7F5|#172721|
|Aksi|--sn-forest|#065F46|#20C997|
|Teks|--sn-ink|#102D25|#F0F7F4|
|Metadata|--sn-muted|#526963|#A6BBB3|
|Pemisah|--sn-divider|#E4ECE8|#263A33|
|Garis kartu|--sn-card-border|#0F503C 8%|#6EE7B7 10%|
|Bayangan|--sn-shadow-card|0 4px 16px #00281E 6%|0 4px 16px hitam 18%|
|Footer web|site-footer|#033D2E|#050D0B|

Header C memakai .dash-overview atau .sn-op-header. Gradien dari kartu ke #E7F5EF atau #103329, tepi emerald 10% atau 14%, radius 16 px, ruang 24 × 28 px, jarak aksi 12 px. Di bawah atau sama dengan 960 px aksi turun ke baris berikutnya. Detail artikel, detail notifikasi dan formulir autentikasi mempertahankan judul kontekstual. Gunakan --sn-page-title, --sn-font-body dan --sn-font-display. Status harus menyertakan teks, sumber, waktu dan penanda simulasi sesuai data yang tersedia.

### Komponen dan keadaan

- .sn-op-btn dan .sn-button--primary memakai --sn-forest dan --sn-on-primary. Aksi sekunder mempertahankan teks dan batas, aksi keluar memakai warna bahaya. Aksi kepala 44 px minimum, isian 46 px, radius kontrol 10–12 px. Batas isian --sn-field-border adalah #6E887F atau #719389. Fokus dua lapis dipertahankan.
- Kartu, pemisah, baris shelter dan tombol pagination dibedakan menurut fungsi. Garis kiri dan teks “Belum dibaca” membedakan notifikasi. Peringatan, bahaya, sukses, informasi dan tidak diketahui memakai keluarga token --sn-warning, --sn-danger, --sn-success, --sn-info dan --sn-unknown. Tombol nonaktif tetap mengikuti atribut disabled dan aria-disabled.
- Lebar ≤560 px memakai “Profil” untuk tautan akun. Nama lengkap tetap di halaman profil. Pada lebar ≤1040 px formulir daftar tampil sebelum manfaat. Foto berita 16:10 di daftar dengan object-fit cover, teks judul bisa membungkus.
- Flutter memakai SiagaNowPalette dan ThemeData di lib/core/siaganow_theme.dart. canvas, card, cardElevated, primary, ink, muted dan border mengikuti tabel. Radius kartu 16 dp, kontrol 12 dp, tombol Material dan ikon utama menargetkan 48 dp. Poppins mengikuti skala sistem. Gunakan sectionHeader untuk pengantar ringkas. Lembar dan dialog mengikuti tema. Ilustrasi 990 × 390 tetap sesuai aset topik. Navigasi Beranda, Peta, Darurat, Keluarga, Menu tetap lima tab.
