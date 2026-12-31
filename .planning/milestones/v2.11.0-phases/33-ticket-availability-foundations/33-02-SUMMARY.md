---
phase: 33-ticket-availability-foundations
plan: "02"
subsystem: tickets
tags: [wordpress, sales, shows]
provides: ["Protect ticket data on read"]
key-files:
  modified: [admin/csv-export.php, admin/import-export.php, gigpress.php, output/feed.php, output/gigpress_related.php, output/gigpress_shows.php, output/gigpress_sidebar.php]
requirements-completed: [SALE-02]
completed: 2026-12-30
---

# Phase 33 plan 02 · Protect ticket data on read

Centralized eligibility on the request clock. Public templates receive a copy of the row with protected contacts removed when necessary. The formatter applies the same check before building plain values, offers, RSS and calendar details. Both CSV selections always omit timed contacts because they cannot carry the restriction.

Implementation in `062a9b8`. See [validation](33-VALIDATION.md) and [installed results](33-RESULTS.json).
