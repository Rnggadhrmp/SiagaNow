# SiagaNow — Backend Completion and Integration Audit

Status: **COMPLETE (audit phase).** No application implementation performed; documentation only.
Task identifier: **B-05** (Backend Completion and Integration Audit) — next backend task after B-03.4; frontend B-04.1.x work remains deferred.
Date: 2026-12-04
Repository: `C:\College\SiagaNow` (Laravel web/backend). Mobile repo `C:\College\SiagaNowMobile` was not inspected; client-side compatibility is **UNVERIFIED**.

This document supersedes no historical records. It reconciles the A-series findings from `docs/B-04.1.21_AUTHENTICATED_PAGE_AUDIT.md` and adds a new BC-series backend backlog. Source and `git status` were inspected on 2026-12-04; previously documented statuses were re-validated against current source rather than assumed accurate.

---

## 1. Method and evidence

- Read-only investigation. No controllers, models, services, routes, views, tests, or migrations were modified.
- No migrations, seeders, Tinker, writes, live external requests, AI inference, or FCM sends were performed.
- Primary evidence: current source (`routes/`, `app/`, `database/migrations/`, `config/`, `tests/`), `phpunit.xml`, and `composer.json`.
- The full test suite was run once under established isolation (Section 13): **99/99 passed, 1037 assertions, 16.5s, exit 0**.
- `git diff --check` was run; only pre-existing CRLF/LF normalization warnings (no whitespace errors).
- Pre-existing working-tree changes (52 modified + many untracked files, per `git status --short`) were preserved; nothing was committed, pushed, reset, or discarded.

---

## 2. Architecture summary (implemented vs planned)

**Stack (verified):** Laravel `^13.17`, PHP `^8.3`, Sanctum `^4.0`, Blade, Vite, Tailwind, Leaflet. Queue connection `database`; scheduler via `routes/console.php`. A separate FastAPI service `ai-flood-service/` handles flood-webcam inference.

**Implemented (source-verified):**
- **Public web** (`routes/web.php`): home, maps, education pages, news list/detail, login/register/logout, and authenticated `risk-check`, `report`, `report/status`, `profil`, `notifications`.
- **Mobile API** (`routes/api.php`, 33 routes): auth, home/weather/news/shelters/managed-alerts/roads/weather-warning/flood-detections, protected reports, risk-assessments, flood-notifications, and the full family-groups/members/invitations/check-ins/reminders surface.
- **Admin** (`routes/web.php` admin group, 28 permission-gated business mutations): reports (status + AI-verification), alerts, shelters, hazard zones, news, users/roles, roads, AI cameras/detections, webcam controls, manual flood simulation, audit logs.
- **Services:** `BmkgForecastService`, `WeatherWarningController` (BMKG nowcast CAP), `FloodDetectionService`, `FloodAlertEngine`, `FloodPushService` (FCM), `FloodNotificationCenter`, `ManualFloodSimulationService`, `YoloReportAnalysisService` (report-AI), `AdminAuditLogger`.
- **Jobs/queue:** `SendFloodAlert` (database, queue `flood-alerts`, tries 3, claim-once), `AnalyzeReportEvidence` (database, queue `ai`, tries 2). Scheduler: `flood-alert-outbox` every minute (outbox recovery).
- **Schema (20 migrations):** users (+phone/address/account_status), shelters, hazard_zones, disaster_events, weather_warnings, disaster_reports (+nullable casualty migration), risk_assessments, family groups/members (+check-ins/reminders), admin management tables, report_ai_analyses, ai_camera_sources/ai_detections (+webcam water-level), flood_alert_events, flood_alert_event_reads, manual-simulation idempotency.

**Planned / not implemented (do not mistake for built):**
- Risk scoring (no methodology, data, or thresholds — A-01).
- Report-AI inference (external service, disabled by default — Section 6).
- Real flood-webcam inference (no weights — Section 6).
- FCM delivery (credentials not configured — Section 6).
- Family-reminder dispatch (data model only, no job/schedule — BC-01).
- Real disaster statistics (always simulation/unavailable — BC-12).
- Profile editing (A-06).

