---
phase: 14-flexible-csv-imports
plan: "01"
subsystem: imports
tags: [csv, wordpress]
provides: ["Custom parsing and field mapping"]
affects: [15-import-profiles-and-conflict-management, milestone-audit]
key-files:
  modified: [admin/csv.php, admin/csv-mapping.php, tests/compat/csv-mapping.php]
requirements-completed: [CSV-03, CSV-04, CSV-05]
duration: 2 min
completed: 2026-12-23
---

# Phase 14 plan 01 · Custom parsing and field mapping

Commit `f96ccca` separated native header validation from bounded CSV parsing. Custom files can map 100 source positions, including fields after column 23. The 61 offline checks passed on PHP 8.3, covering delimiter detection, UTF-8, quotes, aliases, collisions, exact dates and times, malformed records and the 5,000-row boundary. Plan 02 connects this to the existing review.

## Self-Check: PASSED

See [validation](14-VALIDATION.md) for phase evidence.
