# Read-only project audit

Read `AGENTS.md`, `SIAGANOW_CONTEXT.md`, and the implementation records first.

Perform a read-only investigation of the requested area.

1. Inspect `git status --short`, branch, and current diff. Preserve all existing modifications.
2. Map the real source files and execution path. Do not assume architecture from filenames.
3. Inspect the relevant routes, middleware, controllers, requests, services, models, views, frontend scripts, Flutter widgets, or AI pipeline as applicable.
4. Identify verified defects separately from hypotheses and unverified risks.
5. Provide file paths, symbols/selectors, and line references where available.
6. State which tests or runtime checks are available; do not run destructive operations.
7. Do not edit files, install packages, run migrations, write application data, commit, or push.

Output:
- Scope and assumptions
- Existing behavior
- Relevant file map
- Findings by severity with evidence
- Regression/security risks
- Unknowns and checks requiring browser/device access
- Smallest safe implementation plan

Do not implement until the parent/user approves the plan.