---

## 3. Feature completeness matrix

Status key: COMPLETE / PARTIAL / PLACEHOLDER / NOT IMPLEMENTED / BLOCKED / UNVERIFIED / NOT APPLICABLE.
"Source" = code present; "Test" = automated test evidence; "Runtime" = exercised/observed at runtime. A feature is not COMPLETE on route/controller/UI existence alone.

| # | Feature | Status | Website | Mobile API | Backend | DB | External | Tests | Missing / next action | Evidence |
|---|---|---|---|---|---|---|---|---|---|---|
| A | Registration & login | PARTIAL | web login/register (no throttle; requires address+terms; no phone-uniqueness) | API register/login (phone-unique; no address/terms; throttled 6/min) | implemented | users table | none | AuthPagesTest, MobileApiTest, ApiSecurityMatrixTest | Contract asymmetry (BC-02); web throttle (BC-03) | `AuthController.php`, `Api/AuthController.php`, `routes/web.php:98-110` |
| B | Profile & account | PARTIAL | read-only `/profil`, logout | `GET /api/user` only | read + logout | users | none | MobileApiTest (me/logout) | No edit/update route (A-06) | `routes/web.php:89-91`, `profil.blade.php` |
| C | Maps & evacuation | PARTIAL | Leaflet map + shelter search | `GET /api/shelters` | search (DB verified + demo simulation fallback; 503 on DB failure) | shelters | OpenStreetMap tiles | MapsShelterTest, ApiErrorContractTest | No real shelter dataset; simulation fallback | `MapsController.php`, `MapsShelterTest.php` |
| D | Location search & geolocation | COMPLETE (source) | map click, Nominatim geocode, browser geolocation | n/a (client-side) | n/a | n/a | Nominatim (client) | none | Geocode/geolocation runtime unverified (no network test) | `risk-check.blade.php` JS, `report.blade.php` |
| E | Flood/landslide risk assessment | **PLACEHOLDER** | Risk Check UI; results "Data belum tersedia" | `POST/GET risk-assessments` (result null) | `RiskCheckController` stores `result=null, status=pending, limitations[]` | risk_assessments | none | RiskCheckTest (authz/invalid coords only) | No scoring methodology/data/thresholds (A-01) | `RiskCheckController.php:12-90` |
| F | BMKG weather & warning | PARTIAL | home/forecast + Risk Check warning panel | `/weather-forecast`, `/weather-warning` | forecast real+cached 45min; warning real CAP polygon, 2min cache | weather_warnings | BMKG API + nowcast RSS (live) | BmkgForecastTest | Warning lookup performs `updateOrCreate` writes on every map click/geocode/geolocation (A-05); reachability unverified | `BmkgForecastService.php`, `WeatherWarningController.php:106` |
| G | Disaster reporting | COMPLETE (core) | form + status list | `POST/GET reports` | validation, private storage, `status=submitted`, aiAnalysis row | disaster_reports + report_ai_analyses | none | DisasterReportTest, MobileApiTest | — | `DisasterReportController.php:38-83` |
| H | Report attachments | COMPLETE | upload (5 files, 10MB, MIME) | multipart (null omitted, zero preserved) | private `local` disk | evidence_paths JSON | none | DisasterReportTest, MobileApiTest, ReportAiAnalysisServiceTest | — | `DisasterReportController.php:44-50` |
| I | AI-assisted report processing | **NOT IMPLEMENTED** | n/a | `ai_analysis` field (pending) | `AnalyzeReportEvidence` + `YoloReportAnalysisService` exist but gated on `yolo_reports.enabled=false` | report_ai_analyses | external YOLO report service (absent) | ReportAiAnalysisServiceTest (service only) | No bundled model; external service/URL/token unconfigured | `YoloReportAnalysisService.php:11-14`, `config/services.php:4` |
| J | Report verification & status | PARTIAL | status pill (single amber), no detail route | `ai_analysis` exposed on API | admin status + AI-verification (decoupled) | disaster_reports.status | none | AdminDashboardTest, DisasterReportTest | Web status undifferentiated (A-07); AI verification does not change report status | `ReportController.php`, `report-status.blade.php` |
| K | Notifications & read state | PARTIAL | list/detail work | `GET flood-notifications`, `POST read` (idempotent) | events + per-user read markers | flood_alert_events(_reads) | FCM (not configured) | NotificationCenterTest | Web detail is state-changing GET (A-04); counter/list cap mismatch (A-13) | `NotificationCenterController.php:24`, `FloodNotificationCenter.php` |
| L | Disaster news | COMPLETE | list/detail | `GET /api/news` | DB published + demo simulation fallback; admin CRUD | news_articles | none | DemoNewsTest, AdminDashboardTest | Featured image blocked by missing asset/link (B-04.1.14.1) | `NewsPublicController.php`, `PublicInfoController.php` |
| M | Preparedness & education | COMPLETE | static pages | n/a | n/a | n/a | none | none | — | `routes/web.php:64-67` |
| N | Disaster statistics | **PLACEHOLDER** | static page | `statistics` field (always simulation/unavailable) | never real DB | none | none | none | Always demo; no real aggregation (BC-12) | `PublicInfoController.php:18-20` |
| O | Admin workflows | PARTIAL | dashboard | n/a | 28 gated mutations + audit | admin tables | none | AdminDashboardTest (18) | No delete/soft-delete (BC-04); unseeded perms (BC-05); HazardZone UI bug (BC-06); simulation not audited (BC-07) | `routes/web.php:117-204` |
| P | Mobile APIs | PARTIAL | n/a | 33 routes | implemented | — | BMKG/FCM/YOLO (partial) | ApiSecurityMatrixTest, MobileApiTest, MobileFamilyRiskApiTest | Envelope inconsistency (BC-13); 3 public endpoints untested (BC-10); client-side UNVERIFIED | `routes/api.php`, `docs/API_CONTRACT.md` |
| Q | Background jobs & scheduled | PARTIAL | n/a | n/a | SendFloodAlert + AnalyzeReportEvidence + outbox scheduler | jobs | queue worker (unverified) | WebcamFloodTest, ManualFloodSimulationTest | Family-reminder dispatch missing (BC-01); runtime worker UNVERIFIED | `routes/console.php:17-22`, `app/Jobs/` |
| R | Legacy / removed | NOT APPLICABLE | n/a | n/a | donation tables/models retained; `DisasterEvent` orphaned | donation_campaigns, disaster_events | none | DonationRemovalTest | Donation feature removed by design; `DisasterEvent` unreferenced (BC-26) | `AGENTS.md`, `DonationRemovalTest.php` |

