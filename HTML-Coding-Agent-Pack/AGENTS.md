# Project Working Agreement

## Project assumptions
- Treat this repository as plain HTML, CSS, and JavaScript unless inspection proves otherwise.
- Do not assume a framework, bundler, package manager, test runner, or build command.
- Inspect the existing structure, README, package manifest, and current conventions before editing.

## Quality bar
- Preserve existing behavior and visual language unless the task explicitly changes them.
- Prefer the smallest complete change over broad refactors.
- Use semantic HTML, accessible labels, keyboard-operable controls, and responsive CSS.
- Avoid unnecessary dependencies and duplicated styles or scripts.
- Keep JavaScript defensive: handle missing elements, invalid state, and asynchronous errors where relevant.
- Do not introduce inline event handlers if the project uses separate scripts.
- Do not hard-code secrets, tokens, or private data.

## Delegation protocol
For non-trivial tasks:
1. Ask `codebase_explorer` to map relevant files and behavior without editing.
2. Assign implementation to `frontend_engineer` only. Avoid concurrent writers on overlapping files.
3. Ask `qa_tester`, `ui_ux_auditor`, and `accessibility_auditor` to inspect independently.
4. Ask `code_reviewer` for a final read-only review.
5. Fix only evidence-backed findings and re-run the relevant checks.

For small changes, do not spawn every agent. Use the minimum number of agents that materially improves quality.

## Change safety
- Do not edit unrelated files.
- Do not delete or overwrite user data.
- Do not modify `.env`, secrets, deployment settings, or external service configuration without explicit authorization.
- Do not run destructive commands, deployment, publishing, or Git push unless explicitly requested.
- Inspect available scripts before running commands.
- If a test or browser tool is unavailable, state that it was not run. Never invent a passing result.

## Final response
Report:
- what changed;
- files changed;
- checks actually run and their results;
- known limitations or unverified behavior.
