# Backend change report · 14 December 2026

No migration, dependency update, active database access for integration checks, production storage operation, model edit, ingestion rewrite, reset or deployment. SQLite in memory was used for PHPUnit. The only integration server used was the owned demo11 copy. Its stale PID was replaced through the checked-in Start command. Subsequent scoped syncs stopped only the owned demo and copied changed source. The Sync action was avoided because it runs migrations.

| Surface | Change |
|---|---|
| GET /api/preparedness | Public reviewed JSON. Both Blade and Flutter consume the same text. |
| GET /api/hazard-zones | Verified GeoJSON from PublicHazardOverlay with explicit completeness state. |
| GET /api/news | Published catalog with optional page and nullable next_page. Default limit remains 50. A secondary ID sort stabilizes equal timestamps. |
| GET /api/home and public home | Removed internal observation summaries. Weather, news, warnings and simulation labels remain. |
| GET /api/flood-detections | Sanctum authentication, active account and ai.manage permission. The general dashboard only loads the AI section for ai.manage. The service-authenticated ingestion endpoint is unchanged. |
| Report receipts and GET /api/reports | Owner history, creation and idempotent replay exclude analysis and configuration. Private attachments and the post-commit preparation workflow remain. Staff review retains reports.manage. |
| Notification center and push | List, detail, unread counts and read controls share a resident source restriction. Queued webcam events are marked not_required without broadcasting. Direct provider sends also enforce the source restriction. Preserved original events and audit data. Public verified alerts use managed-alerts. |

## Scoped Laravel source and tests

- `app/Http/Controllers/Admin/DashboardController.php`
- `app/Http/Controllers/Api/PublicInfoController.php`
- `app/Http/Controllers/DisasterReportController.php`
- `app/Services/ReportSubmissionIdempotency.php`
- `app/Jobs/SendFloodAlert.php`
- `app/Models/FloodAlertEvent.php`
- `app/Services/FloodNotificationCenter.php`
- `app/Services/FloodPushService.php`
- `app/Services/ResidentGuides.php`
- `routes/api.php`
- `routes/web.php`
- `resources/content/preparedness.json`
- `resources/views/admin/dashboard.blade.php`
- `resources/views/partials/dashboard-home.blade.php`
- `resources/views/informasi-banjir.blade.php`
- `resources/views/informasi-longsor.blade.php`
- `resources/views/panduan-kesiapsiagaan.blade.php`
- `app/Http/Controllers/MapsController.php`
- `tests/Feature/AdminDashboardTest.php`
- `tests/Feature/AdminReportAuditConsistencyTest.php`
- `tests/Feature/FloodDetectionApiTest.php`
- `tests/Feature/FloodObservationRejectionTest.php`
- `tests/Feature/HomepageDataIsolationTest.php`
- `tests/Feature/LocalDemoSyncSeederTest.php`
- `tests/Feature/MobileApiTest.php`
- `tests/Feature/NotificationCenterTest.php`
- `tests/Feature/NotificationPaginationTest.php`
- `tests/Feature/ReportAiModelProvenanceTest.php`
- `tests/Feature/ReportEventTimeTest.php`
- `tests/Feature/ReportEvidenceIntegrityTest.php`
- `tests/Feature/ReportHistoryPaginationTest.php`
- `tests/Feature/ReportPostCommitReceiptTest.php`
- `tests/Feature/ReportSubmissionIdempotencyTest.php`
- `tests/Feature/ResidentGuidesTest.php`
- `tests/Feature/WebcamFloodTest.php`
- `tests/Feature/WebReportSubmissionIdempotencyTest.php`
- `docs/API_CONTRACT.md`

## Scoped Flutter source and tests

- `assets/preparedness.json`
- `pubspec.yaml`
- `lib/main.dart`
- `lib/screens/resident_menu.dart`
- `lib/screens/emergency_contacts_page.dart`
- `lib/screens/evacuation_screens.dart`
- `lib/services/api_read_contract.dart`
- `lib/services/emergency_contacts_store.dart`
- `test/ai_confidence_contract_test.dart`
- `test/api_models_test.dart`
- `test/api_response_integrity_test.dart`
- `test/emergency_contacts_test.dart`
- `test/feature_lifecycle_layout_test.dart`
- `test/flood_messaging_test.dart`
- `test/flood_polling_lifecycle_test.dart`
- `test/location_warning_test.dart`
- `test/profile_photo_isolation_test.dart`
- `test/report_history_pagination_test.dart`
- `test/report_receipt_integrity_test.dart`
- `test/risk_report_batch05_test.dart`

## Records and evidence

- Laravel IMPLEMENTATION_PROGRESS.md and IMPLEMENTATION_STATUS.md, mobile IMPLEMENTATION_PROGRESS.md and STATUS_IMPLEMENTASI.md
- MOBILE_CONTENT_PROGRESS.md, WEB_MOBILE_CONTENT_MATRIX.csv, CONTENT_SOURCE_MANIFEST.csv, MOBILE_FEATURE_COMPLETION_TRACKER.csv, BACKEND_CHANGE_REPORT.md, TEST_RESULTS.md, RESUME_CONTEXT.md, REMAINING_BLOCKERS.md
- SiagaNowMobile/docs/content-sync-20261214/*.png, selected evidence archived under evidence/android
- ZIP includes snapshots of changed files. Existing modifications within those files remain intact. Historical records are represented only by this task's entries. No Git metadata, credentials, storage data, private reports, compiled directories or full repository exports are included.
