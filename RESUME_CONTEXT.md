# Resume Context — SiagaNow Exhibition Redesign

Updated: 2026-12-13

## Current State: EXHIBITION-READY
- **Laravel Public Website & Admin Dashboard** (`C:\College\SiagaNow`): Redesigned, synced to isolated `demo11` runtime (`http://127.0.0.1:18712`), verified across 135 Chrome CDP viewport renders (0 overflows), Vite built, 52/52 Node tests pass, 41/41 focused PHPUnit pass (closing the 1 failure from the 689/690 full run).
- **Flutter Android Application** (`C:\College\SiagaNowMobile`): Redesigned, `flutter analyze --no-pub` 0 issues, 278/278 Flutter tests pass, staged exhibition debug APK built (`SHA-256: 37DA5D13E4273D24D85FE592D460FC4A45DA6485D6CE54061813BAD8640007E2`), installed and visually verified on `emulator-5554` (API 37, `1080×2400`) across Onboarding, Home (top/middle/bottom, 0px overflow), Rute, Laporan, Notifikasi, and Darurat.
- **Safety Guarantees**: Port `8000` and its active database/storage were NEVER accessed or modified. No Git commits, pushes, resets, or destructive database operations were performed. All pre-existing Batch 12 / FE-01 changes and Codex documentation were preserved.

## Live Exhibition Launch Reference
- Isolated Web & API: `http://127.0.0.1:18712` (currently active daemon; restartable via `C:\College\SiagaNow\scripts\demo11\demo11.ps1`).
- Isolated Admin Dashboard: `http://127.0.0.1:18712/admin` (`admin@siaganow.example.test`, password stored locally in `$env:TEMP\siaganow-demo11\private\demo.password`).
- Isolated Resident Web/Android Account: `resident@siaganow.example.test` (same local demo password).
- Installed Exhibition Android App on `emulator-5554`: `com.example.siaga_now_mobile.exhibitiondemo/com.example.siaga_now_mobile.MainActivity`.

## Exact Next Optional Action (If Needed)
- Run a final full 690-test `php artisan test` pass before tagging a release, and optionally test on a physical USB-connected Android device using the procedure in `artifacts/FE01/ANDROID_ENVIRONMENT_REPORT.md`.

## Mobile content synchronization · 14 December 2026

Start with MOBILE_CONTENT_PROGRESS.md and TEST_RESULTS.md in the Laravel root. Both source trees are on main with substantial pre-existing uncommitted edits. No commits or deployment. Preserve these changes. The ZIP contains current source files for the touched paths only. Compare against the working trees before applying anything.

1. The approved server is http://127.0.0.1:18712. Check the demo11 process identity, router and storage guards in scripts/demo11 before using it. It uses the owned TEMP/siaganow-demo11/laravel copy, demo.sqlite and isolated storage. The Sync action includes migrations. For source-only updates stop the owned demo, copy changed Laravel app, resources and routes files to matching relative paths, then use ./scripts/demo11/demo11.ps1 -Action Start. Do not run migrations or seeders for this change.
2. Edit resources/content/preparedness.json once and copy it to ../SiagaNowMobile/assets/preparedness.json before building. Match the two files with Get-FileHash and check the review date and references. Keep existing section positions for the three Blade templates. The server resource is preferred, with the reviewed bundled edition used if unavailable.
3. Use the exact APK command in TEST_RESULTS.md from the Flutter repository. Keep its demo flags. The APK is in build/app/outputs/flutter-apk/app-debug.apk. Install only on the demo emulator. Demo shelter labels are mandatory. The emulator used a distant simulated GPS location, so Padang distances can be large.
4. Remaining checks are in REMAINING_BLOCKERS.md. No credential, account session, database file or secret is required from this package.
