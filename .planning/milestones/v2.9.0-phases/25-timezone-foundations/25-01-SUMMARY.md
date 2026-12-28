---
phase: 25-timezone-foundations
plan: "01"
subsystem: calendar
tags: [wordpress, shows, timezones]
provides: ["Resolve and validate local performance times"]
key-files:
  modified: [lib/event-time.php, admin/schedule-dates.php, gigpress.php, tests/compat/hardening-time-calendar.php, tests/compat/timezones.php]
requirements-completed: []
completed: 2026-12-27
---

# Phase 25 plan 01 · Resolve and validate local performance times

The [shared resolver](../../../../lib/event-time.php) uses a named show choice when provided and WordPress site time otherwise. It preserves seconds, real midnight and untimed dates. Proposal validation detects missing and repeated clocks without changing historical reads. [Scheduling](../../../../admin/schedule-dates.php) now uses the same transition check. RSS uses the effective zone even when it needs a date anchor.

The [new assertions](../../../../tests/compat/timezones.php) reproduced ten failures on the original reader at `e978b88`. After `f6f1313` the time-calendar case passed all 76 checks on WordPress 7.1.5 / PHP 8.3 and list-bulk passed 304 on WordPress 7.0.9 / PHP 8.6. Checks include Lord Howe, Vienna in 2040, the July three-city sample and site offset +05:45. Editor integration remains in plan 03.

## Deviations from plan

None.

## Self-Check: PASSED
