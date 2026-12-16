# SiagaNow — Task Workflow Checklist

Use this checklist for every non-trivial implementation.

## A. Intake
- [ ] Restate the user's requested outcome in one sentence.
- [ ] Identify platform(s), page(s), and feature(s) in scope.
- [ ] Identify explicit exclusions.
- [ ] Define observable acceptance criteria.
- [ ] Identify data, security, and backward-compatibility risks.
- [ ] Ask a focused question only if ambiguity changes behavior or risk.

## B. Preflight
- [ ] Confirm repository root.
- [ ] Read `AGENTS.md` and `SIAGANOW_CONTEXT.md`.
- [ ] Read relevant implementation records.
- [ ] Inspect `git status --short`, branch, and current diff.
- [ ] Identify pre-existing modifications to preserve.
- [ ] Inspect relevant manifests, versions, routes, and test configuration.
- [ ] Do not expose `.env` or secrets.

## C. Investigation
- [ ] Map entry point and actual execution path.
- [ ] Identify source of truth and data provenance.
- [ ] Reproduce issue or establish code evidence.
- [ ] Separate facts, hypotheses, and unknowns.
- [ ] Check shared component/CSS cascade before local overrides.
- [ ] Identify regression surface.
- [ ] Provide a small file-level implementation plan.

## D. Implementation
- [ ] One writer owns overlapping files.
- [ ] Change only files necessary for scope.
- [ ] Preserve existing contracts and functionality.
- [ ] Reuse existing patterns/tokens.
- [ ] Handle empty/loading/error/permission-denied states.
- [ ] Avoid fake data, placeholder success, and dead controls.
- [ ] Do not change dependencies unless approved.
- [ ] Inspect diff after each meaningful patch.

## E. Verification
- [ ] Discover commands from project files; do not assume.
- [ ] Run focused checks.
- [ ] Run broader regression tests if appropriate.
- [ ] Check logs/errors and actual exit codes.
- [ ] Visual tasks: inspect actual browser rendering and target breakpoints.
- [ ] Flutter tasks: distinguish static analysis, emulator, and physical-device checks.
- [ ] Database tasks: verify test database isolation before writes.
- [ ] Reviewer findings are evidence-backed.
- [ ] Fix valid findings and rerun affected checks.

## F. Documentation and closeout
- [ ] Update implementation records without deleting history.
- [ ] Record exact files and task scope.
- [ ] Record exact checks and results.
- [ ] Record viewport/device coverage.
- [ ] Record limitations and unverified behavior.
- [ ] Set COMPLETE only if acceptance criteria are met; otherwise PARTIAL.
- [ ] Confirm no accidental unrelated changes.
- [ ] No commit/push unless explicitly requested.

## Stop conditions

Stop and ask the user before:
- changing production database state;
- running destructive migrations or seeders;
- changing authentication/authorization policy beyond the requested scope;
- changing API contracts used by another platform;
- adding a new dependency with material security/build impact;
- deleting or replacing user data;
- changing official warning semantics or disaster thresholds;
- publishing, deploying, committing, or pushing.