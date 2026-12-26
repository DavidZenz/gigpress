---
phase: 23-multiple-date-scheduling
plan: "02"
subsystem: administration
tags: [wordpress, shows, multiple-date-scheduling]
provides: ["Correct individual performances and identify duplicates"]
affects: [24-rescheduling-and-calendar-continuity]
key-files:
  modified: [admin/schedule.php, admin/schedule-dates.php, admin/schedule-screen.php, css/gigpress-admin.css, tests/compat/multiple-date-scheduling.php]
requirements-completed: [DATE-01, DATE-03]
completed: 2026-12-26
---

# Phase 23 plan 02 · Correct individual performances and identify duplicates

The editor preserves per-occurrence venue and time choices across sorting and valid date changes. An administrator can restore shared details for a single performance, correct the full schedule or cancel it. The [comparison](../../../../admin/schedule-dates.php) checks current records in one bounded query keyed like CSV. A duplicate in the input, a non-deleted match and an invalid time have separate explanations.

The repeat-date test failed before implementation. The [entry suite](../../../../tests/compat/multiple-date-scheduling.php) then passed all 49 assertions on WordPress 7.1.5 with PHP 8.3, including 40 scheduling checks. The eight-case administration run passed all 1,527 checks. It exercised same-day performances, changed venues, midnight and unspecified times, cancellation, correction after reordering, active, sold-out, cancelled and trashed matches, owner isolation, nonce validation and expiry.

## Deviations from plan

DATE-04 remains open for its confirmation-time race check in plan 03.

## Self-Check: PASSED
