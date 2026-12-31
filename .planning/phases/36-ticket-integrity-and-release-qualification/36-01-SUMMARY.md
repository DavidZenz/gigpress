---
phase: 36-ticket-integrity-and-release-qualification
plan: "01"
subsystem: tickets
tags: [wordpress, sales, qualification]
provides: ["Prepare thirty independently identifiable sales"]
key-files:
  modified: [tests/compat/fixtures/announcements.php, tests/compat/fixtures/publication-tour.php, tests/compat/publication-tour.cjs, tests/compat/ticket-tour.cjs]
requirements-completed: [TOUR-03]
completed: 2026-12-31
---

# Phase 36 plan 01 · Prepare thirty independently identifiable sales

The organizer imported 30 two-day performances. The publisher previewed timezone changes and saved separate destinations for each draft. Compared all saved contacts and UTC instants to fixed Vienna, London and New York offsets. Verified the site timezone change did not move local performances.

Commits `41c08ab`. See [validation](36-VALIDATION.md) and [installed results](36-RESULTS.json).
