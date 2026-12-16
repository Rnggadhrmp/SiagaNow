# B-04.1.19 — SiagaNow Global Design Consistency Audit

This is an audit-first task. Do not begin with a mass redesign.

Read `AGENTS.md`, `SIAGANOW_CONTEXT.md`, `IMPLEMENTATION_STATUS.md`, and `IMPLEMENTATION_PROGRESS.md`. Inspect `git status` and current diff.

Audit all in-scope public pages and the eight “Informasi & Kesiapsiagaan Bencana” destinations/menu grid.

Compare:
- Navbar position, dimensions, active states, wrapping, and scrollbar behavior.
- Hero/intro hierarchy and surface tokens.
- Primary content vs supporting card composition.
- Mint/paper transparency, border, radius, and shadow.
- Typography, buttons, inputs, badges, and spacing.
- Scenic background from page top to bottom, especially lower/darker composition.
- Footer partial, normal flow, spacing, transparency, and mobile behavior.
- Responsive layout at 1440, 1024, 768, 390, 360, and 320px when browser tooling permits.
- CSS cascade conflicts, duplicate selectors, and global rules causing page-specific regressions.

Use Figma as the layout reference and EcoBuild only as style inspiration. Do not force every page into an identical layout; preserve functional differences.

For each finding, report:
- Page and exact component
- Evidence (screenshot/browser observation or code path)
- Severity and user impact
- Root cause vs hypothesis
- Smallest safe correction
- Pages likely affected by the correction

Classify findings:
A. Safe shared-system fixes
B. Page-scoped fixes
C. Intentional differences that should remain

Do not edit files in the initial audit. Present a phased correction plan and wait for approval before broad changes. No database/backend/API/Flutter changes unless explicitly in scope.