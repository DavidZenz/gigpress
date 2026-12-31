---
phase: 35-public-ticket-experience
plan: "05"
subsystem: tickets
tags: [wordpress, sales, visitors]
provides: ["Installed visitor and transfer checks"]
key-files:
  modified: [tests/compat/fixtures/announcements.php, tests/compat/fixtures/public-tickets.php, tests/compat/public-tickets.cjs, tools/release/matrix.py, tools/release/test_release.py, lib/sale.php]
requirements-completed: [VISIT-04, VISIT-05, PUB-13, PUB-14, FEED-14, CSV-17]
completed: 2026-12-31
---

# Phase 35 plan 05 · Installed visitor and transfer checks

Added an installed workflow to both visitor jobs and a rejection check for missing evidence. It compares two destination pairs, mobile and desktop actions, filtered raw data, old validators and three paths to persisted imported shows.

Implementation in `36a5de3` and `065d068`. See [validation](35-VALIDATION.md) and [installed results](35-RESULTS.json).
