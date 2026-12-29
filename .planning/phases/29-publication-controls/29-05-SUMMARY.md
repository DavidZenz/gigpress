---
phase: 29-publication-controls
plan: "05"
subsystem: publication
tags: [wordpress, shows, publication]
provides: ["Apply publication policy across existing alternate writers"]
key-files:
  modified: [admin/csv-export.php, admin/csv-preview.php, admin/csv-selection.php, admin/csv.php, admin/import-export.php, admin/listing-builder.php, admin/new.php, admin/schedule-save.php, admin/schedule-screen.php, admin/schedule.php, admin/tour-conversion.php, lib/publication.php, tests/compat/csv-conversion.php, tests/compat/csv-export.php, tests/compat/hardening-import-preview.php, tests/compat/multiple-date-scheduling.cjs, tests/compat/multiple-date-scheduling.php, tests/compat/publication-permissions.php, admin/bulk-apply.php, admin/bulk-edit.php, admin/reschedule-apply.php, admin/show-selection.php, tests/compat/administration-list.php, tests/compat/bulk-editing.php, tests/compat/publication-bulk.php, output/gigpress_shows.php]
requirements-completed: [DRAFT-03]
completed: 2026-12-29
---

# Phase 29 plan 05 · Apply publication policy across existing alternate writers

Check current access before consuming a public import, scheduling or conversion confirmation and on retry. CSV and multiple-date inserts explicitly publish. Transfer excludes drafts. Keep private tour conversions private. Recheck mixed selections, bulk edits, date changes and Undo, including draft-only edits by contributors. Compare old review data without treating a change of publication as unchanged.

Implementation commits — `f477c6f`, `6aa6f27`, `d08e38c`.

## Verification

Initial role-change checks demonstrated unauthorized import, scheduling, conversion, edit and move paths. All nine CSV cases, entry creation, list bulk, full workflows, public publishing and all 486 hardening checks passed on WordPress 7.1.5 / PHP 8.3.38. The conversion retry case and all eight administration cases also passed on WordPress 7.0.9 / PHP 8.4.29.

## Deviations from plan

The first performance run counted a second show query for the artist total. Fetching the total in the unlimited listing query restored the single-query guarantee with the 500-show fixture. The CSV tests now change the actual management setting instead of only a cached copy. Retain the legacy edit_posts default for an absent setting.

## Self-Check: PASSED
