---
phase: 24-rescheduling-and-calendar-continuity
reviewed: "2026-12-26"
depth: standard
files_reviewed: 31
files_reviewed_list:
  - README.md
  - admin/bulk-apply.php
  - admin/bulk-edit.php
  - admin/bulk-screen.php
  - admin/bulk-store.php
  - admin/db.php
  - admin/reschedule-apply.php
  - admin/reschedule-dates.php
  - admin/reschedule-screen.php
  - admin/reschedule.php
  - admin/show-selection.php
  - admin/shows.php
  - css/gigpress-admin.css
  - docs/releasing.md
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/PUBLIC-BROWSER.md
  - tests/compat/administration-list.php
  - tests/compat/browser-bootstrap.php
  - tests/compat/hardening-permanent-delete.php
  - tests/compat/hardening-uninstall.php
  - tests/compat/multiple-date-scheduling.cjs
  - tests/compat/rescheduling.cjs
  - tests/compat/rescheduling.php
  - tests/compat/run.sh
  - tests/compat/tour-calendars.cjs
  - tests/compat/tour-client.py
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/preferences.php
  - tools/release/candidate.py
  - tools/release/matrix.py
  - tools/release/test_release.py
status: clean
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
---

# Phase 24 implementation review

Reviewed the changes since the [Phase 23 handoff](24-HANDOFF.md) at `491d2bc` through the qualified source at `7f57a6d`. The repository map predates the shared administration screens. This review used the live source, the installed package and the [executable checks](24-VALIDATION.md).

## Selection and dates

[Shows](../../../../admin/show-selection.php) checks the active page and selection revision under the existing site lock. The [command handler](../../../../admin/bulk-edit.php) verifies one signed action. Only a draft accepts an interval for preview. Confirm and Undo take their dates and exact IDs from the saved review or result.

The [date calculation](../../../../admin/reschedule-dates.php) shifts both inclusive endpoints by calendar days. Site-local validation catches missing and repeated clock times at either endpoint. The slot key contains artist, venue, date and the stored time down to the second. It distinguishes midnight from the unspecified-time sentinel. An iterative traversal connects occupied slots before classifying a group. A new conflict can reduce the ready set. It cannot add to it.

## Writes and recovery

[Confirmation and Undo](../../../../admin/reschedule-apply.php) prime calendar identities before the first date change, recheck fingerprints under row locks and write only the two date columns. A savepoint protects each connected group. Readback compares the complete saved rows. Failure to verify a rollback aborts the [whole transaction](../../../../admin/bulk-apply.php), including the confirmation claim and results. The [private store](../../../../admin/bulk-store.php) keeps Undo available independently of a list selection. Removing one group member prevents a later partial restore.

## Corrections verified during review

- A move to the last day of year 9999 could put an exclusive all-day end or a UTC timestamp in year 10000. The existing feed serializer would omit that property. The new range check rejects those proposals and accepts representable events on the same day. The added WordPress check failed before the fix and passed afterward.
- A blocked preview asked the administrator to confirm, and a restored row still said “Moved”. The [screen](../../../../admin/reschedule-screen.php) now explains an entirely blocked selection and labels the restored dates. An earlier match is described in the past tense, since the occupying show may have moved. Invalid values point to their own error and history buttons identify the operation they open.
- If a table lacked rollback support, the move showed a message about editing other fields. The new message names rescheduling and the InnoDB requirement. Simulated MyISAM responses left the review, calendar state and show rows unchanged. After the simulated condition cleared, the same review and Undo worked.
- The first public request can create the block theme’s default navigation post. The [browser test](../../../../tests/compat/rescheduling.cjs) initializes it before the baseline, then compares every post and every show, including controls and unrelated performances.

## Outcome

No unresolved review findings. The phase adds no database tables, public routes or linked recurrence. The existing InnoDB requirement and scheduled removal of expired private data still apply. The [installed results](24-ZIP-ACCEPTANCE.md) cover the final source.
