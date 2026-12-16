# Test & Verification Results — SiagaNow Exhibition Redesign

Updated: 2026-12-13

## 1. Automated Tests & Static Analysis

| Suite | Command | Result | Details |
|---|---|---|---|
| Vite Production Build | `npm run build` (`C:\College\SiagaNow`) | **PASS** | Exit 0 in 616 ms (`public/build/manifest.json` + assets) |
| Node Browser Tests | `node --test tests/browser/*.test.cjs` | **PASS** | 52 / 52 passed (316 ms) |
| Laravel PHPUnit (Full Run) | `php artisan test` (SQLite `:memory:`) | 689 / 690 initial | 1 failure: `DemoNewsTest::test_dashboard_header_can_open_the_public_news_page` (`substr_count === 1` for `/berita-kebencanaan` link) |
| Laravel PHPUnit (Post-Fix Focused) | `php artisan test tests/Feature/DemoNewsTest.php tests/Feature/NewsNavigationTest.php tests/Feature/HomepageDataIsolationTest.php tests/Feature/AdminDashboardTest.php` | **PASS** | 41 / 41 passed, 556 assertions (exit 0) |
| Flutter Static Analysis | `flutter analyze --no-pub` (`C:\College\SiagaNowMobile`) | **PASS** | 0 issues found (31.2s) |
| Flutter Unit & Widget Suite | `flutter test --no-pub` (`NO_PROXY=127.0.0.1,localhost,::1`) | **PASS** | 278 / 278 passed (55s) |
| Android Staged Debug APK | `gradlew.bat --offline --no-daemon --max-workers=2 :app:assembleDebug` (isolated stage, `10.0.2.2:18712/api`) | **PASS** | Exit 0 (`BUILD SUCCESSFUL`), final SHA-256 `37DA5D13E4273D24D85FE592D460FC4A45DA6485D6CE54061813BAD8640007E2` |

## 2. Visual & Responsive Verification (Live Isolated Demo Runtime `http://127.0.0.1:18712`)

- **Homepage & Admin Dashboard 6-Width Pilot**: Verified via Chrome DevTools Protocol device emulation at `1920×1080`, `1440×900`, `1024×768`, `768×1024`, `390×844`, `360×800` — **12 / 12 renders, 0 horizontal overflows**.
- **All 14 Public & Resident Website Routes**: Verified at `1440×900`, `768×1024`, `390×844`, `360×800` (`/`, `/maps`, `/berita-kebencanaan`, `/informasi-banjir`, `/informasi-longsor`, `/panduan-kesiapsiagaan`, `/statistik-kejadian`, `/login`, `/register`, `/risk-check`, `/report`, `/report/status`, `/profil`, `/notifications`) — **56 / 56 renders, 0 horizontal overflows**.
- **All 13 Administrator Dashboard Modules + Login**: Verified at `1440×900`, `1024×768`, `768×1024`, `390×844`, `360×800` (`/admin/login`, `/admin`, `/admin/reports`, `/admin/alerts`, `/admin/weather`, `/admin/hazard-zones`, `/admin/shelters`, `/admin/roads`, `/admin/ai`, `/admin/ai/webcam-simulation`, `/admin/flood-simulations`, `/admin/news`, `/admin/users`, `/admin/audit-logs`) — **67 / 67 renders, 0 horizontal overflows**. Caught and fixed `.form-grid` `<input>` vertical stretch next to `<textarea>` on `/admin/flood-simulations`.
- **Android Emulator (`emulator-5554`, `sdk_gphone64_x86_64`, API 37, `1080×2400`)**: Installed staged exhibition APK (`com.example.siaga_now_mobile.exhibitiondemo`) talking to `http://10.0.2.2:18712/api`. Visually inspected Onboarding, Home (top, middle, bottom), Rute Evakuasi (live Padang OSM tiles + simulation shelter pins), Laporkan Bencana, Notifikasi, and Kontak Darurat. Caught a 3.0 px vertical overflow in the horizontal weather forecast rail on Home bottom, increased rail height (`126` → `162`) with ellipsis, rebuilt APK, reinstalled, and re-verified 0 px overflow.

## Mobile content synchronization · 14 December 2026

**Verified for the isolated demo.** The following runs overlap. Do not add their counts.

