# SiagaNow — Shared Project Context

This file is the shared product and cross-platform context for the two SiagaNow repositories. Source code, current Git state, and implementation records remain the authority for current behavior; verify them before implementation.

## Repositories and architecture

- Laravel web/backend repository: `C:\College\SiagaNow`. It uses Laravel 13 and PHP 8.3, with Blade, Vite, Tailwind CSS, and Leaflet. It contains the public website, REST API, database layer/migrations, Laravel-backed admin dashboard, and the flood-webcam FastAPI integration.
- Flutter/Android repository: `C:\College\SiagaNowMobile`. It is a separate Flutter/Dart project with Android platform configuration, mobile screens/services/tests, API integration, and optional Firebase Messaging/local notifications.
- The Laravel admin dashboard is implemented with Laravel routes, authentication and permission middleware, controllers/services, and Blade views under `resources/views/admin`; it is not a separate SPA.
- The flood webcam inference service is under `ai-flood-service/` in the Laravel repository. The Android client consumes Laravel APIs; do not assume the phone performs YOLO inference.
- Inspect each repository's own `AGENTS.md` and implementation records. Laravel records are `IMPLEMENTATION_STATUS.md` and `IMPLEMENTATION_PROGRESS.md`. Mobile records are `STATUS_IMPLEMENTASI.md` and `IMPLEMENTATION_PROGRESS.md`.

## Product purpose and safety

SiagaNow is an academic disaster-information and preparedness project. Do not imply formal deployment, public-safety certification, or validated emergency operations without evidence.

Preserve existing data provenance, source labels, timestamps, warnings, disclaimers, simulation disclosures, and `unknown`/unavailable states. Do not fabricate official alerts, statistics, shelters, routes, news, measurements, or attribution. An unavailable value is not zero or safe/normal.

## Design references and identity

Primary layout and information-architecture references:

- https://www.figma.com/design/oI0ydZ0oZQnMYsKBDVn6T2/APK-BENCANA?node-id=1-3
- https://www.figma.com/design/oI0ydZ0oZQnMYsKBDVn6T2/APK-BENCANA?node-id=1-4

Figma is the primary design reference. EcoBuild is style inspiration only; do not copy its content or force its layout onto SiagaNow.

Preserve the forest-green/mint identity, readable contrast, accessible focus and keyboard behavior, mobile usability, and restrained paper/mint surfaces. On the website, keep the scenic background continuous and the shared footer in normal document flow. Pages may have different layouts when their purpose differs.

## Preparedness destinations

The “Informasi & Kesiapsiagaan Bencana” area includes these eight destinations and the menu grid itself:

1. Zona Rawan & Evakuasi
2. Cek Risiko Rumah
3. Informasi Bencana Banjir
4. Informasi Tanah Longsor
5. Statistik Kejadian
6. Panduan Kesiapsiagaan
7. Berita Kebencanaan
8. Laporkan Kejadian

## Product decisions

- The donation feature was deliberately removed from web and mobile navigation/screens. Do not reintroduce donation menus, pages, routes, or flows unless the user explicitly requests it. Historical database tables/models/migrations may remain.
- Retain current unavailable, demo, and simulation states. Do not represent example data as verified official data.
- A menu item or screen does not prove that its underlying data source or operation is available.

## AI / YOLO and notifications

- The webcam flood-awareness pipeline is a prototype/simulation integration. The FastAPI service expects local YOLO weights; project records report no usable `.pt`/`.onnx` weights or evaluated dataset, and the expected model is not configured. Keep `MODEL_NOT_CONFIGURED`/UNKNOWN behavior accurate.
- Water-level calibration, severity thresholds, and confidence values are not official hazard levels. Do not invent accuracy, precision/recall, latency, calibration results, or field validation.
- Project records report that physical calibration/model validation and Firebase credentials/client configuration are unavailable. Do not claim real FCM delivery or device receipt from mocked tests, local notifications, or provider acceptance.
- Keep manual flood events and webcam/YOLO events clearly distinguished. All manual/demo notifications must retain their simulation labeling and demo-topic restrictions.
- Camera access must be visible and intentional. Respect permissions and lifecycle; do not retain or upload frames beyond the existing authorized flow.

## Cross-platform integration

- Laravel owns the API contract in `routes/api.php`, controllers/services, and `docs/API_CONTRACT.md` when present. Before changing a contract, inspect every affected consumer, especially Flutter's API service and notification parsing.
- Preserve authentication/authorization, request and response fields, error/status semantics, provenance, and simulation labels. Coordinate changes across repositories; do not silently change only the server or only the client.
- Mobile authentication uses the Laravel Sanctum mobile-token flow where configured. Do not expose tokens or private data in logs, screenshots, documentation, or examples.
- Keep web/admin, mobile UI, and AI service responsibilities distinct unless the task states a cross-platform dependency.

## Current implementation handoff

