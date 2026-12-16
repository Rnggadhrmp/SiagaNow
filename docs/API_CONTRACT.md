# API contract — B-03 verified contract, updated 2 December 2026

Status: **B-03 COMPLETE for the defined automated API/security acceptance criteria.** The current implementation summary and B-03.4 closeout are at the end of this document. MySQL invitation locking and Android device UI remain explicitly unverified; prior verified Flutter parser/test evidence is recorded separately.

## Family status and contact consent, 15 December 2026

FAMILY-02 uses the existing Sanctum mobile ability and active-account middleware. The owner collection and membership collection now include `participants` beside the original `members` array. A participant has a group-local `key` (the literal `owner` or a member ID as a decimal string), name, relation, is_self, linked, check_in_at, safety_status, message, confirmed_at, expires_at. Only the caller's row includes share_phone. The server compares the authenticated account ID to the owner or linked member ID. Linked names come from the account. The owner does not need a synthetic family_members row. The legacy owner-only emergency_phone and notes remain separate. The lists never include a synchronized profile phone. Accepting a second invitation for the same account in one group returns 409.

| Method and path under /api | Request | Response and permissions |
|---|---|---|
| PUT family-groups/{group}/participants/{key}/safety | request_id (1–100), safety_status (safe, unsafe, unknown), optional message (≤250) | Own participant only. Returns data with server-confirmed UTC timestamps, status, message and next_reminder_at. Replaying the latest request ID preserves the receipt. |
| PUT family-groups/{group}/participants/{key}/sharing | share_phone boolean | Own participant only. Default false. Returns data.share_phone. |
| GET family-groups/{group}/participants/{key}/contact | None | Active owner or active linked group member. Returns only data.phone, null unless the target has an active linked account and current group consent. Fresh lookup with private, no-store caching. |
| PUT family-example/safety | Same as safety | Only with the pinned local/test scenario and no owned or joined family. Authenticated session-only receipt. No persisted family or shared contact. |

The real endpoints use the family_reports migration. Until applied, reads have unknown safety and no synchronized phone, and authorized writes return 503. Cross-group or other-person writes return 404. Invalid input returns 422. The server uses a 24-hour validity window independent of the reminder period. An expired report retains its historical message and time with unknown safety. A linked status update advances check-in and reminders. The old check-in route never confirms or extends a safety report. The phone is fetched again before opening a dialer or a WhatsApp draft. Removal cascades to the linked report and consent. No polling or automatic contact delivery is required.

The synthetic family in GET home now includes owner_id and member id, name, safety_status and expires_at alongside the prior fields. Those IDs have no authority on the family endpoints.

## Map references, 15 December 2026

The optional local/testing `GET /api/home` field `training.centroids` maps each short administrative name to numeric `lat`, `lng`, `radius_deg` (maximum extent from the center along either axis), administrative code, layer and object ID. Resolve a qualified location using the part before its first comma. The four existing `training.regions` retain their original measurements. No measurement is implied for the other areas. A centroid does not identify a home or a sensor.