---

## 4. Risk assessment — A-01 revalidation (HIGH PRIORITY)

**Status: CONFIRMED PLACEHOLDER.** The Risk Check workflow has no scoring at any layer.

- **User input:** coordinates (map click / Nominatim geocode / browser geolocation) plus optional `distance_to_river`, `elevation`, `flood_history`, `landslide_history`, `rainfall_category` (`RiskCheckController.php:32-43`).
- **Geographic information:** coordinates stored as `decimal:7`; no elevation/hazard raster or administrative-unit lookup is used for scoring.
- **Weather information:** separate BMKG nowcast polygon check (`WeatherWarningController`); this is a *weather warning*, not a *risk* calculation (Section 5).
- **Flood/landslide data:** none. No susceptibility, exposure, or vulnerability dataset is referenced.
- **Calculation logic:** none. `store()` writes `result => null`, `status => 'pending'`, and a `limitations` array of "data belum tersedia" strings (`RiskCheckController.php:70-78`).
- **Result generation/display:** `index()` renders a static view; results panel reads "Data belum tersedia" and "skor risiko belum tersedia" (`risk-check.blade.php:637,663,705`). Honest, non-fabricated.
- **Saved/history retrieval:** `indexMobile()` returns owner-scoped history (50 rows); **no web UI renders saved assessments** (web `index()` passes no data).

