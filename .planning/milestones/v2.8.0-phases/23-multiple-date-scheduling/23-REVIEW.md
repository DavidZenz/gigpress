---
phase: 23-multiple-date-scheduling
reviewed: "2026-12-26"
depth: standard
files_reviewed: 32
files_reviewed_list:
  - README.md
  - admin/bulk-apply.php
  - admin/bulk-edit.php
  - admin/bulk-fields.php
  - admin/bulk-store.php
  - admin/csv-preview.php
  - admin/csv.php
  - admin/db.php
  - admin/handlers.php
  - admin/listing-builder.php
  - admin/new.php
  - admin/permanent-delete.php
  - admin/schedule-dates.php
  - admin/schedule-save.php
  - admin/schedule-screen.php
  - admin/schedule.php
  - admin/show-list.php
  - css/gigpress-admin.css
  - docs/releasing.md
  - gigpress.php
  - lib/event-time.php
  - lib/mutation-lock.php
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/administration-entry.php
  - tests/compat/hardening-permanent-delete.php
  - tests/compat/hardening-uninstall.php
  - tests/compat/multiple-date-scheduling.cjs
  - tests/compat/multiple-date-scheduling.php
  - tests/compat/shows-block.cjs
  - tests/compat/visitor-filters.cjs
  - tools/release/matrix.py
  - tools/release/test_release.py
status: clean
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
---

# Phase 23 implementation review

Reviewed the changes from `99d29e6` through `3769115`, including the existing validators, mutation lock, selection of related records and installation tests. No unresolved issue was found in the reviewed scope.

## Entry and correction

[Add a show](../../../../admin/new.php) dispatches the opt-in workflow separately. The [date builder](../../../../admin/schedule-dates.php) validates existing choices with the single-show validator. It never calls the preparation path that creates new artists, venues, tours or posts. Calendar arithmetic counts whole dates. A timed start or inclusive end must have one unambiguous local interpretation. Midnight and an unspecified time remain distinct.

Each proposal has a date and occurrence number. The displayed row index applies only to a particular private review. Changing an occurrence recalculates its sort position and all conflicts, and invalidates the previous review. Editing shared fields keeps overrides for surviving occurrences. The preview names the values that will be written. The [browser checks](../../../../tests/compat/multiple-date-scheduling.cjs) cover entering, editing, cancelling and confirming a schedule with and without scripts.

## Confirmation and recovery

The [commands](../../../../admin/schedule.php) accept an action nonce scoped to site, command and token. The [store](../../../../admin/bulk-store.php) checks the current user, site, installation, channel, stage and deadline. Edit and scheduling records have separate namespaces. Confirmation takes its inputs only from the reviewed record.

The [insert path](../../../../admin/schedule-save.php) checks for late matches under the site lock. An unavailable destination or conflict cannot silently add to the reviewed ready set. Each accepted performance gets its own database ID. Savepoints isolate failed inserts. The entire claim and report are reversed when a durable outcome cannot be proven. The [shared transaction](../../../../admin/bulk-apply.php) requires transactional storage, checks lock ownership before commit and verifies the completed result. A retry can only claim the previous failures once.

## Corrections verified during review

- A matching performance could disappear between preview and confirmation. The new result omits the stale link and explains the earlier skip. The performance stays skipped.
- A tour could become unavailable while the administrator changed an individual time. The replacement draft now identifies the shared field for correction and retains the individual change.
- Completed results discard ticket and related-post details when no retry needs them. A claimed parent drops the same details in the retry transaction.
- On a narrow display the weekly label could detach from its radio control. A grid keeps the pair together. The [review screen](../../../../admin/schedule-screen.php) offers a keyboard jump past long lists and describes each Change control with its performance.
- Four browser jobs stopped before opening Chromium on the first rehearsal. The [block](../../../../tests/compat/shows-block.cjs) and [visitor](../../../../tests/compat/visitor-filters.cjs) tests now honor the same optional `CHROMIUM_PATH` as the other fixtures. Without it they use the Playwright default. A [regression test](../../../../tools/release/test_release.py) verifies the missing browser diagnostic omits the private executable path.

The first three findings were reproduced in four failing checks before correction. All four passed afterward. See the [validation record](23-VALIDATION.md) and [interface review](23-UI-REVIEW.md).

## Integration and limits

The release matrix runs scheduling after the count-sensitive visitor workflow on the same installed ZIP. No new public endpoint, table, schema migration or linked recurrence model was added. Scheduling shares the existing limit of 500 recent post candidates before checking edit permissions. Physical cleanup runs through WordPress scheduling. This review used current source and executable checks because the older repository map predates these workflows.
