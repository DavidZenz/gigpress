---
phase: 22-bulk-editing
plan: "01"
subsystem: administration
tags: [wordpress, shows, bulk-editing]
provides: ["Review changes from the checked shows"]
affects: [23-multiple-date-scheduling, 24-rescheduling-and-calendar-continuity]
key-files:
  modified: [admin/show-selection.php, admin/handlers.php, admin/bulk-edit.php, admin/bulk-store.php, admin/bulk-screen.php, admin/shows.php, css/gigpress-admin.css, gigpress.php, tests/compat/administration-list.php, tests/compat/bulk-editing.php, admin/bulk-fields.php]
requirements-completed: []
completed: 2026-12-26
---

# Phase 22 plan 01 · Review changes from the checked shows

The new [WordPress bulk fixture](../../../../tests/compat/bulk-editing.php) first failed on checked IDs in f9c1dc7. Commit 45b6157 added the list command, private drafts, six choices, difference view, correction and cancellation. Commit bb413f6 tightened the field contract and checked stale, expired and malformed requests. Confirming and recording changes follows in plan 02.

The isolated list-bulk check passed 175 assertions after the first implementation. The combined eight-case administration run on WordPress 7.1.5 and PHP 8.3.38 then passed 1,434 checks including 205 in list-bulk. The fixture compares shows, artists, venues, tours, posts and settings. No plugin warnings or errors were reported.

## Deviations from plan

Separated the six fields and comparison helpers into [bulk-fields.php](../../../../admin/bulk-fields.php) so the command handler can concentrate on ownership and transitions. Keep BULK-01 and BULK-02 open until confirmation works.

## Self-Check: PASSED
