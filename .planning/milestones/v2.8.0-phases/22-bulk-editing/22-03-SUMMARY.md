---
phase: 22-bulk-editing
plan: "03"
subsystem: administration
tags: [wordpress, shows, bulk-editing]
provides: ["Restore verified changes from private history"]
affects: [23-multiple-date-scheduling, 24-rescheduling-and-calendar-continuity]
key-files:
  modified: [admin/bulk-edit.php, admin/bulk-apply.php, admin/bulk-store.php, admin/bulk-screen.php, admin/shows.php, admin/db.php, admin/permanent-delete.php, gigpress.php, tests/compat/bulk-editing.php, tests/compat/hardening-uninstall.php, admin/bulk-fields.php, tests/compat/administration-list.php, tests/compat/hardening-permanent-delete.php]
requirements-completed: [BULK-05]
completed: 2026-12-26
---

# Phase 22 plan 03 · Restore verified changes from private history

The first [recovery test](../../../../tests/compat/bulk-editing.php) in b98d41a exposed the missing history entry point. Commit c3debef added private, per-operation results, comparison of both the verified outcome and the proposed restoration, and a retry for failed restorations. Commit 558e692 added expiry and lifecycle coverage. A permanent purge removes the deleted show's saved details while retaining the other rows in the same operation.

WordPress 7.1.5 on PHP 8.3 passed all 1,476 administration checks, including 247 in list-bulk, plus 20 uninstall and 56 permanent deletion checks. The tests cover the end of the recovery window before cron runs, a failed Undo report, original nulls and clear operations, an unavailable original venue, changed notes, independent Trash status and a second operator.

## Deviations from plan

Added a dedicated permanent deletion regression alongside uninstall. Both use the existing hardening suite. The history link still works after a list selection expires.

## Self-Check: PASSED
