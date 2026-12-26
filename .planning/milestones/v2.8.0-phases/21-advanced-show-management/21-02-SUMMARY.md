---
phase: 21-advanced-show-management
plan: "02"
subsystem: administration
tags: [wordpress, shows, selection]
provides: ["Keep an exact selection across pages"]
affects: [22-bulk-editing]
key-files:
  modified: [admin/show-selection.php, admin/show-list.php, admin/shows.php, admin/handlers.php, admin/db.php, gigpress.php, tests/compat/administration-list.php, tests/compat/show-management.php, tests/compat/hardening-uninstall.php]
requirements-completed: [SEL-01, SEL-02]
completed: 2026-12-26
---

# Phase 21 plan 02 · Keep an exact selection across pages

- `dd1b553` reproduced the missing selection behavior. `00effeb` added a private, site- and owner-bound transient with a two-hour lifetime. Each POST verifies the actual ordered page and selection revision under the existing data lock.
- `9817003` connected the form to native navigation, review, clear, filter confirmation and the existing Trash workflow. Sorting and paging merge the visible checkboxes only. Cancel preserves the checks. Confirmed Trash removes processed checks and keeps each row’s previous status available to Undo.
- Isolated WordPress 7.1.5 / PHP 8.3 navigation and bulk cells passed. A second run on the browser fixture passed 353 navigation, 32 single and 168 bulk assertions. It covered a 301-show selection, row-only cancellation, rejection of a partial confirmation, two unselected neighbors and mixed-status Undo. No show changed on review, cancellation or failed confirmation.

## Deviations from plan

Selections can now exceed the maximum page size. Large Trash confirmations submit one ordered ID field to avoid PHP field truncation. For a large batch or long URL, a short POST form carries Undo through the existing owner and per-show token checks.

## Self-Check: PASSED
