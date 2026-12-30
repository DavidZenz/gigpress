---
phase: 33-ticket-availability-foundations
plan: "05"
subsystem: tickets
tags: [wordpress, sales, shows]
provides: ["Exercise the installed behavior"]
key-files:
  modified: [lib/sale.php, tests/compat/announcements.cjs, tests/compat/fixtures/announcements.php, tests/compat/fixtures/sales.php, tests/compat/sales.cjs, tools/release/matrix.py, tools/release/test_release.py]
requirements-completed: [SALE-01, SALE-02, SALE-03, SALE-04, ZONE-07, UPD-12]
completed: 2026-12-30
---

# Phase 33 plan 05 · Exercise the installed behavior

Extended the controlled-clock fixture and installed browser tests to cover exact seconds, both copy choices, sales across independent timezones, replay, revoked permission, date moves and removal. The announcement test checks the closing warning before postponement and compares every saved row. The release checker requires explicit sale evidence for both visitor runs.

Implementation in `9e7d322`. See [validation](33-VALIDATION.md) and [installed results](33-RESULTS.json).
