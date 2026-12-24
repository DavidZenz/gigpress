---
phase: 15-import-profiles-and-conflict-management
plan: "03"
subsystem: imports
tags: [csv, wordpress]
provides: ["Private reports and import acceptance"]
affects: [milestone-audit]
key-files:
  modified: [admin/csv-report.php, admin/csv-preview.php, admin/csv-selection.php, admin/import-export.php, gigpress.php, tests/compat/hardening-import-preview.php, tests/compat/custom-csv.cjs, tests/compat/CSV-BROWSER.md, README.md, admin/csv-profiles.php]
requirements-completed: [CSV-12]
duration: 12 min
completed: 2026-12-23
---

# Phase 15 plan 03 · Private reports and import acceptance

Private downloads use authenticated WordPress POST forms and contain row numbers, labels, fields, reasons and next steps. Live reports follow the active review. After import a fresh token references only the diagnostics for 15 minutes. A late conflict is included. Normal CSV transfer is unchanged.

The browser found a missing helper on the download route and a hidden profile manager on the results page. Both were corrected and the complete scenario passed on a new site. Both downloads agreed, the corrected row imported once and the previous show stayed unchanged. The three-site Calc test reproduced the reference export with all 23 fields and zero formulas.

[Targeted checks](15-RESULTS.json) cover 25 jobs. The first run passed 24 jobs and had one Docker storage error while extracting WordPress. That job passed on an independent retry at the same commit with fewer concurrent sites. All four upgrade sites preserved pending reviews and calendar identifiers. All 25 offline release tests passed.

## Self-Check: PASSED

See [validation](15-VALIDATION.md) for phase evidence.
