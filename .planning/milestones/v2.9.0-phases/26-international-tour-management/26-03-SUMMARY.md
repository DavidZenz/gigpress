---
phase: 26-international-tour-management
plan: "03"
subsystem: admin
tags: [wordpress, shows, timezones]
provides: ["Move and undo calendar dates using the saved show zone"]
key-files:
  modified: [admin/reschedule-dates.php, admin/reschedule-screen.php, admin/reschedule-apply.php, admin/schedule-dates.php, tests/compat/international-tours.php, tests/compat/rescheduling.php]
requirements-completed: [MOVE-03, BULK-07]
completed: 2026-12-27
---

# Phase 26 plan 03 · Move and undo calendar dates using the saved show zone

[Reschedule](../../../../admin/reschedule-dates.php) moves the original dates by the same number of calendar days. It shows each effective boundary and repeats the checks under lock on confirm and Undo. Only the two dates are written. A stale dependency still blocks its entire group. Independent named shows are unaffected by site clock changes.

The new mixed-zone regression failed on the site-only validator. All 329 list-bulk assertions then passed on WordPress 7.1.5 / PHP 8.3, with zero warnings or plugin errors. The seven new move checks exercise both New York and Vienna weekends, Lord Howe, a multi-day end, midnight, exact seconds, unspecified time, full row equality, linked groups, site changes and a later timezone edit. The original 301-show linked move and restore also passed.

Tests `c0c1ef8` · implementation `b86feb8`.

## Deviations from plan

The existing dispatcher already carries the saved rows. Removed the last site-only helper from the scheduler after replacing its sole remaining consumer.

## Self-Check: PASSED
