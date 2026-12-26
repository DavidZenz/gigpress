---
phase: 23-multiple-date-scheduling
plan: "01"
subsystem: administration
tags: [wordpress, shows, multiple-date-scheduling]
provides: ["Review individual and weekly dates"]
affects: [24-rescheduling-and-calendar-continuity]
key-files:
  modified: [admin/new.php, admin/schedule.php, admin/schedule-dates.php, admin/schedule-screen.php, admin/bulk-store.php, admin/db.php, css/gigpress-admin.css, tests/compat/administration-entry.php, tests/compat/multiple-date-scheduling.php]
requirements-completed: [DATE-02]
completed: 2026-12-26
---

# Phase 23 plan 01 · Review individual and weekly dates

The new **Multiple dates** form opens from Add and validates shared settings without creating related records. Review and cancellation use the site lock and private schedule records. The weekly generator counts weekdays through an inclusive end, applies exclusions and stops at 101 remaining dates. Local clocks and inclusive end dates are checked separately.

The [entry test](../../../../tests/compat/multiple-date-scheduling.php) first failed at the missing entry link. With the new workflow, WordPress 7.1.5 and PHP 8.3 passed all 31 initial checks. The expanded case on WordPress 7.0.9 and PHP 8.6 passed 33 checks. It verified the 12 Fridays and exact 100 and 101 boundaries, both clock changes, invalid times, a leap day, rejected new entities and identical snapshots through cancellation.

## Deviations from plan

The shared private storage now accepts a distinct scheduling namespace. Existing edit keys remain unchanged. Other requirements wait for correction and confirmation.

## Self-Check: PASSED
