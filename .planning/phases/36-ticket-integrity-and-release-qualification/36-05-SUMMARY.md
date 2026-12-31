---
phase: 36-ticket-integrity-and-release-qualification
plan: "05"
subsystem: tickets
tags: [wordpress, sales, qualification]
provides: ["Require complete evidence"]
key-files:
  modified: [tools/release/matrix.py, tools/release/test_release.py, tools/release/candidate.py]
requirements-completed: [REL-15, TOUR-03, FEED-15, PUB-15, UPD-13]
completed: 2026-12-31
---

# Phase 36 plan 05 · Require complete evidence

Added a separately defined UTC schedule with exact counts. Required strict typed equality for the complete ticket history, runtime and asset identifiers, plus repeated upgrade evidence. Exercised stale identities, invalid types, missing rows, reordered stages and altered counts. All 55 release tests passed.

Commits `79b0092`. See [validation](36-VALIDATION.md) and [installed results](36-RESULTS.json).
