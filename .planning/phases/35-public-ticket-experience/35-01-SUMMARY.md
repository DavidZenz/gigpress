---
phase: 35-public-ticket-experience
plan: "01"
subsystem: tickets
tags: [wordpress, sales, visitors]
provides: ["Public sale labels and destinations"]
key-files:
  modified: [gigpress.php, lib/sale.php, output/gigpress_shows.php, templates/related.php, templates/shows-list.php]
requirements-completed: [VISIT-04, PUB-13, PUB-14]
completed: 2026-12-31
---

# Phase 35 plan 01 · Public sale labels and destinations

Unified the notice, opening and closing clocks, and action displayed for timed shows. Untimed upcoming active shows retain configured actions. Sold-out, cancelled and expired contacts are removed before public formatting. Price remains separate.

Implementation in `c2e3a25`. See [validation](35-VALIDATION.md) and [installed results](35-RESULTS.json).
