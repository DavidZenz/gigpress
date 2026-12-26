---
phase: 21-advanced-show-management
plan: "04"
subsystem: administration
tags: [wordpress, shows, selection]
provides: ["Verify the installed workflow and archive behavior"]
affects: [22-bulk-editing]
key-files:
  modified: [README.md, admin/handlers.php, admin/show-selection.php, admin/shows.php, css/gigpress-admin.css, docs/releasing.md, tests/compat/ADMIN-BROWSER.md, tests/compat/administration-list.php, tests/compat/browser-bootstrap.php, tests/compat/calendar-builder.cjs, tests/compat/hardening-archive-bench.php, tests/compat/listing-builder.cjs, tests/compat/show-management.cjs, tests/compat/show-management.php, tests/compat/updates/browser.cjs, tests/compat/visitor-filters.cjs, tools/release/baseline.json, tools/release/matrix.py, tools/release/test_release.py]
requirements-completed: []
completed: 2026-12-26
---

# Phase 21 plan 04 · Verify the installed workflow and archive behavior

## Installed workflow

- `c57db40` added the [installed Shows exercise](../../../../tests/compat/show-management.cjs) and required its result in both visitor jobs. The [release tests](../../../../tools/release/test_release.py) reject missing or mistyped evidence.
- `9f56e58` bound a filter warning to the reviewed revision, preserved a direct lookup while sorting, enlarged the row action target and corrected the Sold Out contrast. `12b4fc5` added accurate singular and plural feedback for Trash and Undo.
- `214ad33` updated the [native HTTP regression](../../../../tests/compat/browser-bootstrap.php) to submit the displayed form and action. It checks all 57 assertions, including the clicked ID, the checked neighbor, cancellation, stale page protection and replay.
- `876a0f5` and `d8622aa` use the reduced-motion preference for consecutive WordPress admin form submissions. The tests retain their real controls, database comparisons and browser error assertions.

## Archive and compatibility results

`744e5f4` added [archive measurements](../../../../tests/compat/hardening-archive-bench.php), updated the [usage guide](../../../../README.md) and [release guide](../../../../docs/releasing.md), and pinned the verified 2.7.1 ZIP and manifest. At 50,000 rows, city search returned a 25-row page from 45,454 matches using two queries. A narrower filter matched 908 shows in four queries. Review loaded 10 of 25 eligible checks in five queries.

All six requirements implemented in the first three plans passed integrated validation. The final [rehearsal](21-RESULTS.json) at `d8622aa` passed 129/129 jobs. All 33 offline tests passed. Each of the nine administration jobs passed 1,397 assertions. The [package checks](21-ZIP-ACCEPTANCE.md) include both supported WordPress lines, four upgrades and a LibreOffice round trip. The [interface review](21-UI-REVIEW.md) recorded 240 layout probes and 40 scoped scans.

## Deviations from plan

Parallel sites exhausted local resources during early checks. After restoring OrbStack and cleaning up owned sites, the full runs used one worker. The [review](21-REVIEW.md) documents the stale-warning and layout findings, the obsolete native form selector and WordPress navigation failures. Retests used a fresh build from a clean commit. No production version, tag or remote release changed.

## Self-Check: PASSED
