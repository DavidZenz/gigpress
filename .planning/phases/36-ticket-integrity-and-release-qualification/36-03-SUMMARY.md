---
phase: 36-ticket-integrity-and-release-qualification
plan: "03"
subsystem: tickets
tags: [wordpress, sales, qualification]
provides: ["Track subscriber continuity"]
key-files:
  modified: [tests/compat/publication-origin.cjs, tests/compat/publication-tour.cjs, tests/compat/ticket-origin.cjs]
requirements-completed: [FEED-15]
completed: 2026-12-31
---

# Phase 36 plan 03 · Track subscriber continuity

Used existing UIDs and ETags from the publication run. Compared the four calendars against the independent itinerary and stored revisions, including the public control. Checked 30 downloads at each stage per site. RSS and calendar requests checked fresh bodies, changed validators and empty conditional GET and HEAD responses.

Commits `4479920`, `035e7d5`. See [validation](36-VALIDATION.md) and [installed results](36-RESULTS.json).