The source is `../SIAGANOW_CONTENT/siaganow.json`. Area-weighted polygon centroids use a cylindrical equal-area projection of WGS84 longitude and latitude (longitude and sine of latitude), including signed holes and multipart areas. The 11 Padang districts come from [BIG Kecamatan](https://geoservices.big.go.id/rbi/rest/services/BATASWILAYAH/BATAS_KECAMATAN_AR/MapServer/0), Air Tawar Barat from [BIG Desa/Kelurahan](https://geoservices.big.go.id/rbi/rest/services/BATASWILAYAH/BATAS_DESAKEL_AR/MapServer/0), and the four regencies from [BIG Kabupaten/Kota](https://geoservices.big.go.id/rbi/rest/services/BATASWILAYAH/BATAS_KABKOTA_AR/MapServer/0). Centers were calculated from boundaries retrieved on 15 December 2026. BIG supplies the polygons only.

`training.shelters[].preview` carries `kind=illustration`, `area_code`, `lat` and `lng`. These approximate points are kelurahan centroids rounded to a 0.005° grid and checked against their parent districts. They identify no building or parcel. The original `coordinates` remain null. Keep previews out of residential submissions, distance calculations, recommendations, directions and operational feeds. `GET /api/shelters` is unchanged. For display, zero remaining places means full and up to 20% remaining means limited. This threshold is a presentation choice. S4–S6 have no photo assigned.

## Compatibility rules

Do not force a universal envelope. Home has top-level weather/weather_forecast/statistics/warning sections; collections generally use data. Missing warning information remains unknown. Database is a storage provenance value, not proof of official verification. Simulation flags must survive parsing.

## Resident content update, 14 December 2026

The public Android client uses the following resources. Earlier historical descriptions of Android AI presentation are superseded.

- GET /api/preparedness returns reviewed (YYYY-MM-DD), sources and topics. Each topic has title, summary and sections with title and items. Laravel and the Android offline snapshot share resources/content/preparedness.json. Copy the resource to SiagaNowMobile/assets/preparedness.json before building after every editorial change.
- GET /api/hazard-zones returns state (available, partial, empty, unavailable) and verified GeoJSON features from PublicHazardOverlay. Missing polygons do not establish safety.
- GET /api/news accepts optional page (1–100000) and retains the existing 50-item default. Published records include nullable next_page in the response envelope. Older clients can ignore the field.
- GET /api/home excludes flood_detection. GET /api/flood-detections requires auth:sanctum, active.account and admin.permission:ai.manage. POST /api/ai/detections retains service authentication.
- POST /api/reports, replay and GET /api/reports omit ai_analysis and ai_service. Staff use reports.manage. The resident simulation center and demo push allow admin_manual_simulation only. GET /api/managed-alerts serves verified active non-simulated public notices.

## Inspected endpoints

All URIs below are prefixed /api. Protected routes require Sanctum, mobile ability and an active account.

| Endpoint | Access / input | Response / status | Consumer and limitations |
|---|---|---|---|
| GET home | Public | 200; weather, weather_forecast, statistics, warning, data_type, updated_at, demo_mode | Flutter home; each section has independent provenance. warning.active=false with status=unknown does not mean safe. |
| GET weather-forecast | Public | Forecast object, 200 or unavailable 503 | Weather parser; preserve nullable measurements/source/timestamps. |
| GET news | Public, optional page | data array, data_type, optional source/message; 200 | News UI; database items carry is_simulated and source per article. |
| GET shelters | Public; q optional string max 100 | data, message, data_type, source, demo_mode; 200/422 | ShelterRecord; database failure without a simulation result returns 503/unavailable. |
| POST login | Public; identifier=email or phone, password | data user, token, token_type, expires_at; 200; invalid credentials 422, inactive 403, throttle 429 | ApiService/AuthSheet; token is intentionally returned only on authentication. |
| POST register | Public; name, unique phone/email, password and password_confirmation, minimum 8 characters | Same authentication fields, 201; validation 422; throttle 429 | Registration must use these names. |
| GET user | Protected | data user; 200/401/403 | Session restore; temporary failures must retain token. |
| POST logout | Protected | message; 200/401/403 | Revokes current token. |
| GET reports | Protected; optional per_page (1–100), cursor | data owner-filtered reports, message, next_cursor, previous_cursor, has_more; 200/401/403/422 | Default 50; never expose evidence_paths. |
| POST reports | Protected; title, latitude/longitude, event_date Y-m-d, event_time H:i, optional event_utc_offset ±HH:MM, event_type, damage_level, description; nullable injured/deceased; evidence[] | message and data receipt including id/status/created_at/status_url; 201/422/500 | Multipart must omit null fields while preserving explicit zero. Up to 5 private files, 10 MB each, approved image/video MIME types. |
| GET risk-assessments | Protected | data owner-filtered history; 200 | Risk history. |
| POST risk-assessments | Protected; latitude/longitude, optional distance_to_river/elevation/flood_history/landslide_history/rainfall_category | message/data; 201/422; result null, status pending | No verified risk score is available. |
| GET flood-notifications | Protected; optional per_page (1–100), cursor | data, unread_count, data_type, next_cursor, previous_cursor, has_more; 200/401/403/422 | Default 100; event UUIDs remain strings; source label and simulation flag are separate. |
| POST flood-notifications/{event}/read | Protected; UUID path | event_id, is_read; 200/401/403/404 | Marker belongs to authenticated user; idempotent. |

| GET managed-alerts | Public | data, data_type=database, source, updated_at; 200 | Verified active managed alerts; client usage needs further trace. |
| GET affected-roads | Public | data, data_type=database, source, updated_at, message; 200 | Missing road does not imply safe road. |

Notification pagination uses descending observation time and UUID as the unique tie-breaker. The API keeps the flat data array. Send the returned next_cursor as the cursor query parameter with the same per_page to load older events. A null next_cursor means there is no older page and has_more is false. previous_cursor provides the reverse direction when present. Treat cursors as opaque strings; malformed cursors or invalid per_page values produce HTTP 422. unread_count is global for the current user across all eligible history and may change between pages. An event inserted above the current cursor appears on refresh from the first page. An event inserted below it may appear during the current traversal.

Website notification list and detail GET/HEAD requests do not change notification read state. The detail page offers an explicit session-authenticated, CSRF-protected POST to /notifications/{event}/read. A successful mutation responds with HTTP 303 to the detail page. Both web and API use the same supported event sources and the authenticated user's identity. A repeated POST preserves the original read timestamp. The web list shows 30 events per page and retains its cursor through detail and the read redirect. Android retains existing paths and fields; the pagination metadata is additive.

Report history uses descending creation time and descending numeric report ID for equal timestamps. Legacy callers receive up to 50 owner-filtered items in the same flat data array with message. To load older items, send next_cursor as cursor with the same per_page. A null next_cursor means has_more is false. previous_cursor navigates toward newer items when present. Cursors are opaque and pagination always uses the authenticated user, including when a cursor comes from another account. Missing creation times sort last and stay null in the response. Invalid pagination parameters return 422. GET and HEAD do not write report data. Report insertions above the boundary appear on refresh; updates to status and AI fields appear when the affected row is next read. POST receipt and the website's report history retain their separate contracts.

Report POST time describes the event location. Current web submissions explicitly select WIB (+07:00), WITA (+08:00), or WIT (+09:00). API clients can send event_utc_offset as a signed HH:MM offset in the range -14:00 to +14:00. +00:00 is valid. -00:00 (unknown offset), malformed offsets, event_timezone, and appended timestamp offsets are rejected with 422. If event_utc_offset is omitted entirely, the existing application's UTC interpretation is preserved for legacy submissions. This compatibility policy cannot recover the event's intended timezone.

The shared web/API store converts the event instant to UTC at minute precision. occurred_at is serialized in UTC with Z and displayed as UTC in web report history and admin detail. created_at and updated_at keep their existing semantics. Historical values are left as stored; their source timezone cannot be inferred. The MySQL TIMESTAMP path expects an effective UTC connection/session timezone and remains unverified against the deployment database. The application timezone and database configuration are not changed by this contract.

New reports must normalize to a UTC minute from `1970-01-01 00:01` through `2038-01-19 03:14` inclusive. These are the first and last whole minutes supported by the MySQL `TIMESTAMP` report column. Submissions outside this range return the existing `event_date` validation error before persistence.

Report submission checks each private attachment write before opening the database transaction. A required write or pre-commit persistence failure returns 500 with no receipt and triggers scoped best-effort compensation. The report and initial AI analysis are written in the same transaction. Laravel's after-commit callback confirms persistence and starts analysis preparation. Once confirmed, the response is 201 with submission_outcome=committed, even if AI preparation or dispatch fails. Resident receipts exclude AI state. If commit is not confirmed, the response is 503 with submission_outcome=unconfirmed, message, and status_url, without a report ID. Potentially committed evidence is retained. Check history before manually sending again.

AI preparation, analysis, verification and configuration are internal. Resident receipts, replays and owner history omit ai_analysis and ai_service.

Report submission accepts one optional Idempotency-Key header containing a lowercase canonical UUID v4 on both web and API. The authenticated user and report.create operation define its scope. The first confirmed keyed submission returns HTTP 201 with idempotency_replayed=false. An identical replay returns HTTP 200 with the same report ID and idempotency_replayed=true. Replay returns current report status without repeating evidence storage or dispatch. Reuse with changed content returns 409/idempotency_conflict. A matching deleted-report key returns 410/idempotency_report_gone. Invalid keys return 422; unavailable key configuration or an unconfirmed claim returns 503. These errors do not return a report ID.

Idempotency keys are kept for the lifetime of the account. Clients should reuse the same key and unchanged payload after an unconfirmed response only for an explicit retry of the same report. Missing keys preserve the legacy contract and remain subject to duplicate creation. The current web form and Flutter callers have not been migrated to send a key. The report fingerprint uses the existing UTC event-time contract and distinguishes explicit offset from legacy omission, null from zero casualty values, and ordered attachment bytes. Keyed requests require a dedicated 32-byte base64 HMAC key via REPORT_IDEMPOTENCY_ACTIVE_KEY_ID and REPORT_IDEMPOTENCY_KEYS (a JSON map of key IDs to base64 secrets). SQLite behavior is verified; MySQL concurrency and production rollout are unverified.

Family groups, member CRUD, invitations, memberships, check-ins, reminders, flood-detections and AI ingest exist in routes/api.php. Their route details, field dictionary and security coverage follow below; untested cases are explicitly listed.

## Error handling

Laravel API errors are JSON via shouldRenderJsonWhen. Validation is 422 with message/errors; authentication is 401, authorization 403, missing resources 404, conflicting state 409, throttling 429. Server failures may be 500/503. Exception-generated 5xx responses are sanitized even in debug mode and covered by ApiErrorContractTest. No secret values belong in this document.

Flutter now preserves HTTP status when an error body is invalid JSON or has an invalid top-level shape. This allows callers to distinguish authorization from temporary outages. Nullable multipart fields are omitted rather than sent as the string null.

## Verification

Historical baseline when this entry was first written: Laravel 78/78 passed, 517 assertions; Flutter 66/66 passed and analyzer clean. Latest backend and mobile evidence appears in B-03.4 below. Flutter parser regressions cover malformed error status preservation and null multipart omission.

Report AI lifecycle and verification fields retain their existing response shape. An asynchronous transient retry can return analysis to pending. Budget exhaustion, an invalid provider response or an interrupted claim can end in failed while the report and evidence remain committed. Completed means all supported images were processed, including responses with zero detections. All supported image responses must also declare the same valid model name and version for the attempt. Missing identity or a mismatch results in the existing failed status. Authorized admin detail displays the stable failure code. Claim markers and internal error details are excluded from the mobile payload.

Admin news mutations validate uploads and publication source before staging an optional image. Article writes and success audit rows share the database transaction. A committed replacement or deletion checks for references on the write connection before removing a managed image. An unconfirmed commit retains both image candidates and returns 503. Existing public news routes and /api/news keep their response fields, publication filtering, simulation labels, and request-host image URLs.

Admin hazard-zone create and update accept a GeoJSON Polygon or MultiPolygon geometry object. Positions use WGS 84 longitude, latitude and optional consistent altitude. Structural errors, touching or overlapping boundaries, unsupported geographic cases, and inputs exceeding the documented validation bounds return an area_geojson validation error. Storage and verification fields retain their existing shape. Geometry validation does not confer hazard verification.

Admin hazard zone, shelter, alert and affected-road verification forms submit a revision fingerprint for the persisted material content. Missing, malformed or stale fingerprints yield a revision validation error. A material change clears review metadata in the same transaction as the update and audit. Current eligible content can be explicitly reviewed. Existing public verification filters, authorization and CSRF rules still apply. The fingerprint identifies equivalent content and does not establish an occurrence history.

GET /api/shelters keeps its no-location browsing and labelled demo behavior. Send latitude and longitude together to request verified shelter results ranked by Haversine great-circle distance before the 20-result limit. An optional q still filters name/address. Each ranked item includes distance_km rounded to three decimal places. Ties at computed precision use ascending ID. Ranked requests never substitute demo locations. Missing or invalid coordinate pairs yield 422, no eligible matches 200 with empty data, and database unavailability 503. Distance is geographic and does not represent a road route, accessibility, or available capacity.

Admin alert views distinguish stored lifecycle from effective public eligibility. The managed alert feed still requires active, non-simulation, verified content within inclusive start and expiry bounds at one evaluation instant. Null bounds remain open. Scheduled activation is supported. Lifecycle and API fields are unchanged, and effective eligibility does not establish actual delivery.

## Family and AI route details

All family routes below require the protected mobile authentication group. Responses use data unless deletion returns message. Validation errors use 422; ownership failures intentionally return 404. FamilyPage consumes these routes in lib/main.dart.

| Method / path | Input | Success | Additional failure / ownership |
|---|---|---|---|
| GET family-groups | None | 200 data owned groups with members | Owner-scoped |
| POST family-groups | name, max 120 | 201 data group/members | 409 with message Akun ini sudah memiliki grup keluarga. for an existing owned group or a competing owner insert. Membership in other groups does not count. |
| GET family-groups/{group} | Group ID | 200 data group/members | Owner only |
| PUT family-groups/{group} | name max 120 | 200 data group/members | Owner only |
| DELETE family-groups/{group} | Group ID | 200 message | Owner only |
| POST family-groups/{group}/members | name max120, optional relation max80/emergency_phone max32/notes max1000 | 201 data member | Owner only |
| PUT family-groups/{group}/members/{member} | Same member fields | 200 data member | Owner plus member/group match |
| DELETE family-groups/{group}/members/{member} | IDs | 200 message | Owner plus member/group match |
| POST family-groups/{group}/members/{member}/invitation | IDs | 201 data code/expires_at | 409 if already linked; owner only |
| POST family-invitations/accept | code max100 | 200 data membership | Expired/invalid 422, conflicting account 409 |
| GET family-memberships | None | 200 data memberships | Authenticated linked member only |
| GET family-groups/{group}/check-ins | Group ID | 200 data member check-in states | Owner or linked member |
| POST family-members/{member}/check-in | request_id max100 | 200 data member_id/check_in_at/next_reminder_at/duplicate | Linked user only; repeated latest request is idempotent |
| PATCH family-members/{member}/reminders | enabled boolean, frequency_hours 24 or168, timezone IANA max64 | 200 data member_id/enabled/frequency_hours/timezone/next_reminder_at | Owner or linked user |
| GET flood-detections | Sanctum, active account, ai.manage | 200 service feed, 401/403 otherwise | Administrator monitoring only. Public home omits observations. |
| POST ai/detections | Service Bearer secret, camera_source_id, external_reference max180, risk_status normal/warning/danger/unknown, observed_at not future; optional confidence 0..1/model metadata/level/session UUID | 201 new or 200 duplicate; status/idempotent/detection_id/verification_status/risk_status | 401 invalid secret, 503 absent configuration, 422 validation/disabled or expired webcam, 409 reference collision, 429 throttle |
| GET weather-warning | Public lat -90..90 and lng -180..180 | 200 status/message/location/warnings/source/source_url/checked_at/fetched_at; 503 unknown | 422 invalid coordinates; LocationWarning consumer must preserve unknown on failure |

Check-in deduplicates the latest stored request ID per member. A repeated latest ID (A then A) returns the current stored check-in and reminder timestamps with duplicate=true and leaves the deadline unchanged. A then B records two check-ins. A then B then A can record a third check-in, so offline retries may apply again after a newer ID. Check-in and reminder settings writes use the same member row lock. Check-in calculates the deadline in UTC using the current 24-hour or 168-hour setting, or stores null when reminders are disabled.

Family check-in states are confirmed, waiting, never_confirmed; these are user check-in states, not official safety determinations. RiskAssessment client sends coordinates and optional risk inputs to the pending assessment API. AI service ingest is server-to-server; Flutter does not hold the ingestion secret. Notification status uses normal/warning/danger with translated UI labels NORMAL/WASPADA/SIAGA; unknown cannot become normal.

Forecast refresh is coalesced per ADM4 on Laravel's file store. A waiter waits at most about two seconds and rechecks the snapshot after taking ownership or timing out. If the snapshot is still missing on lock timeout, the response is unavailable even in demo mode. Explicit provider-error demo fallback and 45-minute forecast caching retain their existing behavior. Every response reevaluates period validity at request time.

For `GET weather-warning`, each match uses the description of the CAP area containing the matching polygon and the effective/expiry window of that area's parent info. Distinct matches can share the same alert-level `warnings[].id`. Matches follow feed and document order, with identical response entries emitted once. Missing or unsupported area geometry without a verified match yields `unknown`. The endpoint evaluates multi-group CAP in memory. The one-row-per-alert store is written only for a representable single-info, single-area alert.

SiagaNow requires exactly one CAP `effective` and one `expires` per info, in the profile `YYYY-MM-DDTHH:mm:ssZ` or with a numeric `±HH:MM` offset up to ±14:00. The calendar and clock must be valid. The `-00:00` unknown-offset marker is rejected. The interval is inclusive at both ends (`effective <= checked_at <= expires`) and comparisons use absolute instants. Missing, malformed, repeated or inverted bounds make that info unresolved and ineligible for matching or persistence. With no verified match, unresolved validity yields HTTP 503/`unknown`. An independently verified match still yields `warning_found`, which can represent a partial result. Responses retain the source offset and stored CAP bounds use UTC. RSS `published_at` continues to use RSS date parsing.

The GET performs one read of a versioned shared snapshot from Laravel private storage and evaluates polygons and validity at the request-time `checked_at`. It does not contact BMKG or write weather data. `fetched_at` is when the refresh successfully fetched and validated the RSS feed, before any CAP requests. A snapshot is usable while `fetched_at <= checked_at < fetched_at + 120 seconds`. Reads never extend freshness, and legacy point-cache entries are ignored. Missing, malformed or stale snapshots yield HTTP 503/`unknown` with `completeness: unavailable` and null `fetched_at`. Refresh runs through `weather:refresh-nowcast`, scheduled every minute with overlap prevention. Manual and scheduled refresh share the same exclusive refresh lock. The monotonic retrieval budget is 110 seconds from lock acquisition, further limited by the snapshot's remaining 120-second freshness. Feed and detail timeouts remain capped at 12 and 8 seconds and are reduced to the whole seconds remaining. If there is less than one second left, remaining CAP details are unresolved. An expired or older retrieval is not published. The command and web workers require the same private storage.

The supported nowcast feed is an unqualified `rss` document with one unqualified `channel` directly below it. The version attribute may be omitted or be `2.0`. Only unqualified `item` children of that channel are processed. Foreign namespace extension subtrees are ignored. Misplaced native items and items without exactly one usable, unqualified link on the approved HTTPS origin leave coverage unresolved. Valid matches from other items remain eligible. An invalid feed envelope never publishes a successful retrieval. A previous usable snapshot retains its original freshness window. Without one, the response is HTTP 503/`unknown` with null `fetched_at`. A valid empty feed still yields `no_warning_found`, which does not guarantee safety.

Both nowcast requests use the exact origin `https://www.bmkg.go.id`. The default HTTPS port or explicit 443 is accepted. Credentials, fragments, ambiguous authorities, other ports and all other hosts are refused before dispatch. Failures of link policy count as `rss_entry_unresolved`. HTTP redirects are disabled for feed and detail; a 3xx response is a retrieval failure and its Location is not fetched. TLS verification remains enabled. The shared snapshot has its own versioned file, independent of legacy per-point caches. Origin validation is an application control; DNS, proxy behavior, and deployment egress enforcement remain unverified.

`GET weather-warning` adds `completeness` and `failures` to its evaluation responses. `complete` covers the retrieved feed within supported evaluation scope, and does not certify real-world safety. `warning_found` returns HTTP 200 with `complete` or `partial`. `no_warning_found` returns HTTP 200 only with `complete`. `unknown` returns HTTP 503 with `partial` if an accepted snapshot has unresolved coverage, or `unavailable` if there is no usable snapshot. `warning_found + partial` retains verified warnings and includes an Indonesian message about unevaluated data.

`failures` is a list of `{code, count}` objects (empty for complete coverage). Counts use the following units, with one object per reason. Counts across reasons are not additive because their units differ.

| Reason code | Count unit |
| --- | --- |
| `rss_entry_unresolved` | Native RSS entries misplaced or within the processing limit with an unusable link |
| `cap_detail_failed` | Processed RSS entries whose CAP could not be retrieved, parsed, or recognized as an alert |
| `cap_processing_failed` | Processed RSS entries where local processing failed after recognizing the CAP alert |
| `cap_validity_invalid` | CAP info occurrences rejected for timestamp validity across processed entries |
| `cap_geometry_unresolved` | Processed CAP entries with any unsupported, invalid or missing geometry, counted once per entry |
| `detail_limit_exceeded` | RSS entries skipped after the 30-entry limit |
| `refresh_budget_exceeded` | Entries among the first 30 that were skipped or not resolved before the refresh budget expired |
| `feed_retrieval_failed`, `feed_structure_invalid`, `cache_untrusted`, `evaluation_unavailable` | Null. Snapshot-level failure without a count |

Weather-warning controller diagnostics use a fixed log message, processing stage, and failure code. For HTTP client exceptions with a 4xx or 5xx response, the controller also records the numeric status. It omits request coordinates, cache keys, detail URLs, provider bodies, and exception text or objects. This is application log minimization. The GET endpoint still takes coordinates, so proxy or access logs and deployed telemetry may record query parameters. Deployed retention and rotation policies remain unverified.

## Security regression evidence

The Laravel suite contains authentication/token issue and logout tests, private attachment validation, owner-only reports, owner/member family tests, invitation/check-in idempotency, reminder authorization and timezone validation, owner-scoped risk history, admin permission denial, and per-user notification reads. Added debug-exception response test ensures private exception details are not exposed; added validation test preserves 422 field details. These checks are included in the full suite; current counts are recorded in the latest implementation entry. Controller-generated unavailable payloads retain their existing metadata; only exception-generated server responses are sanitized.

## Final implemented changes and verification — 1 December 2026

- Shelter database failure now returns 503/data_type=unavailable when no labeled simulation result exists. Empty successful searches remain 200. Explicit simulation fallback remains labeled simulation.
- Exception-generated API 5xx responses are sanitized even with debug enabled. Controller-generated business responses retain their existing shapes and metadata. Validation remains 422/message/errors.
- Flutter malformed JSON or invalid response shape retains the HTTP status; nullable multipart fields are omitted, preserving explicit zero.
- Final Laravel: 78/78 passed, 517 assertions. Flutter analyzer: no issues. Flutter tests: 66/66 passed. SDK/cache access outside the workspace was required to run Flutter after sandboxed attempts stalled.
- Existing security regressions passed. Exhaustive negative testing of every route and concurrent invitation acceptance remains NOT TESTED; this document does not certify absence of all vulnerabilities.
- Current connection is mysql; read-only migration status remains 18 applied/1 pending. No active migrations or production data writes were executed.

## B-03.1 field dictionary and route security matrix

All existing API routes are listed above. Required request fields are those without optional/nullable notation. Default successful status is 200; create operations explicitly return 201. All routes may return sanitized exception errors (message:string) at 500/503. Validation responses: message:string, errors:object<string,string[]> at 422. Guest/invalid/expired/revoked mobile tokens return 401/message; inactive accounts or missing mobile ability return 403, subject to route binding returning a concealed 404 first. Missing/malformed resource identifiers return 404. Authentication uses the named limits documented below. AI ingest is 60/minute. No extra success boolean is implied.

Web, admin and API login POSTs share a login budget. Web and API registration share a separate registration budget. Each budget allows six admitted attempts per resolved IP per 60-second window and five per IP–identity pair. The stricter pair budget reduces repeated attempts at one identity from one address. Email-like keys are trimmed and case-folded. The API's non-email identifier is trimmed without phone normalization. Invalid, missing and oversized identifiers remain subject to the IP check. Counter keys contain keyed digests; authentication lookup still uses the original controller rules. Requests that reach the controller count whether successful, invalid, or unsuccessful. Success does not reset counters and blocked requests do not reach the controller.

A blocked request returns HTTP 429 and Laravel's Retry-After for the first exhausted bucket. Web requests can receive Indonesian plain text and APIs receive the same non-enumerating message in the existing JSON message field. Registration uniqueness feedback and existing inactive-account responses remain outside throttle policy. Distributed enforcement and proxy correctness depend on deployed cache sharing and trusted-proxy configuration and were not verified with the isolated array store.

### Nested response fields

- User: id:int, name:string, email:string, phone:string|null, address:string|null. Authentication adds token:string, token_type:string (Bearer), expires_at:ISO-string|null, message:string. Tokens are returned solely by successful authentication endpoints.
- Forecast: data_type:string (actual/simulation/unavailable), status:string (available/fallback/unavailable), source/source_url/message:string, location:string|null, updated_at:ISO-string|null, fetched_at:ISO-string|null, checked_at:ISO-string, current:Period|null, forecasts:Period[]. attribution and administrative_code are present on actual/unavailable variants; administrative_code may be null. Period: local_datetime:string|null, temperature:number|null, condition:string|null, humidity:int|null, rain_mm:number|null, wind_kmh:number|null; actual normalized periods also include utc_datetime:string (selected instant in UTC, whole seconds, Z), wind_direction:string|null and analysis_date:string|null. Use local_datetime for calendar grouping and utc_datetime for chronological ordering and comparison with the current instant. Simulation periods retain fixture fields; consumers must tolerate absent optional fields.
- Forecast freshness: the 45-minute file cache stores normalized source periods. Evaluation sorts by absolute instant and selects up to eight periods at or after `checked_at`, with `current` equal to the first. When none remains, the standalone endpoint returns HTTP 503/`unavailable` with null current and an empty list. Home still returns HTTP 200 with the same nested unavailable forecast. Successfully retrieved but unusable or expired periods do not trigger demo data. `fetched_at` records successful source retrieval/normalization and stays fixed across cache hits. `updated_at` reflects the selected period's valid provider `analysis_date`, or is null. No analysis-age threshold is implied.
- Forecast timestamps accept calendar date and whole-second time separated by space or `T`, with explicit `Z` or numeric `±HH:MM` when needed. Offsetless `utc_datetime` and `analysis_date` use UTC. A valid `utc_datetime` takes precedence over offset-bearing `datetime`, then `local_datetime`. Offsetless local time requires a supported provider `lokasi.timezone` of +07, +08, or +09 (HHMM or HH:MM), or absent timezone metadata for the configured Padang ADM4 `13.71.01.1001` compatibility case. Other unresolved local timestamps are skipped. The original local display value is retained when consistent with the selected instant; otherwise the selected instant is rendered with its offset. [BMKG forecast fields](https://data.bmkg.go.id/prakiraan-cuaca/) · [BMKG static JSON example](https://github.com/infoBMKG/data-cuaca/blob/main/31.71.01.1001.json) · [BMKG Indonesian time zones](https://www.bmkg.go.id/tanda-waktu)
- Home: data_type:string reflects forecast only, updated_at:ISO-string is response time, weather:current fields merged with data_type/source/location/updated_at/message, weather_forecast:Forecast, statistics:configured demo statistics plus data_type=simulation or unavailable/message, warning:{status:unknown,active:false,title:null,message:string,source:null}, demo_mode:bool. Home does not check nowcast warnings.
- News item from database: id:int,title/summary/source/url:string,published_at:ISO-string|null,location:null,source_url/image_url/image_caption:string|null,is_simulated:bool. Demo news retains configured demo fields; top-level data_type identifies simulation. Empty unavailable response omits source. No assumed universal article body field.
- Shelter: id:int or fixture identifier, name/address:string, latitude/longitude:number or decimal-string, capacity:int|null,status/source:string|null,verified_at:timestamp|null. A database failure without simulation is 503/unavailable; a valid empty search is 200/database. The database provenance string is not proof of official designation.
- Report input: title:string max140; latitude:number [-90,90]; longitude:number [-180,180]; event_date:string Y-m-d; event_time:string H:i; event_type:Banjir|Tanah longsor; injured/deceased:nullable int [0,100000]; damage_level:Rendah|Sedang|Tinggi; description:string max3000; optional evidence:array max5, each file jpg/jpeg/png/webp/mp4/webm max10240 KB. Receipt data: id:int,status:string,created_at:ISO-string|null,status_url:string. History data: id,title,latitude,longitude,occurred_at,event_type,injured,deceased,damage_level,description,status,created_at. Coordinates may serialize as decimal strings. Nullable casualties retain null; no private evidence paths returned.
- Risk input: required latitude/longitude with geographic bounds; optional nullable distance_to_river:number>=0,elevation:number,flood_history:boolean,landslide_history:boolean,rainfall_category:low|moderate|high|unknown. Receipt data:{id:int,status:pending,limitations:string[],result:null,note:string}. History data adds coordinates,input_parameters:object,created_at:timestamp; result remains nullable.
- Family group: id:int,user_id:int,name:string,created_at/updated_at:timestamps,members:Member[]. Member model serialization includes id:int,family_group_id:int,name:string,relation/emergency_phone/notes:string|null,created_at/updated_at,check_in_at/next_reminder_at:ISO-string|null,reminder_enabled:bool,reminder_frequency_hours:int,reminder_timezone:string. Hidden fields: user_id, invitation hash/expiry, last request ID. Linked member responses intentionally use narrower Membership/CheckIn shapes.
- Membership:{id:int,name:string,relation:string|null,check_in_at:ISO|null,reminder_enabled:bool,reminder_frequency_hours:int,reminder_timezone:string,next_reminder_at:ISO|null,group:{id:int,name:string},members:CheckIn[]}. CheckIn:{id:int,name:string,status:confirmed|waiting|never_confirmed,overdue:bool,check_in_at:ISO|null,reminder_enabled:bool,reminder_frequency_hours:int,reminder_timezone:string,next_reminder_at:ISO|null}. Invitation receipt data:{code:string,expires_at:ISO}; acceptance returns Membership. Check-in receipt and reminder receipt fields appear in their route rows above.
- Notification event:{id:UUID-string,event_id:UUID-string,title/body/status/location/source/source_label/delivery_status:string,water_level_cm:number|null,observed_at:ISO|null,message:string|null,is_simulation:bool,is_read:bool}. Authenticated users share the feed. Read markers are per-user. The raw source is preserved. Only admin_manual_simulation appears in the resident simulation feed. Webcam events remain internal. Verified public alerts use managed-alerts.
- FCM uses the same provenance rule and rejects unconfirmed sources before sending a message. The demo-topic restriction, string-valued data, `type: "flood_simulation"`, `is_simulation: "true"`, and event ID are preserved. The FCM `source` field is a display label (SIMULASI · Admin manual).
- FloodSummary:{service_status:not_configured|waiting|receiving|stale|unavailable,status:normal|warning|danger|unknown,is_stale:bool,data_type:database|unavailable,source/message:string,stale_after_minutes:int,updated_at:ISO|null,latest_observation:Observation|null}; is_simulation:bool is present on normal summary but absent in database-unavailable branch. Feed adds observations:Observation[]. Observation:{id:int,camera:{id:int,name:string,location:string}|null,status/observed_status/verification_status/source:string,confidence:decimal-string|null (ratio 0..1),water_level_cm/observed_water_level_cm:number|null,is_simulation:bool,model_name/model_version:string|null,observed_at/received_at/verified_at:ISO|null,is_stale:bool}. Stale values never imply current normal.
- Managed alert data items: id:int,title,hazard_type,risk_level,affected_area,description,source_name,source_url:string; area_geojson:object|null; starts_at/expires_at/verified_at/updated_at:timestamps nullable as stored. Affected road items: id:int,name/area_description/impact_level/status/source_name/source_url:string; latitude/longitude:decimal-string|null; route_geojson:object|null; observed_at/verified_at/updated_at:timestamps. Both collections are backend-only in the current Flutter client (no direct request consumer found).
- AI ingest optional fields: confidence:number 0..1; model_version:string max80; model_name:string max120; water_level_cm:number 0..10000; is_simulation:boolean; session_id:UUID|null; detection_metadata:object with only calibration_id (nullable string max80), reason (nullable string max100), detections (nullable array max30), waterline_y (nullable number 0..10000), latency_ms (nullable number 0..300000). Each detection permits class_name:string max80,confidence:number 0..1,bbox:number[4], each coordinate 0..10000. Ingest receipt:{status:accepted,idempotent:bool,detection_id:int,verification_status:string,risk_status:string}. This is a backend-only service endpoint.

### Security matrix coverage map

ApiSecurityMatrixTest enumerates every auth:sanctum API route at runtime: guest/invalid/expired/revoked token rejection and wrong-ability denial. Inactive collection tests cover user, reports, risk, family groups/memberships and notifications. Existing MobileApiTest covers owner-isolated history, token revocation, private upload and authentication validation. MobileFamilyRiskApiTest covers owner CRUD, linked member acceptance/check-in, unrelated member denial, reminder permissions, risk ownership and duplicate check-in. Added matrix tests cover every family owner-only operation against linked and unrelated users, invalid notification IDs and deterministic competing invitation claim. Existing NotificationCenterTest covers independent per-user read state. FloodDetectionApiTest/WebcamFloodTest cover ingestion secret, disabled camera, duplicate reference, stale state and webcam session expiry. AdminDashboardTest covers guest/member/content-admin restrictions and permitted modules.

Coverage is not yet exhaustive for every positive/negative admin action, inactive bound-resource route, missing identifier, real parallel database transactions. These remain explicit NOT TESTED cases rather than implied passes. The invitation race test interleaves a competing write after SELECT and before conditional UPDATE; it is not a multi-process MySQL load test.

## Route-by-route security inventory — B-03.1

| Method | URI | Middleware / protection | Verification |
|---|---|---|---|
| GET|HEAD | /api/affected-roads | api | Public route; validation/provenance tests where listed above |
| POST | /api/ai/detections | api, App\Http\Middleware\VerifyFloodAiToken, Illuminate\Routing\Middleware\ThrottleRequests:60,1 | FloodDetectionApiTest and WebcamFloodTest: service secret, validation, idempotency/session |
| GET|HEAD | /api/family-groups | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| POST | /api/family-groups | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| GET|HEAD | /api/family-groups/{familyGroup} | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| PUT | /api/family-groups/{familyGroup} | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| DELETE | /api/family-groups/{familyGroup} | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| GET|HEAD | /api/family-groups/{familyGroup}/check-ins | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| POST | /api/family-groups/{familyGroup}/members | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| PUT | /api/family-groups/{familyGroup}/members/{member} | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| DELETE | /api/family-groups/{familyGroup}/members/{member} | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| POST | /api/family-groups/{familyGroup}/members/{member}/invitation | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| POST | /api/family-invitations/accept | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| POST | /api/family-members/{member}/check-in | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| PATCH | /api/family-members/{member}/reminders | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| GET|HEAD | /api/family-memberships | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| GET|HEAD | /api/flood-detections | api, auth:sanctum, active.account, admin.permission:ai.manage | Restricted monitoring feed |
| GET|HEAD | /api/flood-notifications | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| POST | /api/flood-notifications/{event}/read | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| GET|HEAD | /api/home | api | Public route; validation/provenance tests where listed above |
| POST | /api/login | api, Illuminate\Routing\Middleware\ThrottleRequests:auth-login | Public route; validation/provenance tests where listed above |
| POST | /api/logout | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| GET|HEAD | /api/managed-alerts | api | Public route; validation/provenance tests where listed above |
| GET|HEAD | /api/news | api | Public route; validation/provenance tests where listed above |
| POST | /api/register | api, Illuminate\Routing\Middleware\ThrottleRequests:auth-registration | Public route; validation/provenance tests where listed above |
| GET|HEAD | /api/reports | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| POST | /api/reports | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| GET|HEAD | /api/risk-assessments | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| POST | /api/risk-assessments | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| GET|HEAD | /api/shelters | api | Public route; validation/provenance tests where listed above |
| GET|HEAD | /api/user | api, Illuminate\Auth\Middleware\Authenticate:sanctum, Laravel\Sanctum\Http\Middleware\CheckAbilities:mobile, App\Http\Middleware\EnsureActiveAccount | ApiSecurityMatrixTest: guest, invalid, expired, revoked, wrong ability; domain ownership tests referenced above |
| GET|HEAD | /api/weather-forecast | api | Public route; validation/provenance tests where listed above |
| GET|HEAD | /api/weather-warning | api | Public route; validation/provenance tests where listed above |


## B-03.1 final verification

- 33 API route entries inventoried from runtime routes; method/middleware rows above link to field dictionaries and ownership rules.
- Laravel: 86/86 tests, 721 assertions, exit 0. Flutter: 78/78 tests, exit 0. Analyzer: no issues, exit 0. Both repository git diff --check commands exited 0 (line-ending warnings only).
- Security fixes: atomic invitation consumption prevents a second claimant overwriting the winner; Flutter storage read/write failures become safe structured errors, failed 401 cleanup retains 401, and temporary profile-fetch failures preserve valid login tokens.
- Android SDK and Medium_Phone_API_37.0 emulator available. Emulator boot completed. Final debug APK built (exit 0), installed with adb install -r (Success), launched. Public host API smoke checks: home/weather/news/shelters all 200; home/weather/shelters simulation, news database. These host HTTP results do not prove device UI connectivity.
- Device UI inspection failed twice with null root node returned by UiTestAutomationBridge, including after wake/relaunch. No authorized QA credentials supplied; authenticated device feed and login were not exercised. No FCM sent.
- Reproduce later: start php artisan serve --host=0.0.0.0 --port=8000; in mobile workspace set TEMP/TMP to its .tmp directory; flutter build apk --debug --no-pub --dart-define=SIAGANOW_API_URL=http://10.0.2.2:8000/api; adb install -r build/app/outputs/flutter-apk/app-debug.apk; adb shell am start -n com.example.siaga_now_mobile/.MainActivity. Verify UI manually or retry automation when accessibility is available.
- Overall remains PARTIAL: broad route authentication and permission middleware tests are verified, but every positive/negative admin action, inactive bound-resource case and complete per-field consumer assertion are not exhaustively covered. A deterministic database-write interleaving tests invitation contention; independent concurrent processes are not tested.

## B-03.3 backend security & concurrency finalization — 2 December 2026

### Verified admin action behavior

`AdminDashboardTest::test_report_status_action_enforces_permissions_before_any_side_effect` exercises the real `PATCH /admin/reports/{report}/status` route. Guest → redirect to admin login; authenticated ordinary user → 403; content-admin without `reports.manage` → 403; denied requests leave report status `submitted` and create no `report.status_changed` audit log; disaster-officer with `reports.manage` → redirect success, report status updated, audit row created; nonexistent report ID → 404. Existing tests also exercise authorized news create/publication, report AI-verification audit, page visibility, and denial by the permission middleware inventory.

`AdminDashboardTest::test_inactive_admin_cannot_access_or_mutate_admin_resources` verifies an inactive user holding super-admin role is denied news list and publication mutation; article status and audit log remain unchanged. `ApiSecurityMatrixTest::test_expired_invitation_cannot_be_accepted_or_link_an_account` verifies expired invitation returns 422 and preserves the unlinked account/invitation state. Existing protected API route enumeration continues to test revoked/expired tokens. Inspection found no soft-delete trait/`deleted_at` behavior on the admin models; the current missing report binding case returns 404.

### Coverage boundary

Real route/action coverage is still incomplete across all admin families. The remaining matrix must cover authorized/denied create, update, delete, verify, and status actions plus database/audit side effects for alerts, shelters, hazard zones, news deletion/update, users/roles, roads, AI cameras/detections, webcam controls, and manual simulations. Cross-resource ownership is not applicable to the reviewed global admin resources in their current controller behavior, but must be revisited if scoped resources/policies are introduced. Existing route middleware checks do not substitute for those action-level cases.

### Invitation concurrency

The conditional atomic invitation update remains implemented. A genuine process-level acceptance attempt was run using two independent PHP workers synchronized at a start barrier. Each worker issued `POST /api/family-invitations/accept` through the Laravel HTTP kernel using a distinct Sanctum user/token, against a throwaway SQLite file with the required user/token/family fixture schema. Results: one process returned HTTP 200; the other returned HTTP 409 from the conditional-update loser path (`Undangan sudah digunakan atau tidak berlaku.`). The final database check found the invitation hash and expiry consumed and exactly one family member linked to user 1. The fixture was removed. This verifies independent-process concurrency on SQLite; MySQL lock/isolation behavior remains **NOT VERIFIED**. No production MySQL test or migration was attempted. Unknown/expired invitation returns 422.

### Regression and safety evidence

On 2 December 2026, focused admin tests passed 9/9 (50 assertions) and `ApiSecurityMatrixTest` passed 9/9 (206 assertions). Full Laravel `php artisan test --compact` passed 89/89 tests and 737 assertions (exit 0). `phpunit.xml` still selects SQLite `:memory:`. Read-only `php artisan migrate:status --no-ansi` reports 18 Ran and 1 Pending (report-AI); no migration command was run. Flutter was not rerun; separate baseline is 80/80 tests and clean analyzer. B-03 remains PARTIAL.

## B-03.4 admin mutation inventory and final authorization verification — 2 December 2026

### Runtime mutation inventory

Generated using `php artisan route:list --path=admin --json`. There are 30 POST/PUT/PATCH/DELETE admin routes: 28 permission-gated business mutations plus POST login and POST logout. Login/logout are session/authentication operations, not module data mutations. Every business route below has `auth`, `active.account`, and its listed `admin.permission` middleware. No separate admin notification-management route is registered; manual flood simulation is the notification-producing admin action.

| Module | Registered business mutations → controller method | Permission | Models/side effects |
|---|---|---|---|
| Reports | PATCH `/admin/reports/{report}/status` → `ReportController@updateStatus`; PATCH `/admin/reports/{report}/ai-verification` → `updateAiVerification` | `reports.manage` | `DisasterReport`, `ReportAiAnalysis`, `AdminAuditLog` |
| Alerts and warnings | POST `/admin/alerts` → `store`; PUT/PATCH `/admin/alerts/{alert}` → `update`; PATCH `/status` → `updateStatus`; PATCH `/verification` → `verify` | `alerts.manage` | `AdminAlert`, `AdminAuditLog`; no delete route |
| Shelters | POST `/admin/shelters` → `store`; PUT/PATCH `/{shelter}` → `update`; PATCH `/verification` → `verify` | `shelters.manage` | `Shelter`, `AdminAuditLog`; no delete or dedicated status route (status is a validated field on update) |
| Hazard zones | POST `/admin/hazard-zones` → `store`; PUT `/{zone}` → `update`; PATCH `/verification` → `verify` | `zones.manage` | `HazardZone`, `AdminAuditLog`; no delete or dedicated status route |
| News | POST `/admin/news` → `store`; PUT/PATCH `/{article}` → `update`; DELETE `/{article}` → `destroy`; PATCH `/publication` → `updatePublication` | `news.manage` | `NewsArticle`, storage image deletion where present, `AdminAuditLog` |
| Users and roles | PATCH `/admin/users/{user}/status` → `updateStatus`; PATCH `/roles` → `updateRoles` | `users.manage` | `User`, `admin_user_roles`, `AdminAuditLog`; self and last-super-admin safeguards remain |
| Affected roads | POST `/admin/roads` → `store`; PUT/PATCH `/{road}` → `update`; PATCH `/status` → `updateStatus`; PATCH `/verification` → `verify` | `roads.manage` | `AffectedRoad`, `AdminAuditLog`; no delete route |
| AI cameras/detections | POST `/admin/ai/cameras` → `storeCamera`; PUT `/cameras/{camera}` → `updateCamera`; PATCH `/detections/{detection}/verification` → `verifyDetection` | `ai.manage` | `AiCameraSource`, `AiDetection`, `AdminAuditLog`; Unknown detections cannot be asserted Normal or Danger |
| Webcam controls | POST `/admin/ai/webcam-simulation/session` → `WebcamMonitoringController@session`; POST `/stop` → `stop` | `ai.manage` | `AiCameraSource.monitoring_state`, `AiDetection`, `FloodAlertEvent`, audit/alert engine effects |
| Manual flood simulation | POST `/admin/flood-simulations` → `ManualFloodSimulationController@store` | `flood.simulate` | `FloodAlertEvent`, `AdminAuditLog`, queued `SendFloodAlert`; idempotency key prevents duplicate event/job |

Runtime test `AdminDashboardTest::test_every_admin_business_mutation_route_matches_the_permission_inventory` asserts the exact 28 route names, controller methods, and permission middleware. It intentionally excludes `admin.login.store` (guest + throttle) and `admin.logout` (auth + active-account).

### Authorization and side effects

`test_guest_and_wrong_permission_are_denied_on_all_admin_business_mutations_without_side_effects` sends requests to all 28 routes as a guest and as an admin lacking each route's permission (content-admin is used where disaster-officer lacks news permission). It verifies redirects/403 responses and unchanged records, report/AI states, audit logs, jobs, flood events, and queue. Resource fixtures ensure route binding is exercised before authorization checks.

Positive/action-specific tests verify:

- Reports: permitted report status and AI verification updates, expected audit rows, unchanged report status during AI review, invalid transitions/verification status, and missing IDs.
- User management: super-admin suspends and reactivates accounts, assigns/removes a role, and gets audited; ordinary/wrong-role/inactive admins are denied, invalid statuses and self-role changes fail without mutation, missing user is 404.
- Alerts/shelter/zones: disaster-officer create/update/verify actions and alert activation after verification are persisted/audited; shelter capacity zero is preserved. Simulation/unverified records cannot be promoted as verified where controller rules forbid it.
- News: authorized create/update/publication/delete actions and audits; invalid payload, wrong admin role, inactive account, and missing article are covered without unauthorized mutation.
- Roads: disaster-officer create/update/verify/activate and invalid status/missing resource cases, with corresponding audit rows.
- AI: authorized camera create/update and known-risk detection verification are audited; Unknown stays pending/unverified; missing detection is 404.
- Webcam/manual simulation: existing session start/stop behavior remains covered. Manual simulation denies ordinary, content-admin, and inactive officer; denied requests produce no event, audit, queue job, or delivery side effect. Authorized simulation remains idempotent and queues only its expected job.

Admin-owned records are global in the current controllers; they are not user-owner-scoped. There is no cross-owner policy to test on these routes. There are no soft-delete traits on these admin resources; nonexistent bound resources are tested as 404. Suspended target accounts can be reactivated by an authorized `users.manage` administrator.

Administrative status changes, role replacement, and CLI role assignment and revocation share a transaction lock on the seeded `super-admin` role row. An operational Super Admin holds that canonical role with `*` and has an active account. A legacy null status is treated as active, per existing authentication behavior. Other wildcard roles retain their existing permissions and do not satisfy the canonical-role invariant. The final operational Super Admin cannot be removed. Rejection uses HTTP 422 or a nonzero CLI exit. HTTP authorization is rechecked inside the lock. Changed mutations and their audits commit together. Confirmed no-ops and CLI cancellations do not create mutation audits. Two-connection target-engine verification is pending.

### Final results and acceptance

- New B-03.4 tests: 9 net new Laravel tests; suite increased from the B-03.3 supplied baseline of 89 tests / 737 assertions to **98/98 passed / 1,017 assertions**.
- `AdminDashboardTest`: 18/18 passed, 325 assertions. `ManualFloodSimulationTest`: 4/4, 46 assertions. `WebcamFloodTest`: 16/16, 109 assertions. `ApiSecurityMatrixTest`: 9/9, 206 assertions. All exit 0; no skipped tests reported.
- Commands: `php artisan route:list --path=admin --json`; `php artisan test --compact --filter=AdminDashboardTest`; corresponding focused commands for `ManualFloodSimulationTest`, `WebcamFloodTest`, `ApiSecurityMatrixTest`; full `php artisan test --compact`; `git diff --check`.
- Full suite uses SQLite `:memory:` via `phpunit.xml`. Active default connection remains MySQL. Read-only migration status remains 18 Ran / 1 Pending (report-AI); no migration command, destructive SQL, or production data operation was run.
- Invitation concurrency evidence is inherited from B-03.3 and was not repeated: two independent PHP processes against disposable SQLite produced one 200 and one 409; one membership won and the invitation was consumed. **MySQL locking remains NOT VERIFIED** and was not attempted against the active DB.
- Flutter is separately verified at 80/80 tests with clean analyzer; no Flutter source or commands changed in B-03.4. Android device UI remains BLOCKED by the previously recorded null root from UiTestAutomationBridge; it is not evidence of app failure.
- Donation UI/catalog remains removed from current scope; historical donation tables/records were preserved.

**B-03 status: COMPLETE for defined automated API contract and admin authorization acceptance.** Remaining deployment/device limitations (MySQL concurrency and Android UI automation) are explicitly NOT VERIFIED/BLOCKED and do not imply runtime success. No source route, role hierarchy, production schema, or API envelope was changed in B-03.4.

### Official disaster news catalog

`php artisan news:import-official` reads the repository-reviewed catalog without network access. New records are drafts by default. An approved operator may pass `--publish` to publish newly inserted records immediately. Both modes skip an existing curated identity or an existing canonical source link and preserve title, text, image, status, and editorial dates. To publish a previously imported draft, use the existing admin workflow. Production use requires separate authorization. Never execute either mode against the active database as verification.

`published_at` remains the SiagaNow editorial timestamp in the existing news API. The catalog stores the original publication calendar date, publisher, location and category separately because some sources publish only a date. The website identifies curated entries as source archives. These entries can be published in SiagaNow; editorial state `archived` hides them from the public list, detail and API. An official exercise is a factual publication about a drill. Fictional SiagaNow sample records keep their simulation classification.

Database item keys are unchanged. `source` may be null for a legacy record. `source_url` remains nullable and is null for simulation or unsafe historical URLs. Safe HTTP(S) links from other publishers remain compatible. In demo mode, empty public results with an imported catalog record return the existing unavailable envelope. A demo without curated records retains its configured simulation fallback. Database results continue to carry per-item `is_simulated`.

### Batch 03 Android contract details

`GET /api/news` keeps its existing fields, including the SiagaNow editorial `published_at` ISO timestamp and the nullable `source_url`. Only a real, published item whose catalog identity and source match includes `official_source`. Its fields are `publisher` (bmkg, bnpb or bpbd_sumbar), `published_on` (the original calendar date as YYYY-MM-DD), `url` (the approved canonical HTTPS article URL, equal to source_url), `classification` (the curated source category), and `is_archive: true` (an archived source publication, independent of SiagaNow editorial visibility). This attests to the source link and catalog metadata. SiagaNow editorial titles and summaries may be revised and have no claim of verification by the publisher. Simulation and ordinary external-source records omit the object.

Administrator observations retain nullable confidence ratios (0–1) and nullable water levels. Resident Android does not request or display observations.

### Batch 05 risk receipt and report history AI metadata

Risk POST confirms a pending receipt with a positive ID, persisted decimal:7 latitude/longitude, and a null result. The authenticated user owns the row. A vetoed create returns 503 without a confirmed ID. Older valid 201 responses may omit both coordinates. Receipt confirmation does not imply assessment availability.

Report history retains its owner-scoped cursor envelope and official report status. AI results remain in the administrator workflow.
