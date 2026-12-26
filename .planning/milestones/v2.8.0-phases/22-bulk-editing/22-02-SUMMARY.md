---
phase: 22-bulk-editing
plan: "02"
subsystem: administration
tags: [wordpress, shows, bulk-editing]
provides: ["Apply reviewed changes and isolate failures"]
affects: [23-multiple-date-scheduling, 24-rescheduling-and-calendar-continuity]
key-files:
  modified: [admin/bulk-edit.php, admin/bulk-store.php, admin/bulk-apply.php, admin/bulk-screen.php, admin/handlers.php, tests/compat/bulk-editing.php]
requirements-completed: [BULK-01, BULK-02, BULK-03, BULK-04]
completed: 2026-12-26
---

# Phase 22 plan 02 · Apply reviewed changes and isolate failures

The new mixed-result case in e2216b3 initially failed on the missing report. Commit 840fd89 added a [transactional write path](../../../../admin/bulk-apply.php) that locks the current records, checks the destination, reserves the inverse, verifies each change and commits the results together. Commit 687ea92 added a separate review of failed shows, including a one-use claim on its parent. A cancelled retry leaves its parent available.

The isolated administration bulk case passed 226 assertions. Tests forced a history reservation failure before the first write and a final report failure after three writes. Both rolled back. The mixed batch covered a modified show, missing show, trashed show, database error, no-op and verified success. The eight-case WordPress 7.1.5 run then passed 1,459 assertions including 230 in list-bulk. Repeated, foreign and parallel retry submissions did not repeat successful edits.

## Deviations from plan

Use the same InnoDB prerequisite as permanent removal, extended to the options and related tables. The command keeps calendar identity setup outside the transaction and checks that the original connection still owns the data lock.

## Self-Check: PASSED
