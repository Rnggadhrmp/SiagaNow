# SiagaNow Flutter / Android implementation

Read `AGENTS.md`, `SIAGANOW_CONTEXT.md`, and implementation records.

Task: [DESCRIBE SCREEN / FEATURE]
Affected flow: [USER FLOW]
Out of scope: [LIST]

Before editing:
- Inspect `pubspec.yaml`, lockfile, app entry, routes, state management, repositories, API clients, platform manifests, and relevant tests.
- Trace screen -> state -> repository/API -> response -> UI state.
- Identify permission requirements and lifecycle behavior.
- Confirm the backend contract before changing client assumptions.

Implementation requirements:
- Follow existing architecture and state-management conventions.
- Avoid unnecessary packages and broad refactors.
- Handle loading, success, empty, error, offline, timeout, retry, and permission-denied states.
- Dispose controllers, streams, camera resources, and subscriptions.
- Request only permissions required by the feature.
- Preserve Android back navigation, accessibility, and responsive layouts.
- Do not hardcode secrets or API credentials.
- Do not claim emulator validation as physical-device validation.

Verification:
- Discover available Flutter commands and test targets first.
- Run relevant analyze/tests/build only if configured and safe.
- Report device/emulator, OS/API level, and scenarios actually tested.
- Update implementation records with limitations.

No dependency upgrade, signing configuration change, destructive data operation, commit, or push without approval.