**Repository does NOT contain:** an approved scoring methodology, a risk dataset, documented thresholds, a flood/landslide calculation service, scientific/official references, validation tests, or an explicit limitation statement beyond the placeholder copy.

**What is needed before any risk-assessment implementation (product decisions + data):**
1. An approved scoring methodology (and its source/reference).
2. Flood and landslide susceptibility/hazard datasets (and license/provenance).
3. Exposure and vulnerability inputs (population/assets) if risk (likelihood × consequence) is intended.
4. Documented thresholds and severity bands, with a decision on whether they are official or demonstrative.
5. Separation of concerns: weather warning (BMKG nowcast), hazard susceptibility, exposure, vulnerability, and composite risk.
6. Validation tests and an explicit limitations statement.

Do **not** invent a formula, thresholds, classification, or official claim.

---

## 5. BMKG and external data integration

- **Weather forecast** (`BmkgForecastService.php`): real BMKG API (`prakiraan-cuaca`), `adm4` from `SIAGANOW_BMKG_ADM4` (default `13.71.01.1001`), 45-minute file cache, `connectTimeout(4)/timeout(8)`. On failure: labeled **simulation** fallback when `demo_mode`, else `unavailable` (503). Attribution preserved; `data_type` actual/simulation/unavailable. **Live reachability UNVERIFIED** (tests use `Http::fake`).
- **Weather warning** (`WeatherWarningController.php`): real BMKG nowcast RSS (`alerts/nowcast/id`) → per-item CAP detail → polygon point-in-polygon. Status `warning_found` / `no_warning_found` / `unknown` (503). 2-minute per-point cache. **Concern (A-05):** the check path performs `WeatherWarning::updateOrCreate(...)` persistent writes and up to 30 nested outbound HTTP calls (8s each) on every map click/geocode/geolocation — before the user saves anything.
- **Provenance discipline is good:** demo weather/statistics/news/shelters all carry explicit "Contoh"/"latihan"/"Simulasi" labels; `demo_mode` defaults true (`config/siaganow.php:4`); `config/flood.php:4` disclaims thresholds as demonstration-only.

---

## 6. AI service integration

Two distinct, both currently inert, AI surfaces:

1. **Flood webcam** (`ai-flood-service/`, FastAPI): the app title is "Webcam Simulation"; ingest payload hardcodes `risk_status: unknown` and `is_simulation: true`. A real YOLO inference path exists but is gated on a local weight file `models/flood.pt` that does **not** exist (`models/.gitkeep` only; `*.pt`/`*.onnx` gitignored; no `datasets/flood/`). Missing model → genuine `MODEL_NOT_CONFIGURED` (never fabricates a measurement). Water-level is deterministic geometric calibration, not ML severity. Calibration and `warning_cm`/`danger_cm` thresholds are unset by default.
2. **Report-AI** (`YoloReportAnalysisService`): an HTTP client to an external `services.yolo_reports.*` endpoint; `enabled=false` by default with unset URL/token. No bundled model. `AnalyzeReportEvidence` is dispatched only when configured AND a photo is attached; otherwise analysis is marked `failed`/`no_supported_image`.

- **Queue/worker:** `SendFloodAlert` (database, `flood-alerts`, tries 3, claim-once `pending→sending`, ambiguous send → `delivery_unknown` not retried); `AnalyzeReportEvidence` (database, `ai`, tries 2, final attempt → `failed`/`yolo_service_error`). Runtime worker presence **UNVERIFIED**.
- **FCM:** topic restricted to `/^siaganow-demo-[…]$/`; every message hard-labeled `[SIMULASI]`; credentials empty → `not_configured` (no send).
- **Tests** are contract tests with synthetic frames/test doubles; they do not prove real weights, inference, or delivery (correctly documented).

