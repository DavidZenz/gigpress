---
phase: 24-rescheduling-and-calendar-continuity
plan: "02"
subsystem: administration
tags: [wordpress, shows, rescheduling, calendar]
provides: ["Confirm linked moves together and protect Undo"]
key-files:
  modified: [admin/bulk-apply.php, admin/bulk-edit.php, admin/bulk-screen.php, admin/bulk-store.php, admin/reschedule-apply.php, admin/reschedule-dates.php, admin/reschedule-screen.php, admin/reschedule.php, admin/shows.php, tests/compat/administration-list.php, tests/compat/hardening-permanent-delete.php, tests/compat/hardening-uninstall.php, tests/compat/rescheduling.php]
requirements-completed: [MOVE-01, MOVE-02]
completed: 2026-12-26
---

# Phase 24 plan 02 · Confirm linked moves together and protect Undo

[Confirmation and Undo](../../../../admin/reschedule-apply.php) check whole-row fingerprints, timezone, dependencies and occupants under the site lock. Every linked group has its own savepoint. Both directions verify the complete persisted rows. The [private history](../../../../admin/bulk-store.php) remains usable independently of the selection. Existing calendar identities and newly created shows' original identifiers are preserved before writes.

The [tests](../../../../tests/compat/rescheduling.php) first caught the absent confirmation and then a stale form URL after selection expiry. With the return state fixed, all 296 assertions passed on WordPress 7.0.9 with PHP 8.6 and 7.1.5 with PHP 8.3. The 301-show move and restore, simultaneous conflicts, failed group write, failed report, read failure and failed Undo checks all passed. All 323 hardening assertions on 7.1.5 passed, including retention, permanent removal and opt-in cleanup.

## Deviations from plan

Calendar initialization now runs through a preparation callback before the transaction. This keeps cached identities out of rollbacks. The identity still describes the unchanged show if the move fails.

## Self-Check: PASSED
