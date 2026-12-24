---
phase: 15-import-profiles-and-conflict-management
plan: "02"
subsystem: imports
tags: [csv, wordpress]
provides: ["Review conflicts and select rows"]
affects: [milestone-audit]
key-files:
  modified: [admin/csv.php, admin/csv-preview.php, admin/csv-custom.php, admin/csv-custom-view.php, admin/csv-selection.php, admin/import-export.php, scripts/gigpress-admin.js, css/gigpress-admin.css, tests/compat/hardening-import-preview.php, tests/compat/browser-bootstrap.php, tests/compat/custom-csv.cjs, admin/csv-profiles.php, tests/compat/selection-csv.cjs]
requirements-completed: [CSV-10, CSV-11]
duration: 4 min
completed: 2026-12-23
---

# Phase 15 plan 02 · Review conflicts and select rows

Both paths submit a bounded page with a completion marker and store exceptions to the all-ready default. New tokens invalidate earlier pages. Native reviews from older releases retain their original confirmation contract. The display distinguishes existing shows from within-file duplicates, links matching shows and compares conflicting venue fields.

The 40 WordPress checks passed, including incomplete selections, changed data, stale pages and native pending reviews. The 18 HTTP smoke checks passed after updating the expected label. The [large browser test](../../../../tests/compat/selection-csv.cjs) ran without scripts on 5,000 eligible rows. Clearing imported zero, two selections on separate pages imported exactly those rows, and a second file imported all 5,000. The fixture removed its services and volumes.

## Self-Check: PASSED

See [validation](15-VALIDATION.md) for phase evidence.
