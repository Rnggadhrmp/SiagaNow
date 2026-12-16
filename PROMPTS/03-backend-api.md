# SiagaNow Laravel backend / API implementation

Read `AGENTS.md`, `SIAGANOW_CONTEXT.md`, and implementation records.

Task: [DESCRIBE ENDPOINT / BEHAVIOR]
Consumers: [WEB / ANDROID / ADMIN / OTHER]
Out of scope: [LIST]

Investigate before editing:
- Route and middleware.
- Authentication and authorization/policy.
- FormRequest or validation.
- Controller/service/model/repository flow.
- API resources and response contract.
- Existing tests and test database configuration.
- Consumers in web, Android, and admin.

Requirements:
- Preserve endpoint method, route name, response shape, status semantics, and existing consumers unless explicitly changed.
- Validate server-side and authorize every protected action.
- Check mass assignment, SQL injection, IDOR, file upload, path traversal, rate limits, CORS, error leakage, and sensitive logging.
- Keep secrets out of code and output.
- Add focused tests for success, validation failure, unauthenticated, unauthorized, not-found, and relevant boundary/error cases.
- Do not assume an unavailable upstream API is returning valid data.

Database safety:
- Inspect PHPUnit and effective non-secret DB configuration.
- Never run migrate:fresh, db:wipe, schema:drop, truncation, or production migrations without explicit approval.
- Do not modify `.env`.
- Do not write application data as a test shortcut.

After implementation:
- Review API compatibility with every affected consumer.
- Run only existing relevant checks.
- Update implementation records.
- Report exact contract changes, tests, limitations, and database safety.

No commit or push without approval.