**Verdict:** real inference and delivery are **NOT verified** and currently cannot occur (no weights, no credentials, no external report service). This is simulation/prototype, not operational.

---

## 7. Disaster reporting lifecycle — A-07/A-08 revalidation

Trace: **input → validation → persistence → attachments → AI → verification → status → notifications → history**.

| Step | Coverage | Evidence |
|---|---|---|
| Input & validation | COMPLETE (title/lat/lon/date/time/type/damage/description; evidence 5×10MB MIME) | `DisasterReportController.php:40-45` |
| Persistence | COMPLETE (transaction, `status=submitted`, aiAnalysis row) | `:48-60` |
| Attachments | COMPLETE (private `local` disk, cleanup on failure) | `:49-51,62-64` |
| AI processing | NOT IMPLEMENTED (job exists, disabled) | Section 6 |
| Human verification | PARTIAL (admin status + AI-verification, **decoupled**; AI verification does not change report status) | `ReportController.php:47-56` |
| Status updates | PARTIAL (status set valid; web view single amber pill, no detail route) | A-07 |
| Notifications to reporter | **NOT IMPLEMENTED** (no reporter notification on status change) | — |
| User-visible history | PARTIAL (`report/status` list, no detail view; API exposes `ai_analysis`) | `report-status.blade.php` |

**Status vocabulary:** `DisasterReport.status` ∈ {submitted, under_review, verified, rejected, closed} (`ReportController.php:35`). `ReportAiAnalysis.status` ∈ {pending, processing, completed, failed}; `verification_status` ∈ {pending, verified, rejected}. Note the dashboard counts a **non-existent `pending`** report status (BC-15).

**A-07 (CONFIRMED):** web Report Status shows one amber pill for every non-submitted state and no detail/verification/AI state; no reviewer notes surfaced. API is slightly better (exposes `ai_analysis`).

**A-08 (CONFIRMED, partial fix already in backend):** the schema/API distinguish unknown vs confirmed-zero correctly — migration `2026_10_30_000001` made `injured`/`deceased` nullable, and `store()` uses `'injured' => $validated['injured'] ?? null`. **But the web form still hardcodes `value="0"`** and instructs "gunakan 0 jika … belum ada informasi korban" (`report.blade.php:183-186`), so every web submission stores 0 (confirmed-zero), collapsing the distinction. The API path (omit null field) is correct. Fix: remove the hardcoded default and allow blank on the web form.

---

## 8. Notification system — A-04/A-13 revalidation

- **Creation:** `FloodAlertEvent` via `FloodAlertEngine` (webcam/manual simulation).
- **Read state:** per-user `FloodAlertEventRead` markers, `firstOrCreate`.
- **A-04 (CONFIRMED):** web `NotificationCenterController@show` calls `markRead()` on a **GET** (`routes/web.php:94`), so any prefetch/crawler/refresh marks the event read (the API equivalent is correctly a POST). Existing test asserts this write.
- **A-13 (CONFIRMED):** `unreadCount()` counts **all** events; `eventsFor()` caps at **100**. Badge and list can disagree beyond 100 events.
- **Simulation vs operational:** manual events labeled `SIMULASI`; `is_simulation` identifies manual-source events; delivery is in-app feed only (no browser push); FCM not configured.

---

## 9. Admin workflows

**Completable end-to-end via UI:** alerts (create→edit→verify→activate), shelters (create→edit→verify/unverify), roads (create→edit→verify→activate/close), reports (detail→status→AI-review→evidence preview), news (full CRUD + publication), users (suspend/reactivate + role assignment), AI cameras/detections (metadata + verify), webcam controls, manual flood simulation.

**Still require manual DB manipulation or are missing:**
- Deleting alerts/shelters/zones/roads/reports/users/cameras (no `destroy` routes; only news has delete) — BC-04.
- Granting `users.view/users.manage/audit.view/flood.simulate` (never seeded into any role → super-admin only) — BC-05.
- Un-verifying alerts/roads (asymmetric with shelters/zones) and `AlertController@verify` ignoring its payload — BC-16.
- Triggering AI analysis on an existing report (automatic only at submission).

