# SiagaNow — Backend Implementation Roadmap

Status: **Proposed roadmap (no implementation yet).** Derived from `docs/BACKEND_COMPLETION_AUDIT.md` (B-05). Task identifier for this phase: **B-05**.
Date: 2026-12-04
Repository: `C:\College\SiagaNow`

This roadmap sequences backend work by dependency, not by arbitrary completeness. Frontend B-04.1.x migrations remain intentionally deferred and are not prerequisites for most backend items below.

---

## 1. Dependency classes

- **D1 — Immediate (no product decision, no external data, no schema change):** confirmed defects with clear fixes.
- **D2 — Requires product decision:** methodology, scope, or policy choices.
- **D3 — Requires external data/service:** weights, credentials, datasets, assets.
- **D4 — Requires schema change:** new columns/constraints/migrations.
- **D5 — Requires frontend+API coordination:** affects both web and mobile contracts.

---

## 2. Recommended first batch (smallest high-value, D1)

These four are confirmed backend defects, tightly scoped, no external dependency, and each has or needs a focused test. Start here.

| Order | Finding | Change | Acceptance criteria | Tests |
|---|---|---|---|---|
| 1 | A-04 | Make notification detail read-only: split `GET /notifications/{event}` (no write) from a new `POST /notifications/{event}/read` (CSRF-protected); move `markRead()` to POST; update the detail view's "mark read" link to a form/button | GET never mutates read state; POST marks read idempotently | Update `NotificationCenterTest`; assert GET has no write, POST writes once |
| 2 | A-13 | Align `unreadCount()` with the visible list (cap both, or paginate both) | badge ≤ list length and consistent at >100 events | Add test with >100 events |
| 3 | A-08 | Remove hardcoded `value="0"` from injured/deceased; allow blank → null (unknown); keep 0 as explicit confirmed-zero; update helper copy | blank → null (unknown), 0 → 0 (confirmed zero); API unchanged | Update `DisasterReportTest`/`MobileApiTest` for blank→null vs 0→0 |
| 4 | A-05 | Make `/api/weather-warning` read-only: stop `updateOrCreate` persistence on lookup (or persist only on explicit save); keep 2-min cache | map click/geocode/geolocation no longer writes `weather_warnings` rows or fires external calls on every move | Add test asserting no DB write on `check`; preserve warning-feed correctness |

Do **not** begin A-01 (risk scoring) until the product/scientific decision in Section 3 is made.

---

## 3. Work requiring a product decision (D2)

| Finding | Decision needed | Notes |
|---|---|---|
| A-01 | Approved risk scoring methodology + datasets + thresholds + separation of weather/hazard/exposure/vulnerability/risk | Blocking; no code until decided |
| A-06 | Profile editing scope (which fields, validation) | Small once decided |
| A-07 / J | Report status vocabulary, semantic UI, reporter notification policy | Affects web + API + admin |
| BC-04 | Soft-delete vs hard-delete policy for admin resources | Cross-cutting |
| BC-05 | Which roles get `users.*`/`audit.view`/`flood.simulate` | Role policy |
| BC-12 | Real statistics data source vs continued demo | Product scope |

---

## 4. Work requiring external data/service (D3)

| Finding | Dependency | Action |
|---|---|---|
| Flood webcam inference | validated `flood.pt` weights + calibration + thresholds | place weights, set `FLOOD_CALIBRATION_*`, `FLOOD_ALERT_*_CM` (pipeline already wired; no code change required) |
| FCM push | service-account JSON | set `FLOOD_FCM_CREDENTIALS`, keep `siaganow-demo-*` topic |
| Report-AI | external YOLO report service URL/token | set `YOLO_REPORT_ENABLED/URL/TOKEN`, run `ai` queue worker |
| News featured image (B-04.1.14.1) | original asset + `storage:link` | restore asset, run `php artisan storage:link`, create `storage/app/public/news/` |
| Real shelter/hazard/statistics data | datasets | load with provenance labels |

---

## 5. Work requiring schema changes (D4)

| Finding | Change | Guardrails |
|---|---|---|
| BC-19 | DB constraints: unique names (shelters/zones/alerts/roads), CHECK coordinate ranges | additive migrations; verify against existing data first |
| BC-18 | Decide `shelters.capacity` 0-vs-null semantics | document + optional migration |
| BC-01 | Family-reminder dispatch job/schedule | new job + schedule; coordinate with mobile reminders contract |
| BC-04 | Soft-delete columns if adopted | cross-cutting; requires product decision first |

---

## 6. Work requiring frontend+API coordination (D5)

| Finding | Coordination |
|---|---|
| A-07 / J | Report status UI + API `ai_analysis`/reviewer notes surfacing on web |
| BC-02 | Unified registration contract (web + API field parity, phone uniqueness) |
| BC-13 | API envelope consistency (assess every consumer, especially Flutter) |

---

## 7. Test coverage follow-ups (D1, low-risk)

Add feature tests for: `AnalyzeReportEvidence` job transitions (BC-08), `flood-alert-outbox` scheduler (BC-09), `/api/weather-warning` + `/api/managed-alerts` + `/api/affected-roads` (BC-10), throttle limits (BC-25). Keep tests isolated; do not weaken existing assertions.

---

## 8. Sequence summary (dependency-aware)

1. **Batch 1 (now):** A-04 → A-13 → A-08 → A-05 (all D1, no blockers).
2. **Batch 2 (after product decisions):** A-06, A-07/J, BC-04, BC-05, BC-12 — each gated on its decision.
3. **Batch 3 (after external data):** webcam weights/calibration, FCM, report-AI, news asset, real datasets.
4. **Batch 4 (schema):** BC-19/BC-18/BC-01 — after existing-data review and any soft-delete decision.
5. **Batch 5 (tests):** BC-08/09/10/25.
6. **A-01** last among the major items, blocked on methodology/data/thresholds.

Frontend work may proceed in parallel where it does not depend on these backend items (e.g., shared-component consolidation, mobile nav, footer strategy); do not block all frontend on backend completion.

---

## 9. Boundary notes

- No commit/push/deploy. No destructive DB operations. No secret disclosure.
- API contract changes require inspecting `C:\College\SiagaNowMobile` consumers and updating `docs/API_CONTRACT.md` (per `AGENTS.md` §4/§7).
- Preserve simulation labels, provenance, unknown-vs-zero semantics, and the donation removal.
