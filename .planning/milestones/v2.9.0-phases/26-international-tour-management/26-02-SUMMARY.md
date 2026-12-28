---
phase: 26-international-tour-management
plan: "02"
subsystem: admin
tags: [wordpress, shows, timezones]
provides: ["Review bulk timezone and venue changes and restore the original choices"]
key-files:
  modified: [admin/bulk-fields.php, admin/bulk-screen.php, admin/bulk-apply.php, admin/bulk-edit.php, tests/compat/administration-list.php, tests/compat/international-tours.php, tests/compat/bulk-editing.php, tests/compat/bulk-editing.cjs]
requirements-completed: [BULK-06, BULK-07]
completed: 2026-12-27
---

# Phase 26 plan 02 · Review bulk timezone and venue changes and restore the original choices

[Bulk edit](../../../../admin/bulk-fields.php) keeps each show’s zone unless an operator explicitly selects another choice. It resolves the proposed destination on each row and compares the effective local boundaries on review, confirmation, failed-write retry and Undo. A changed destination, changed clock or intervening edit cannot silently replace a saved value. Unrelated patches still preserve legacy clocks.

All 12 new bulk timezone assertions passed in the WordPress 7.1.5 / PHP 8.3 list-bulk case. Checks covered a stale site setting, site and named choices, destination changes, separate defaults, a skipped end clock, later edits, isolated retry and Undo. The only failure in the combined run was the new Phase 26-03 move regression before that change.

Tests `2013b18` and `b7c85fa` · implementation `99aa60a`.

## Deviations from plan

Updated both existing bulk fixtures to assert seven controls. The mixed-venue test clears its filter by omitting the venue ID.

## Self-Check: PASSED
