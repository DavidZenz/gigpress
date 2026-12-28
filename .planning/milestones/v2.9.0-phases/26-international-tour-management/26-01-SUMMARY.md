---
phase: 26-international-tour-management
plan: "01"
subsystem: admin
tags: [wordpress, shows, timezones]
provides: ["Resolve and save each scheduled performance in its own timezone"]
key-files:
  modified: [admin/tour-time.php, admin/schedule.php, admin/schedule-dates.php, admin/schedule-screen.php, admin/schedule-save.php, tests/compat/multiple-date-scheduling.php, tests/compat/international-tours.php]
requirements-completed: [DATE-06]
completed: 2026-12-27
---

# Phase 26 plan 01 · Resolve and save each scheduled performance in its own timezone

[Multiple dates](../../../../admin/schedule-dates.php) resolves the venue default from the batched lookup and keeps an explicit override with the occurrence. The editor and review show the effective choice, actual offsets and UTC boundaries. Confirmation repeats the check and verifies the entire insert. Reports retain the local facts for history and guarded retry. Older private reviews retain their site interpretation.

The WordPress 7.1.5 / PHP 8.3 entry-create case failed the new venue transition assertion on the previous implementation. After the change all 145 assertions passed, including nine new checks for the two DST calendars, a repeated end clock, zone validation, overrides, site and venue changes, rollback and exact retry. Existing 100-date, duplicate-slot and privacy checks also passed.

Tests `afd7fb8` · implementation `db8c2a2`.

## Deviations from plan

None.

## Self-Check: PASSED