| Check | Result |
|---|---|
| php vendor/bin/phpunit --filter 'Flood|Report|MobileApi|HomepageDataIsolation|Notification|AdminDashboard|ResidentGuides|News|Shelter|ApiSecurityMatrix|Family' --no-progress | 397 passed, 4,385 assertions. SQLite in memory before the final catalog and zone additions. |
| php vendor/bin/phpunit --filter 'ResidentGuides|News|Hazard|Shelter|MobileApi|ApiSecurityMatrix' --no-progress | 159 passed, 1,493 assertions after pagination and the zone endpoint. |
| flutter analyze --no-pub | Exit 0, no issues. |
| flutter test --no-pub --reporter expanded | Exit 0, 282 passed. Includes 15 Menu targets, offline guide data, secure checklist write/read/reset, receipt integrity, notifications, shelter navigation, family and role-specific states. |
| flutter build apk --debug --no-pub --dart-define=SIAGANOW_API_URL=http://10.0.2.2:18712/api --dart-define=SIAGANOW_SHARED_DEMO_SHELTERS=true | Exit 0 with TEMP and TMP set to the mobile .tmp directory. APK installed using adb -s emulator-5554 install -r. Offline JSON matched Laravel byte for byte in both source and APK. |
| Demo REST | 59 published articles (50+9), three simulated shelters, eight guide topics, simulated Belakang Pondok forecast, empty roads, public alerts and zones. Guest GET /api/flood-detections 401 and normal resident 403. |
| Synthetic write check | On the approved SQLite demo only, multipart illustrative JPEG submission 201, identical UUID replay 200 with same ID, submitted status in owner history and empty second account history. No AI or private evidence fields. Group, member and invitation 201, acceptance, membership list, check-in and owner readback 200. Both accounts logged out. |
| Browser | In-app browser 1280×720. Home, news and all three education routes. Checked headings at top and middle, footer positions, guide list counts 20/13/21, page width and corrected punctuation. Public home had no internal confidence. Website showed 59 published articles. |
| Android | Medium Phone API 37 emulator-5554, 1080×2400. Light theme, resident guest views. Screenshots in evidence/android. Confirmed 0→1→1 after reopening→0 after explicit reset. Google Maps opened its welcome screen after simulation confirmation. No navigation started or terms accepted. Map and checklist screenshots span successive builds, including earlier English source statuses translated in the last APK. |
| Limits | No physical phone, live emergency event, live FCM, live model, real calls, or production test. Authenticated report and family writes verified by demo REST and automated tests, not a signed-in emulator journey. |

### Recovered failures

- Initial php vendor/bin/phpunit --filter 'Flood|Report|MobileApi|HomepageDataIsolation|Notification|AdminDashboard' --no-progress exited 2 (294/307). Earlier fixture assumptions exposed webcam notifications, called internal configuration from history, or depended on shared weather config. Corrected tests and scoped exposure, then reran as above.
- flutter test --no-pub --reporter expanded initially exited 1 (276 pass, four failures) with old contact viewport, tab and profile scrolling assumptions. Targeted reruns with test/feature_lifecycle_layout_test.dart test/emergency_contacts_test.dart test/profile_photo_isolation_test.dart exited 1 while resolving async assets, inactive map animations and scroll visibility. Explicit bundled data and bounded map transition checks resolved these. Earlier nine-file AI tests exited 1 for the old history label and then passed 107/107.
- flutter analyze --no-pub initially exited 1 for private API, unused key and braces. Resolved. The build command above initially exited 1 with JDK loopback failure. Using process-local TEMP/TMP resolved it. Gradle warned about future Kotlin plugin support in flutter_timezone. No package updates.
- Initial synthetic REST script exited 1 because it expected 200 for invitation creation. Correct contract is 201. Logged out, repeated with new test users and passed. Four synthetic users and two trial submissions remain in demo storage, with no cleanup or migrations.
- Get-Command adb failed on PATH. Used the Android SDK platform-tools executable. Initial rg glob/brace and Select-Object array probes failed on Windows syntax and were retried using explicit files. Automatic review blocked combined build/install and headless Chrome commands before execution. Separate SDK checks and the in-app browser succeeded after a Chrome connection timeout.
