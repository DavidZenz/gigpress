---
phase: 26-international-tour-management
reviewed: "2026-12-27"
depth: standard
files_reviewed: 41
files_reviewed_list:
  - README.md
  - admin/bulk-apply.php
  - admin/bulk-edit.php
  - admin/bulk-fields.php
  - admin/bulk-screen.php
  - admin/csv-custom-view.php
  - admin/csv-custom.php
  - admin/csv-export.php
  - admin/csv-mapping.php
  - admin/csv-preview.php
  - admin/csv-selection.php
  - admin/csv.php
  - admin/import-export.php
  - admin/reschedule-apply.php
  - admin/reschedule-dates.php
  - admin/reschedule-screen.php
  - admin/schedule-dates.php
  - admin/schedule-save.php
  - admin/schedule-screen.php
  - admin/schedule.php
  - admin/tour-time.php
  - css/gigpress-admin.css
  - docs/releasing.md
  - gigpress.php
  - scripts/gigpress-admin.js
  - tests/compat/README-international-tours.md
  - tests/compat/administration-list.php
  - tests/compat/bulk-editing.cjs
  - tests/compat/bulk-editing.php
  - tests/compat/csv-import.php
  - tests/compat/csv-timezones.php
  - tests/compat/fixtures/csv/release-timezones.csv
  - tests/compat/international-tours.cjs
  - tests/compat/international-tours.php
  - tests/compat/multiple-date-scheduling.php
  - tests/compat/release-csv.cjs
  - tests/compat/rescheduling.php
  - tests/compat/timezones.cjs
  - tools/release/matrix.py
  - tools/release/spreadsheet.py
  - tools/release/test_release.py
status: clean
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
---

# Phase 26 implementation review

Reviewed the changes from `3619ea8` through `03944da`. This includes 41 files outside planning, the [single-show clock contract](../../../../lib/event-time.php) used by the new paths and the interaction with existing review storage. The [validation record](26-VALIDATION.md) maps each behavior to repeatable checks.

## Findings and resolutions

| Observation | Resolution | Evidence |
| --- | --- | --- |
| The site-only clock admitted the New York spring gap and blocked a valid March 28 time. A multi-day end can have a different offset from its start. | [Shared clock validation](../../../../admin/tour-time.php) resolves the saved choice, checks each boundary and retains the actual UTC date and second. Unspecified hours have no UTC time. | The [mixed-tour regressions](../../../../tests/compat/international-tours.php) include Vienna, New York, Lord Howe and a manual +05:45 setting. |
| The original venue-only patch had no way to apply each distinct venue default. Rechecking only the show cannot detect a change to the site clock. | [Bulk comparison](../../../../admin/bulk-fields.php) resolves the destination by row. [Apply and Undo](../../../../admin/bulk-apply.php) check the same source and destination clocks inside the transaction. A six-field form still keeps the show timezone. | Zone-only edits, site resets, default changes, retry after a failed write, a later edit and a changed site during Undo have dedicated assertions. |
| A stale member of a linked move can make an otherwise valid target unavailable. | [Move checks](../../../../admin/reschedule-dates.php) revalidate original and proposed endpoints and occupants. [The writer](../../../../admin/reschedule-apply.php) updates both dates together for each verified group. | Group conflicts leave every dependent row untouched. Independent moves succeed. A full record comparison after Undo checks identity, seconds, span and relationships. |
| A classic export can lose a named timezone. The same local slot with two zone choices needs a conflict, even if the current offsets coincide. | [Download handling](../../../../admin/csv-export.php) recomputes counts from the exact selected rows, checks the warning acknowledgment and offers the 24th column. [Import](../../../../admin/csv.php) compares exact saved choices. [Review](../../../../admin/csv-preview.php) revalidates only the selected rows. | [Transfer tests](../../../../tests/compat/csv-timezones.php) check in-file and stored conflicts, selection, stale clocks, display and download. The [installed test](../../../../tests/compat/international-tours.cjs) exercises the refusal and the two successful downloads. |
| At 320 px a template button and the file input exceeded the panel width. Multi-day times were hard to distinguish. | `8b9d22c` wrapped the actions, bounded the picker, made each instant a separate line and kept the clock error visible during correction. | [Interface review](26-UI-REVIEW.md) covers the entry panel as well as the later review screens. |
| A repeat run populated a second page of venues. The test originally searched only the first page. | `384cfd6` follows the venue list’s next link until the exact edit link is found. | Repeating the test with the populated fixture exercised the second page successfully. |

## Compatibility and scope

The 23-column schema, saved mapping positions, private review ownership and local slot key remain unchanged. Editing an existing venue never retimes its saved shows. The transfer intentionally stores `site` as an empty choice and keeps a named `UTC` distinct. Public date membership, visitor-facing labels and external calendar clients remain in [Phases 27 and 28](26-HANDOFF.md).

No unresolved finding remains within Phase 26. The [installed rehearsal](26-ZIP-ACCEPTANCE.md) and [control review](26-SECURITY.md) document the integration checks and their limits.
