---
phase: 33-ticket-availability-foundations
plan: "03"
subsystem: tickets
tags: [wordpress, sales, shows]
provides: ["Edit one show safely"]
key-files:
  modified: [admin/entry-publication.php, admin/handlers.php, admin/new.php, admin/sale-fields.php, admin/sale-time.php, admin/timezones.php, css/gigpress-admin.css, lib/publication.php, scripts/gigpress-admin.js]
requirements-completed: [SALE-01, SALE-03, ZONE-07]
completed: 2026-12-30
---

# Phase 33 plan 03 · Edit one show safely

Added opening and closing minutes, a timezone override and a preview to the existing show editor. The server resolves both endpoints and verifies the preview against the submitted performance and ticket times. The editor uses the saved show, the current user’s publication rights and a one-use form. The browser test exercises the same save path with and without scripts.

Implementation in `cff1a9c`. See [validation](33-VALIDATION.md) and [installed results](33-RESULTS.json).
