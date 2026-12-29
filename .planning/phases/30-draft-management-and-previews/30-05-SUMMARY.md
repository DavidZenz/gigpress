---
phase: 30-draft-management-and-previews
plan: "05"
subsystem: draft management
tags: [wordpress, shows, publication]
provides: ["Preserve public CSV exports and explain draft exclusions"]
key-files:
  modified: [admin/csv-export.php, admin/import-export.php, scripts/gigpress-admin.js, tests/compat/csv-export.php, tests/compat/publication.cjs]
requirements-completed: [CSV-16]
completed: 2026-12-29
---

# Phase 30 plan 05 · Preserve public CSV exports and explain draft exclusions

The export summary shows how many matching drafts are excluded. Both the native form and the live preview use the same artist, tour and date filters. Authorized managers can use draft-only names. The download still selects only public rows. The confirmation for timezone loss counts named zones only in the public selection.

Implementation commits — `ef39d3c`, `05e75ac`.

## Verification

The new count, filter and AJAX assertions failed on the previous implementation. All CSV cases and the archive benchmark passed on WordPress 7.1.5 with PHP 8.3.38. The count used one query without loading row data at 1,000, 10,000 and 50,000 shows. Chromium with and without scripts showed zero public shows and 26 matching drafts, then two public shows and 24 matching drafts. Both downloads had the same dates, seconds and fields except the expected timezone column. A draft-only zone caused no warning. The full spreadsheet round trip runs under plan 06.

## Deviations from plan

The empty export notice now explicitly describes public matches. Existing CSV headers and the timezone loss confirmation remain unchanged.

## Self-Check: PASSED
