---
phase: 15-import-profiles-and-conflict-management
plan: "01"
subsystem: imports
tags: [csv, wordpress]
provides: ["Private mapping profiles"]
affects: [milestone-audit]
key-files:
  modified: [admin/csv-profiles.php, admin/csv-preview.php, admin/csv-custom.php, admin/csv-custom-view.php, admin/import-export.php, tests/compat/hardening-import-preview.php]
requirements-completed: [CSV-08, CSV-09]
duration: 3 min
completed: 2026-12-23
---

# Phase 15 plan 01 · Private mapping profiles

The custom mapping screen supports save, apply and deliberate update. The import screen lists private rename and delete controls. Only preferences and an ordered header fingerprint persist. When a layout changes, the user checks new suggestions and explicitly confirms the layout. The site cleanup includes profiles.

All 33 preview checks passed on WordPress 7.1.5 with PHP 8.3.38, including profile reuse, changed columns, ownership and deletion. The plan coverage check found all five requirements and four decisions.

## Self-Check: PASSED

See [validation](15-VALIDATION.md) for phase evidence.