- The latest recorded Laravel visual task is **B-04.1.18 — Disaster Preparedness Guide Visual Refinement (3 December 2026), COMPLETE**.
- Its previously outstanding six-width review (1440, 1024, 768, 390, 360, 320px) and footer inspection were completed on 4 December 2026 in Chromium using emulated widths in same-origin iframes; no source change was needed and no responsive defect was found. The method's limits (Chromium only, no physical device) are recorded in the implementation records.
- Observations deferred to the audit: at 320px the shared footer spans 296px while `main.content` is 248px, and shared-footer links are 17-22px tall with 9-10px microcopy.
- **B-04.1.14.1 — News Listing Final Visual Refinement remains PARTIAL** after a 4 December 2026 re-verification: the six-width responsive acceptance (1440/1024/768/390/360/320) now passes in Chromium and a 768px layout crush (image frame squeezing the text column to 68px) was fixed in `public/css/siaganow-design.css`. The featured image is still unavailable because `storage/app/public/news/` is absent and `public/storage` is unlinked; the recorded `/storage/...` HTTP 403 comes from the framework's `storage.local` route serving the private `local` disk when no `public/storage` static file exists. Restoring the image needs the original asset and a deployment-time `php artisan storage:link`, neither of which was performed. Published `source_name` also remains double-encoded in the database (a data-quality item, not changed). Do not claim the featured image itself is resolved.
- **B-04.1.19 — Global Design Consistency Audit: audit phase PARTIAL (4 December 2026).** Report: `docs/B-04.1.19_GLOBAL_DESIGN_AUDIT.md`. All 10 public rendered pages plus login/register were measured at 1440/1024/768/390/360/320 in Chromium via same-origin iframes; five authenticated pages were source-audited only (guests receive the login view and no credentials/data writes were permitted). 18 findings (P0 0, P1 0, P2 7, P3 11). Highest priority: the global Escape handler refocuses the Other trigger even when closed; shared-footer 10px microcopy at 4.13–4.41:1 and 17px link targets; 35px auth buttons; low-contrast gold focus ring; auth-only Cek Risiko/Report shown to guests; news-detail header/main/footer misalignment; unbranded 404; Statistik Kejadian disabled in the menu but routed and footer-linked. No UI fixes were applied. The next step is the proposed implementation batches, starting with shared keyboard/accessibility fixes; do not begin implementation until explicitly assigned.
- **B-04.1.19.1 reconciliation (4 December 2026): audit remains PARTIAL with corrected counts and classifications.** Canonical: 16 user-facing GET routes = 10 public (including login/register) + 6 authenticated; 10 rendered routes × 6 widths = 60 page-width measurements; 6 authenticated routes source-only. Anonymous requests to authenticated routes serve the login view with HTTP 200 (not a redirect) and are not counted as inspection. WCAG 2.2 re-check: G-06 is a confirmed SC 1.4.11 failure (real focus-ring ratios 1.79:1 / 1.48:1 / 2.9:1) and is now P1; G-01 is a confirmed functional keyboard defect (Escape refocuses Other when closed, P2); G-03 footer contrast failure was rejected (pixel-sampled 6.85–9.7:1, only 10px readability remains); G-04 passes SC 2.5.8 spacing; G-05 passes 24×24; G-07/G-08 are visual inconsistencies; G-09/G-12/G-14/G-15/G-16 are technical debt/usability; G-10 is a product decision. Revised totals: 18 findings — P0 0, P1 1, P2 1, P3 16. Earlier P2 7/P3 11 and 12-page/72-measurement totals are superseded. Authenticated pages still require an authorized interactive login by the user. No UI fixes were implemented during that audit.
- **B-04.1.20 — Shared Keyboard and Focus Accessibility Refinement: COMPLETE (4 December 2026).** G-01: the Other-menu Escape handler now acts only when the menu is open (`aria-expanded="true"`), then closes it and returns focus to the trigger; it no longer moves focus when the menu is closed or another component consumes Escape. G-06: replaced the single low-contrast gold outline with a dual-tone 3px focus ring — paper inner `outline` plus forest-deep outer `box-shadow`, with a `forced-colors` fallback. Verified with real keyboard focus: navbar 11.54:1, login input 9.74–11.77:1, footer 5.17–5.22:1, login submit 10.38:1; no layout shift, clipping, or overflow at 1440/1024/768/390/360/320. Regression: 99/99 tests (1026 assertions), `npm run build` and `git diff --check` exit 0. Files: `partials/other-menu.blade.php`, `public/css/siaganow-design.css`. B-04.1.19/B-04.1.19.1 remain PARTIAL for authenticated coverage and device/screen-reader checks; B-04.1.14.1 remains PARTIAL.
- **B-04.1.20.1 — Authentication Page Footer Refinement: COMPLETE (4 December 2026).** Login and Register now use a dedicated minimal footer (`partials/auth-footer.blade.php`): one centered copyright line with a dynamic year, 13px, 41px tall, no logo/links/columns, on a subtle translucent paper band. Verified contrast 8.63–9.15:1. The auth card is centered in the space above the footer with `100dvh` body sizing; Login does not scroll where content fits, Register scrolls naturally without clipping, and no horizontal overflow occurs at 1440×900, 1366×768, 1024×768, 768×1024, 390×844, 360×800, 320×568, or 844×390 landscape. Standard non-auth pages keep the full shared footer. B-04.1.19/B-04.1.19.1 remain PARTIAL; B-04.1.14.1 remains PARTIAL.
- **B-04.1.20.2 — Login and Register Visual/UX Refinement: COMPLETE (4 December 2026).** Auth pages now use consistent Indonesian copy (Masuk/Kata Sandi/Daftar; Daftar Akun/Konfirmasi Kata Sandi), a 920×460 two-panel desktop card with 46px inputs and full-width primary buttons, an outlined secondary action, no embossed text shadows, and a compact mobile layout that prioritizes the form. Password fields have accessible independent show/hide toggles (40×40, Indonesian labels, `aria-pressed`, value/focus preserved). The minimal footer band is now deep green `rgba(6,75,61,.88)` with `#f0faf4` text (contrast 8.40–8.77:1), 41px tall. Verified at 1440×900, 1366×768, 1024×768, 768×1024, 390×844, 360×800, 320×568, and 844×390 with no horizontal overflow; Login avoids scrolling where it fits and Register scrolls naturally. A password-wrapper selector bug was found and fixed. Tests 99/99 (1037 assertions), build and diff check pass. B-04.1.19/B-04.1.19.1 remain PARTIAL; B-04.1.14.1 remains PARTIAL.
- **B-04.1.21 — Authenticated Page Coverage and Visual Audit (4 December 2026).** An authorized user login enabled visual inspection of `/risk-check`, `/report`, `/report/status`, `/profil`, `/notifications`, and `/notifications/{event}` at 1440×900, 1024×768, 768×1024, 390×844, 360×800, and 320×568. No horizontal overflow; shared header/footer, scenic background, headings, and focus ring are consistent. Report Status was empty for the account, notifications had one already-read simulation alert, and the notification detail was non-mutating (read count unchanged). Key gaps: Risk Check results are placeholder (no scoring; A-01), Report is very long on mobile, notification detail is a state-changing GET, risk location actions write warning rows before save, Profile has no edit route, and Report Status lacks detail/status differentiation. The full report is `docs/B-04.1.21_AUTHENTICATED_PAGE_AUDIT.md`. B-04.1.19/B-04.1.19.1 remain PARTIAL for device/screen-reader and unavailable-data-state checks; B-04.1.14.1 remains PARTIAL. Audit-only: no source changes, no business-data writes, no tests run.
- **B-04.1.22 — Global Visual Design System Foundation and Pilots: COMPLETE (4 December 2026).** Added a reusable token foundation and anonymous `page-intro` component, then piloted the approved Login/Register direction on `/risk-check` and `/report`: forest→emerald gradient introductions, neutral/mint panels, 46–50px controls, 10–18px radii, restrained shadows, and compact mobile spacing. Risk Check keeps semantic BMKG warning colors and unavailable-result copy; Report keeps its full workflow and does not use a wizard. No horizontal overflow at seven widths; mobile heights reduced; focus ring 9.74:1; G-01 preserved; unrelated Home/News/Guide/Profile/Login/Register unchanged. Design system reference: `docs/SIAGANOW_DESIGN_SYSTEM.md`. Backend gaps from B-04.1.21 remain (risk results, notification GET, warning writes, profile edit, report status, casualty zero); A-02 is only partially mitigated and A-03 unchanged. Tests 99/99 (1037 assertions), build and diff check pass. B-04.1.19/B-04.1.19.1 and B-04.1.14.1 remain PARTIAL.
- **B-05 — Backend Completion and Integration Audit: COMPLETE (audit phase, 4 December 2026).** Read-only, documentation-only backend audit. Reports: `docs/BACKEND_COMPLETION_AUDIT.md` and `docs/BACKEND_IMPLEMENTATION_ROADMAP.md`. Revalidated A-series findings at source and added a BC-series backlog (26 findings, no P0). Confirmed: risk scoring is a placeholder (A-01); notification detail is a state-changing GET (A-04); weather-warning lookup performs `updateOrCreate` writes + outbound BMKG on every map/geocode/geolocation action (A-05); report status is undifferentiated (A-07); the web report form still hardcodes casualty `value="0"` (A-08, backend already distinguishes null/zero); unread counter is uncapped vs a 100-item list (A-13). AI (webcam + report) and FCM are inert/unconfigured; statistics are always simulation/unavailable; family-reminder delivery is data-only. Verified test baseline 99/99 (1037 assertions), `git diff --check` clean. First implementation batch (dependency-free): A-04 → A-13 → A-08 → A-05; A-01 blocked on a product/scientific methodology decision. No application changes.
- These are documented project records, not a claim that this context update performed mobile, model, or database validation. Re-check current source and Git state before acting.

