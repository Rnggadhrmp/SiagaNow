# SiagaNow Web / Laravel Blade implementation

Read `AGENTS.md`, `SIAGANOW_CONTEXT.md`, and current implementation records.

Task: [DESCRIBE EXACT CHANGE]
Scope: [ROUTE / PAGE / COMPONENT]
Out of scope: [LIST]

Before editing:
- Inspect git status and diff.
- Trace route -> middleware -> controller/request -> data -> Blade -> CSS/JS.
- Inspect existing shared partials, design tokens, CSS cascade, and related tests.
- Identify exact root cause and list intended files.
- Define acceptance criteria and behavior that must remain unchanged.

Implementation:
- Use the smallest complete patch.
- Preserve routes, data meaning, validation, authorization, and existing behavior.
- For visual tasks, use Figma for layout and established SiagaNow design tokens for style.
- Avoid global CSS changes unless the root cause is truly global.
- Avoid duplicate overrides and nested card surfaces.
- Keep the scenic background and footer behavior consistent.
- Do not invent data, official warnings, or article content.

Validation:
- Inspect available scripts/config first.
- Run relevant build/tests and inspect exact exit status.
- If browser tooling exists, compare baseline and result at the same viewport.
- Do not claim visual verification without rendered evidence.
- Inspect final git diff for accidental changes.

Update implementation records and report COMPLETE/PARTIAL with exact evidence and limitations.
No migration, production data write, commit, or push without explicit approval.