---
phase: 23-multiple-date-scheduling
plan: "03"
subsystem: administration
tags: [wordpress, shows, multiple-date-scheduling]
provides: ["Confirm independent shows and recover failures"]
affects: [24-rescheduling-and-calendar-continuity]
key-files:
  modified: [admin/schedule.php, admin/schedule-dates.php, admin/schedule-save.php, admin/schedule-screen.php, admin/bulk-apply.php, admin/bulk-store.php, admin/permanent-delete.php, admin/db.php, tests/compat/multiple-date-scheduling.php, tests/compat/hardening-uninstall.php, tests/compat/hardening-permanent-delete.php]
requirements-completed: [DATE-04, DATE-05]
completed: 2026-12-26
---

# Phase 23 plan 03 · Confirm independent shows and recover failures

The [save handler](../../../../admin/schedule-save.php) rechecks eligibility under the site lock. It commits independent shows and their private report together. Each insert uses a savepoint and a full column readback. A retry can claim only the failed dates from an unexpired result. Deleting a show removes its private details without losing other saved or failed dates.

The [tests](../../../../tests/compat/multiple-date-scheduling.php) first failed at the missing confirmation action and then at the missing result link. After both were implemented, all 86 entry checks passed, including 77 scheduling checks. WordPress 7.0.9 and PHP 8.6 passed 1565 assertions across eight administration cases. Permanent deletion passed 57 checks on this combination. Uninstall passed 22 checks on WordPress 7.1.5 with PHP 8.3.

Verified all twelve IDs, links, ticket and post columns, independent editing and Copy. Faults covered late matches, transaction support, lock contention, result reservation and finalization, readback, duplicate submissions and two retry reviews. The sibling, post and settings snapshots stayed intact.

## Deviations from plan

The shared transaction distinguishes the two private record namespaces. The existing permanent deletion hook already calls the storage cleanup routine, so scheduling cleanup lives there. The notes test now verifies WordPress's encoded ampersand and its decoded display value separately.

## Self-Check: PASSED
