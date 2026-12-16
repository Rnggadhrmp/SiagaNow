# Remaining Issues & Known Constraints — SiagaNow

Updated: 2026-12-13

## Resolved in This Session
1. **Website Microcopy Contrast & Size**: Eliminated `9px`–`10px` metadata across homepage cards and shared footer; upgraded to ≥ `12px`–`13.5px` with WCAG AA contrast.
2. **Homepage Hero & Frosted Scenic Harmony**: Replaced stark white hero strip with deep-forest scenic command banner and restored frosted translucent grouping frames over the West Sumatra mountain landscape.
3. **Public & Resident Sub-Page Consistency**: Unified News, Profile (eliminated redundant double dark header), Notifications, Report Status (frosted back-pill + semantic status borders), Education, and Statistics under the shared design system.
4. **Admin Dashboard Maturity & Form Alignment**: Upgraded command center sidebar, sticky topbar, deep-forest dashboard banner, amber urgent KPI highlight (`Menunggu tindak lanjut`), audit action tags, semantic status pills, and fixed `.form-grid` `align-items: start` input stretch next to `<textarea>`.
5. **Flutter Android Visual Polish & Forecast Overflow**: Removed Material 3 muddy gray shadows on transparent `OutlinedButton`/`TextButton`/`IconButton`, upgraded Home warning card button and alignment, structured AI Flood Detection status pill & simulation banner, aligned Emergency Contacts / Notifications / Evacuation Detail screens, and fixed a 3.0 px overflow on Home's horizontal weather forecast rail.

## Preserved Production & Environment Constraints (Intentional / Out of Scope)
1. **Live External Providers in Isolated Demo**: BMKG/BNPB live HTTP requests return local demo/fallback states in the isolated runtime; weather stays honestly labeled `Data contoh` / `simulasi` or `Tidak tersedia`.
2. **AI Flood Detection Weights**: No evaluated production `.pt`/`.onnx` YOLO model weights are configured; `UNKNOWN` / `SIMULASI` / `Data kedaluwarsa` disclosures remain explicit.
3. **Firebase Messaging (FCM)**: Client Firebase credentials remain unconfigured; real device FCM push delivery is unverified.
4. **Risk Check Scoring (A-01)**: Backend risk assessment stores receipts honestly without fabricated hazard scores.
5. **Physical Android Handset**: Live mobile visual verification was performed on isolated Android Emulator API 37 (`1080×2400`); physical handset verification remains separate.
6. **Full 690-Test Laravel Re-Run After Final 1-Line Fix**: Initial full 690-test run passed 689/690; after fixing the single `DemoNewsTest` failure, a 41-test focused suite (`DemoNewsTest`, `NewsNavigationTest`, `HomepageDataIsolationTest`, `AdminDashboardTest`) passed 41/41 (556 assertions). Re-running the full 690-test suite is recommended before any release tag.