**Data-quality defects:** HazardZone admin views reference a nonexistent `verified` attribute (always "Belum diverifikasi") — BC-06; report `address` referenced but not a column — BC-14; manual flood simulation not admin-audited — BC-07.

---

## 10. Mobile API readiness

- 33 routes inventoried (`docs/API_CONTRACT.md`); Sanctum `mobile` ability + `active.account` enforced; owner scoping on reports/risk/family/notifications verified by tests.
- **Client-side compatibility UNVERIFIED** — `C:\College\SiagaNowMobile` was not inspected in this audit.
- Known gaps: registration contract asymmetry (BC-02); non-uniform JSON envelope (BC-13); `/api/weather-warning`, `/api/managed-alerts`, `/api/affected-roads` untested (BC-10). Nullable-casualty and multipart-null/zero semantics are documented and partially tested.

---

## 11. Database and data-quality findings

- **Casualty nullability** end state is correct; rollback is intentionally guarded when unknown values exist (`2026_10_30_000001:20-22`).
- **No soft deletes** anywhere; **no delete routes** except news (BC-04).
- **`shelters.capacity`** nullable but admin test writes `0` — 0-vs-null ambiguity (BC-18).
- **No DB constraints** on coordinate ranges or unique names for shelters/zones/alerts/roads (BC-19); invalid coordinates possible, filtered only in queries.
- **Status strings are bare literals** — no PHP enums/constants (BC-20).
- **Stale SQL import dumps** at repo root (`siaganow_v2*.sql`) contain only 15 of 20 migrations — missing `flood_alert_events`, `flood_alert_event_reads`, `report_ai_analyses`, webcam columns, idempotency (BC-11).
- **Missing public news asset:** `storage/app/public/news/` absent and `public/storage` unlinked → featured news image 404 (tracked as B-04.1.14.1).
- **`donations.manage` orphaned** and `content-admin` role still named "Admin Konten dan Donasi" (BC-17).
- **`.env.example` `DB_CONNECTION=sqlite`** conflicts with documented MySQL; active DB is **UNKNOWN** (`.env` not read) (BC-21).

---

## 12. Operational readiness

Documented vs verified (no writes performed):

| Prerequisite | Documented | Runtime |
|---|---|---|
| Queue worker (database; `flood-alerts`, `ai`) | required | UNVERIFIED |
| Scheduler (`flood-alert-outbox` every minute) | required | UNVERIFIED |
| `storage:link` + `storage/app/public/news/` | required | **MISSING** |
| BMKG API / nowcast feed | required for forecast/warning | UNVERIFIED (tests faked) |
| FCM credentials | required for push | **not configured** |
| YOLO report service | optional | **disabled** |
| Webcam service (`127.0.0.1:8091`) | required for webcam | UNVERIFIED |
| Flood AI ingest token | required for `/api/ai/detections` | empty in `.env.example` → 503 not_configured |

No `.env` values were read; no secrets are disclosed.

---

## 13. Automated test coverage

Baseline (run this audit): **99 tests / 1037 assertions / exit 0**, isolated to SQLite `:memory:` (`phpunit.xml`), `QUEUE_CONNECTION=sync`, `CACHE_STORE=array`, empty `FLOOD_AI_INGEST_TOKEN`/`FLOOD_WEBCAM_CAMERA_ID`/`FLOOD_FCM_CREDENTIALS`. External services are consistently `Http::fake`/mocked.

**Well-covered:** auth, reports (+casualty null/zero, attachments), family groups/check-ins/reminders, risk authz, flood detection/webcam/manual-simulation/FCM state machine, BMKG forecast, news, shelters, notifications, admin permission matrix (28-route denial + positive flows).

