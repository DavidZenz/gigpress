---
phase: 25-timezone-foundations
reviewed: "2026-12-27"
depth: standard
files_reviewed: 36
files_reviewed_list:
  - README.md
  - admin/bulk-fields.php
  - admin/db.php
  - admin/handlers.php
  - admin/new.php
  - admin/schedule-dates.php
  - admin/timezones.php
  - admin/venues.php
  - css/gigpress-admin.css
  - docs/releasing.md
  - gigpress.php
  - lib/event-time.php
  - scripts/gigpress-admin.js
  - tests/compat/README-timezones.md
  - tests/compat/administration-entry.php
  - tests/compat/administration-list.php
  - tests/compat/administration-timezones.php
  - tests/compat/fixtures/upgrade-preservation/1.0.php
  - tests/compat/fixtures/upgrade-preservation/1.1.php
  - tests/compat/fixtures/upgrade-preservation/1.2.php
  - tests/compat/fixtures/upgrade-preservation/1.3.php
  - tests/compat/fixtures/upgrade-preservation/1.4.php
  - tests/compat/fixtures/upgrade-preservation/1.5.php
  - tests/compat/fixtures/upgrade-preservation/1.6.php
  - tests/compat/hardening-time-calendar.php
  - tests/compat/hardening-uninstall.php
  - tests/compat/probe.php
  - tests/compat/public-migrated.php
  - tests/compat/timezones.cjs
  - tests/compat/timezones.php
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/preferences.php
  - tests/compat/updates/site.php
  - tests/compat/upgrade-preservation-migrations.php
  - tools/release/matrix.py
  - tools/release/test_release.py
status: clean
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
---

# Phase 25 implementation review

Reviewed the changes since the [baseline](25-BASELINE.md) at `131ab90` through `11b9ca6`. This includes the administration and runtime code, fixture definitions, compatibility runner assertions and upgrade evidence. The [validation record](25-VALIDATION.md) links to the executable checks.

## Clocks and data

- [Event boundaries](../../../../lib/event-time.php) use the saved show zone or WordPress site time. Named input must match a supported identifier exactly. Manual site offsets still work. Dates, timed values and the single unknown-time marker take separate paths. The implementation uses each endpoint’s own offset and checks neighboring offsets for a second possible instant.
- The [storage upgrade](../../../../admin/db.php) adds two empty fields to the 1.6 schema and verifies both definitions. Only older versions run the historical converters. The current-version check runs before loading the editors and output code. A mismatched definition pauses writes.
- Old edit and Undo approvals hashed entire rows. [Bulk review](../../../../admin/bulk-fields.php) and [schedule review](../../../../admin/schedule-dates.php) exclude only the new empty fields. Any named choice remains part of the comparison. The six regression cases in [timezones.php](../../../../tests/compat/timezones.php) exercise both sides.

## Editor and linked posts

- [The save operation](../../../../admin/handlers.php) validates the submitted source and clock before preparing related records. [The preview](../../../../admin/timezones.php) only reads the chosen venue and the edit target. A changed input, default or saved named result sends the form back to review. A failed last insert reuses an inline venue and post.
- The live preview sends a short list of clock, venue, relationship and form fields. It cancels stale requests, discards late replies and writes response text with `textContent`. With scripts unavailable, [the native form](../../../../admin/new.php) can preview and correct the same data.
- A newly scheduled timed post receives its WordPress site date and UTC instant. A later venue default change leaves the show and any existing post untouched. Reapplying the new default keeps the time on the ticket.

## Corrections verified during review

| Finding | Resolution | Proof |
| --- | --- | --- |
| WordPress could return the same null scalar for a missing venue and an empty default. A placeholder clock in the scheduler could place a date-range error on a nonexistent field. | Read a venue row, distinguish an empty string from a missing row and validate shared schedule details separately. | `110139d` and all [entry and scheduling checks](../../../../tests/compat/administration-entry.php). |
| Mobile controls exceeded the available width. The site name clipped inside a native selector. The sticky save bar could obscure a correction. | Fit controls and wrap the site name. Display each clock separately. Reserve space above form targets. | `aea6f9b` and `7011ccf`, [interface evidence](25-UI-REVIEW.md). |
| A crash between saving the marker and removing the journal could leave an upgrade stuck. A schema-only journal could contain unexpected replacement settings. | Validate completed steps and retire only verified finished records. Reject conflicting 1.6 migration state. | Reproduced at `6441f8d` and corrected in `16e2c14`. [Preservation tests](../../../../tests/compat/upgrade-preservation-migrations.php) compare each retry with its own original records, including the linked post. |
| The bulk destination used a separate comparison. A previously reviewed destination looked changed just because the new column was empty. | Share the same venue comparison across the source, destination and scheduling checks. Keep named changes visible. | Reproduced on a native upgrade at `16e2c14` and corrected in `11b9ca6`. The [installed comparison](../../../../tests/compat/updates/preferences.php) checks all 26 shows, the destination and the scheduled venue. |

## Outcome

No open finding remains in Phase 25. [The handoff](25-HANDOFF.md) separates bulk operations and CSV, public output and final package qualification from this phase’s single-show workflow.
