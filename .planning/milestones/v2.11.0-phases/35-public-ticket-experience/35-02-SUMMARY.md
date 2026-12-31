---
phase: 35-public-ticket-experience
plan: "02"
subsystem: tickets
tags: [wordpress, sales, visitors]
provides: ["Local time and live availability"]
key-files:
  modified: [css/gigpress.css, gigpress.php, output/gigpress_shows.php, scripts/gigpress.js, templates/sidebar-list.php, lib/sale.php, tests/compat/fixtures/public-tickets.php, tests/compat/public-tickets.cjs]
requirements-completed: [VISIT-05, PUB-13]
completed: 2026-12-31
---

# Phase 35 plan 02 · Local time and live availability

Added keyboard-operated local time and batched checks on open pages. The sale zone stays visible. Focus follows an updated action and a failed refresh replaces an expired destination with a manual refresh. Matched site-day rollover and named-zone expiry.

Implementation in `e6f5f12` and `065d068`. See [validation](35-VALIDATION.md) and [installed results](35-RESULTS.json).