**Gaps:**
- `AnalyzeReportEvidence` job state transitions untested (BC-08).
- Scheduler `flood-alert-outbox` untested (BC-09).
- `/api/weather-warning`, `/api/managed-alerts`, `/api/affected-roads` untested (BC-10).
- No throttle/rate-limit tests (BC-25).
- Family-reminder delivery has no code to test (BC-01).
- Two tests use `Cache::store('file')` (bypass `array`), writing to shared `storage/framework/cache` (BC-23) — minor isolation leak, no app data.
- No browser/E2E suite (Dusk/Nightwatch disabled).

---

## 14. Prioritized backlog (consolidated)

Priority: P0 critical/blocking, P1 core missing, P2 incomplete/integration, P3 maintainability/optional.

**P0 — none identified.** No critical data-integrity or operational blocker was found that corrupts data or blocks the app from running.

**P1 — core missing functionality:**
- **A-01** — Risk scoring: no methodology/data/thresholds/service. *Requires product + scientific decision.*
- **A-08** (raised to P1) — casualty unknown-vs-zero collapsed by the web form default; data-integrity conflation on a core reporting field.

**P2 — incomplete workflows / correctness:**
- **A-04** — notification detail is a state-changing GET.
- **A-05** — weather-warning lookup performs persistent writes + external calls before save.
- **A-06** — profile editing missing.
- **A-07** — report status undifferentiated; no detail/AI-state on web.
- **A-13** — unread counter vs list cap mismatch.
- **BC-01** — family reminder delivery not implemented (data only).
- **BC-02** — registration contract asymmetry (web vs API).
- **BC-03** — no web register/login throttle.
- **BC-04** — no delete routes / no soft deletes.
- **BC-05** — `users.*`/`audit.view`/`flood.simulate` never seeded into roles.
- **BC-06** — HazardZone admin `verified` attribute bug.
- **BC-07** — manual flood simulation not admin-audited.
- **BC-08/09/10** — untested job transitions, scheduler outbox, public endpoints.
- **BC-11** — stale SQL import dumps.
- **BC-12** — statistics always simulation/unavailable (placeholder).
- **BC-13** — non-uniform JSON envelope.

**P3 — maintainability / optional / data quality:**
- **A-02/A-03/A-09/A-10/A-11/A-12/A-14** (frontend/deferred, unchanged from B-04.1.21).
- **BC-14** report `address` not a column; **BC-15** dead `pending` dashboard filter; **BC-16** unverify asymmetry; **BC-17** orphaned donation permission/role name; **BC-18** capacity 0-vs-null; **BC-19** missing DB constraints; **BC-20** no status enums; **BC-21** `.env.example` vs MySQL mismatch; **BC-22** dual freshness windows; **BC-23** test file-cache leak; **BC-24** `account_status` fillable; **BC-25** no throttle tests; **BC-26** orphaned `DisasterEvent`.

---

## 15. Required user/product decisions and external blockers

**Product decisions (needed before implementation):**
1. Risk scoring methodology + datasets + thresholds (A-01).
2. Profile editing scope (A-06).
3. Report status vocabulary + user-facing differentiation + reporter notifications (A-07, J).
4. Delete/soft-delete policy for admin resources (BC-04).
5. Role assignment for `users.*`/`audit.view`/`flood.simulate` (BC-05).
6. Real statistics data source vs continuing demo (BC-12).

**External blockers/data:**
1. Flood-webcam YOLO weights + calibration + thresholds (no `.pt`, unset calibration).
2. FCM service-account credentials.
3. Report-AI (YOLO report) service URL/token/model.
4. News featured-image asset + `storage:link`.
5. Real shelter/statistics/hazard datasets.

---

## 16. Verification limitations

- Source-level audit + one isolated test run. No runtime verification of: BMKG/FCM/YOLO/webcam-service reachability, queue-worker/scheduler running state, `storage:link`, or the active DB connection.
- Mobile repository not inspected → client-side API compatibility UNVERIFIED.
- `.env` not read → live secrets/configuration UNKNOWN (correctly not disclosed).
- Authenticated admin UI and populated data states were not exercised (no admin credentials/data writes permitted).
