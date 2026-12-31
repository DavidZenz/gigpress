---
phase: 36-ticket-integrity-and-release-qualification
plan: "02"
subsystem: tickets
tags: [wordpress, sales, qualification]
provides: ["Observe changing ticket availability"]
key-files:
  modified: [tests/compat/ticket-tour.cjs, tests/compat/tour-reference.cjs, tests/compat/ticket-origin.cjs, tests/compat/fixtures/publication-tour.php]
requirements-completed: [PUB-15, TOUR-03]
completed: 2026-12-31
---

# Phase 36 plan 02 · Observe changing ticket availability

Verified 22 stages on July 10 after publication. One presale opened early and another lost its link immediately when postponed. Moved, sold-out and cancelled performances were checked separately. Fourteen dates entered a gap and twelve stayed in presale. All 26 eligible dates entered general sale and lost their contacts at close. Checked each related date once with automatic insertion.

Commits `f94e201`, `4479920`, `035e7d5`. See [validation](36-VALIDATION.md) and [installed results](36-RESULTS.json).
