---
phase: 13-release-workflow-improvements
reviewed: 2026-12-23T14:44:30Z
depth: standard
files_reviewed: 19
files_reviewed_list:
  - .github/workflows/compatibility.yml
  - .github/workflows/release.yml
  - README.md
  - docs/releasing.md
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/contracts.php
  - tests/compat/updates/fixtures.py
  - tests/compat/updates/run.sh
  - tests/compat/updates/site.php
  - tests/compat/updates/transport.php
  - tools/release/baseline.json
  - tools/release/candidate.py
  - tools/release/matrix.py
  - tools/release/publish.py
  - tools/release/release.py
  - tools/release/status.py
  - tools/release/test_inputs.py
  - tools/release/test_release.py
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
status: clean
---

# Phase 13 code review

Reviewed the 18 changed files between `f6e226b` and `ce4c250` and the follow-up browser test guide. No open findings. The changes affect the release tools, tests, workflows and documentation. No plugin runtime files changed.

## Corrections made during implementation

- The browser could miss login navigation. It now starts waiting before submitting. Both single and network installations completed the patch rehearsal.
- A release that appeared during an upload could make the original baseline stale. The publisher checks the latest release before creating a draft and again before publishing it. The regression test leaves the draft unpublished when the baseline changes.
- A partial HTTP response could contaminate retry output. Each public download attempt now has an independent response buffer. Tests cover a successful second attempt and a bounded failure.
- The release guide separates the read-only CLI inspection from the explicit approval command. The first manual upgrade links directly to the historical 2.5.0 release even when the main link moves.
- The browser test guide now distinguishes verified published assets from the temporary standalone target and the release matrix candidate.

## Checks

Both workflows passed actionlint. All 24 tests passed against the shipped version and again in a separate disposable clone with temporary 2.6.0 metadata. The latter exercised the normal two-build path and generated the same pair as the rehearsal. Synthetic results were used only to check the workflow handoff offline. The separate [phase validation](13-VALIDATION.md) records runtime evidence.

The read-only status check recomputes the bundle fingerprint for the maintainer to compare with the validation summary. The protected job enforces this comparison automatically. Both public and API downloads for 2.5.0 matched the original reviewed files. No live publication was attempted.
