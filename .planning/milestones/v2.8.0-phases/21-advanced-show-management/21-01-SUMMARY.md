---
phase: 21-advanced-show-management
plan: "01"
subsystem: administration
tags: [wordpress, shows, selection]
provides: ["Search and filter live shows"]
affects: [22-bulk-editing]
key-files:
  modified: [admin/show-list.php, admin/shows.php, admin/listing-builder.php, admin/handlers.php, tests/compat/administration-list.php, tests/compat/show-management.php, tests/compat/hardening-admin-usability.php]
requirements-completed: [FIND-01, FIND-02, FIND-03]
completed: 2026-12-26
---

# Phase 21 plan 01 · Search and filter live shows

The [new filter cases](../../../../tests/compat/show-management.php) in 8b664dc showed 27 failures on the 2.7.1 implementation. Commit 9f434df added literal text and exact-number search, inclusive range overlap, status groups and canonical multi-ID choices. Full selections resolve before querying and the same predicate supplies counts and ordered pages.

The navigation cell passed on WordPress 7.0.9. On 7.1.5 the development fixture passed 343 navigation, 32 single and 173 bulk assertions with PHP 8.3.38. The original shows were restored after the transaction.

## Deviations from plan

Moved native name controls and the corresponding label checks forward from plan 03 so the filter flow was testable end to end. Plan 03 still covers progressive enhancement and layout.

## Self-Check: PASSED
