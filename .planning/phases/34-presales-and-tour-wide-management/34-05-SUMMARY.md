---
phase: 34-presales-and-tour-wide-management
plan: "05"
subsystem: tickets
tags: [wordpress, presales, tours]
provides: ["Installed regression coverage"]
key-files:
  modified: [tests/compat/bulk-editing.php, tests/compat/fixtures/announcements.php, tests/compat/fixtures/presales.php, tests/compat/presales.cjs, tools/release/matrix.py, tools/release/test_release.py]
requirements-completed: [SALE-05, SALE-06, BULK-09, BULK-10, BULK-11, BULK-12]
completed: 2026-12-31
---

# Phase 34 plan 05 · Installed regression coverage

Added two public dates with distinct destinations and a tour selection spanning pages and venue timezones. The fixture simulates an intervening edit, a new performance and one failed write. The browser verifies the same transitions with and without scripts. Both visitor runs now require explicit presale evidence. Missing or altered evidence invalidates the report.

Implementation in `03eb4f1`. See [validation](34-VALIDATION.md) and [installed results](34-RESULTS.json).
