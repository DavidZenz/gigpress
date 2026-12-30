---
phase: 31-scheduled-announcements
reviewed: "2026-12-30"
depth: standard
files_reviewed: 51
files_reviewed_list:
  - README.md
  - admin/announcement-change.php
  - admin/announcement-screen.php
  - admin/announcement-store.php
  - admin/announcement-time.php
  - admin/announcements.php
  - admin/bulk-apply.php
  - admin/bulk-edit.php
  - admin/bulk-publish.php
  - admin/bulk-screen.php
  - admin/bulk-store.php
  - admin/csv-export.php
  - admin/db.php
  - admin/entry-publication.php
  - admin/handlers.php
  - admin/import-export.php
  - admin/new.php
  - admin/permanent-delete.php
  - admin/publication.php
  - admin/publish-screen.php
  - admin/show-list.php
  - admin/show-selection.php
  - admin/shows.php
  - admin/tour-conversion.php
  - css/gigpress-admin.css
  - docs/public-template-adoption.md
  - docs/releasing.md
  - gigpress.php
  - lib/publication.php
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/administration-list.php
  - tests/compat/announcements.cjs
  - tests/compat/announcements.php
  - tests/compat/browser-bootstrap.php
  - tests/compat/fixtures/announcements.php
  - tests/compat/fixtures/upgrade-preservation/1.0.php
  - tests/compat/fixtures/upgrade-preservation/1.1.php
  - tests/compat/fixtures/upgrade-preservation/1.2.php
  - tests/compat/fixtures/upgrade-preservation/1.3.php
  - tests/compat/fixtures/upgrade-preservation/1.4.php
  - tests/compat/fixtures/upgrade-preservation/1.5.php
  - tests/compat/fixtures/upgrade-preservation/1.6.php
  - tests/compat/hardening-permanent-delete.php
  - tests/compat/hardening-uninstall.php
  - tests/compat/probe.php
  - tests/compat/public-migrated.php
  - tests/compat/run.sh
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

# Phase 31 implementation review

The review covers the runtime, migrations, tests, release checks and user documentation changed between `84ea3e4` and `52b94b7`. The [four decisions](31-CONTEXT.md), [validation results](31-VALIDATION.md) and [installed candidate](31-ZIP-ACCEPTANCE.md) define the scope.

## Main paths

- **Choice and authority.** The Shows handler validates the checked IDs against the page and the saved selection. [Announcement actions](../../../../admin/announcements.php) use a separate nonce and command. A publisher can open an existing group on the same site. Each new confirmation is specific to its owner. A form cannot supply replacement rows, a publication state or a different deadline at confirmation.
- **Wall time.** [The clock resolver](../../../../admin/announcement-time.php) tries the offsets around the requested date and round-trips each candidate. A gap yields no candidates. An overlap requires the choice of a valid UTC second. The record saves the chosen local representation and offset alongside that second. Later requests do not reinterpret a saved instant through the current site zone.
- **Consistency.** [The write path](../../../../admin/announcement-store.php) checks current and proposed clocks, selected shows, related entries, destination and capability. The original timing decision, projected show columns, consumed review and verified result are changed together in one InnoDB transaction under the site lock. An unexpected row or changed venue stops the operation. The final check covers a deadline that arrives after row updates. Cancellation rotates the revision and clears the deadline. The revision prevents an earlier review or Undo from matching the same show after a round trip through Scheduled.
- **Visibility.** [One predicate](../../../../lib/publication.php) applies before filtering, aggregation, sorting and pagination, including the capped past selection and directory subqueries. The origin compares the stored deadline to the request second. It needs no per-row option lookup, scheduled publishing worker or write on a visitor request. The management label, edit permission and CSV exclusion counts use the same boundary. A released row may still have the literal storage state `scheduled`.
- **Data lifecycle.** A copy has its own identity, no announcement and no post. Shared record changes, tour conversion, Trash, immediate publication, bulk changes and Undo are restricted while a show is pending. Permanent removal forgets private review material and the retired ID list for a released group. The public state of surviving dates is independent of that list. Uninstall retains records by default and handles owned keys in the explicit erasure path.

## Issues resolved during verification

| Observation | Correction | Evidence |
| --- | --- | --- |
| An older country code could trigger a warning while rendering a show. | Preserve an unknown country as a label and use the native choice for new fixture venues. | `announcement_legacy_country` |
| A venue comparison could read as a change to every date. | Identify the target and put it first, with a separate total for the group. | [Keyboard and mobile check](../../../../tests/compat/announcements.cjs) |
| The initial simulated clock did not advance under the HTTP process. | Give the HTTP fixture a separate page marker. Require at least two pages, a stable pre-deadline validator and an immediate fresh response. | Both installed visitor jobs |
| An extra row with the same revision could be left out of a group change. | Compare the total membership as well as each expected row. | `announcement_unexpected_member` |
| Permanently removing a released show could leave its ID in an obsolete group. | Retire the verified group in the same transaction. Keep the survivor public and restore the record on rollback. | `announcement_purge_membership` and `announcement_purge_rollback` |

## Result

No open findings in the reviewed scope. The [security verification](31-SECURITY.md) records the six plan threats. The [handoff](31-HANDOFF.md) separates the remaining milestone qualification from this implementation.
