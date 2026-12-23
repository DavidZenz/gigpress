---
phase: 14-flexible-csv-imports
plan: "02"
subsystem: imports
tags: [csv, wordpress]
provides: ["Mapping and private review"]
affects: [15-import-profiles-and-conflict-management, milestone-audit]
key-files:
  modified: [admin/csv.php, admin/csv-preview.php, admin/csv-custom.php, admin/csv-custom-view.php, admin/import-export.php, css/gigpress-admin.css]
requirements-completed: [CSV-03, CSV-04, CSV-05, CSV-06]
duration: 6 min
completed: 2026-12-23
---

# Phase 14 plan 02 · Mapping and private review

Commits `74b7003` and `8eee226` use the existing user and site review, lifetime, access checks and persistence. The original form keeps its template and primary action. Mapping, separator changes and remapping rotate the session token. The existing focus handler targets the new step. No JavaScript dependency was added.

All 18 native fixture checks passed. Chromium 149 exercised custom imports with scripts enabled and disabled, including a 26-row tab-separated review, cancellation, remapping, ambiguous dates and export. The 320px and desktop views fit the panel. The custom CSV export matched the prior native byte digest.

## Self-Check: PASSED

See [validation](14-VALIDATION.md) for phase evidence.
