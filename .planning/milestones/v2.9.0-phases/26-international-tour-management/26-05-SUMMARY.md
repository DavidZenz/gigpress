---
phase: 26-international-tour-management
plan: "05"
subsystem: testing
tags: [wordpress, shows, timezones]
provides: ["Verify mixed tours in installed WordPress and spreadsheet software"]
key-files:
  modified: [tests/compat/international-tours.cjs, tests/compat/release-csv.cjs, tests/compat/README-international-tours.md, tools/release/matrix.py, tools/release/test_release.py, tools/release/spreadsheet.py, README.md, docs/releasing.md, tests/compat/fixtures/csv/release-timezones.csv, tests/compat/international-tours.php, tests/compat/timezones.cjs, admin/bulk-screen.php, admin/csv-selection.php, admin/import-export.php, admin/reschedule-screen.php, admin/schedule-screen.php, admin/tour-time.php, css/gigpress-admin.css]
requirements-completed: [DATE-06, BULK-06, MOVE-03, BULK-07, CSV-13, CSV-14]
completed: 2026-12-27
---

# Phase 26 plan 05 · Verify mixed tours in installed WordPress and spreadsheet software

The [installed tour workflow](../../../../tests/compat/international-tours.cjs) exercises venue defaults and overrides, corrections, before-and-after UTC review, calendar moves and Undo with JavaScript enabled and disabled. Keyboard checks cover the legacy export warning and both download choices. The [spreadsheet check](../../../../tools/release/spreadsheet.py) opens both formats in Calc and re-imports them on separate sites. Both exports survived byte for byte, with zero formulas. The existing 5,000-row import passed.

The [complete rehearsal](26-ZIP-ACCEPTANCE.md) on `03944da` passed all 129 jobs, including four installed upgrades. The [machine-readable results](26-RESULTS.json) and [validation record](26-VALIDATION.md) cover all six requirements. The build used disposable 2.9.0 metadata. The public release and tracked version remain 2.8.0.

Layout `8b9d22c` · workflow `384cfd6` · release checks `a86aeb4` · documentation `2081dfb` · independent editor and keyboard assertions `03944da`.

## Deviations from plan

Narrow-screen checks exposed an overflowing upload panel. The panel now fits at 320 pixels. The browser fixture now finds the venue across pages. Existing review fields and manual-offset sites retain upgrade coverage. A Docker interruption invalidated the first matrix run. A fresh run completed all jobs with two workers.

## Self-Check: PASSED
