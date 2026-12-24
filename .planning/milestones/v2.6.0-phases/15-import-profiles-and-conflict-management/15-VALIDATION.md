---
phase: "15"
slug: import-profiles-and-conflict-management
status: validated
nyquist_compliant: true
wave_0_complete: true
created: "2026-12-23"
---

# Phase 15 validation

## Test infrastructure

Use the [CSV browser guide](../../../../tests/compat/CSV-BROWSER.md) for reproduction. The [evidence](15-RESULTS.json) records the affected areas at the tested commit, checksums, initial environment failure and retry. The full integrated rehearsal belongs to Phase 16.

## Per-task coverage

| Task | Requirements | Independent observations | Result |
| --- | --- | --- | --- |
| 15-01-01 | CSV-08, CSV-09 | [WordPress](../../../../tests/compat/hardening-import-preview.php) checked the profile keys, new contents under identical headers and mismatched positions. [Chromium](../../../../tests/compat/custom-csv.cjs) applied an existing mapping. | PASS |
| 15-01-02 | CSV-08, CSV-09 | A changed header required explicit repair. Update, rename, delete confirmation, account isolation and unchanged show snapshots passed. | PASS |
| 15-02-01 | CSV-10, CSV-11 | Five distinct outcomes, original row numbers, a working show reference, stored and incoming postal codes and conflicting earlier records. | PASS |
| 15-02-02 | CSV-11 | Two 5,000-row inputs without scripts, sparse native selection across pages, truncated posts, stale forms, legacy confirmations and a new conflict at commit. | PASS |
| 15-03-01 | CSV-12 | Correction file contents matched before and after import. A late venue change appeared in a new report. Owner, site, expiration and cleanup checks passed. | PASS |
| 15-03-02 | CSV-08 through CSV-12 | Keyboard, 320px and desktop, both script modes, one corrected retry, 23-column exported bytes, Calc text import and four upgrade scenarios. | PASS |

## Validation audit · 2026-12-23

- Each PHP version from 8.3 through 8.6 linted 112 files and passed 61 parser assertions. Nine native CSV workflow jobs, eight import-preview jobs with 47 assertions each, two full workflow cells and two upgrade jobs passed. The WordPress 7.0.9 and PHP 8.6 full workflow logged two known WordPress core deprecations.
- The initial 7.1.5 / PHP 8.6 CSV workflow ran out of Docker space while extracting WordPress. The same test ran successfully against the same revision with reduced concurrency. No unrelated Docker data was removed.
- The native fixture passed 18 HTTP smoke checks. Fresh [browser runs](15-UI-REVIEW.md) verified the profile and report controls and [5,000-row selections](../../../../tests/compat/selection-csv.cjs). All disposable browser fixtures were stopped.
- All 25 offline release tests passed. Four PHP branches passed 61 updater assertions each. The 125-job inventory matched the original list. Workflow lint, JavaScript syntax and Git whitespace checks passed.
- LibreOfficeDev 26.8 text import produced zero formulas and the three exported files matched the reference digest. The client logged font configuration warnings. This observation covers the tested text-import procedure.

No open task coverage gaps. See the [control checks](15-SECURITY.md) and [code review](15-REVIEW.md).
