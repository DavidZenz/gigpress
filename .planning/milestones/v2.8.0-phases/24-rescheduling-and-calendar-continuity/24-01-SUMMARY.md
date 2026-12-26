---
phase: 24-rescheduling-and-calendar-continuity
plan: "01"
subsystem: administration
tags: [wordpress, shows, rescheduling, calendar]
provides: ["Review a calendar-day shift from Shows"]
key-files:
  modified: [admin/bulk-edit.php, admin/bulk-screen.php, admin/bulk-store.php, admin/db.php, admin/reschedule-dates.php, admin/reschedule-screen.php, admin/reschedule.php, admin/show-selection.php, admin/shows.php, css/gigpress-admin.css, tests/compat/administration-list.php, tests/compat/rescheduling.php]
requirements-completed: []
completed: 2026-12-26
---

# Phase 24 plan 01 · Review a calendar-day shift from Shows

The [Shows command](../../../../admin/show-selection.php) hands the exact checked IDs to a distinct private review. The [date checks](../../../../admin/reschedule-dates.php) preserve wall time and inclusive spans, connect matching slots and report external occupants. The [native form](../../../../admin/reschedule-screen.php) offers correction and cancellation without modifying performances.

The initial WordPress case failed on the missing move command. After implementation all 269 list-bulk assertions passed on WordPress 7.1.5 with PHP 8.3 and 7.0.9 with PHP 8.6. Both runs included the twelve new [preview checks](../../../../tests/compat/rescheduling.php).

## Deviations from plan

Shared bulk records now carry an operation channel. Completion of MOVE-01 and MOVE-02 awaits verified writes and Undo.

## Self-Check: PASSED
