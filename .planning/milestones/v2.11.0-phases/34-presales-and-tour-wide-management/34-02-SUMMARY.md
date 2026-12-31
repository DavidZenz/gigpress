---
phase: 34-presales-and-tour-wide-management
plan: "02"
subsystem: tickets
tags: [wordpress, presales, tours]
provides: ["Single-show presale and private timeline"]
key-files:
  modified: [admin/entry-publication.php, admin/handlers.php, admin/new.php, admin/sale-fields.php, admin/sale-time.php, admin/timezones.php, css/gigpress-admin.css, scripts/gigpress-admin.js]
requirements-completed: [SALE-05, SALE-06]
completed: 2026-12-31
---

# Phase 34 plan 02 · Single-show presale and private timeline

Extended the show editor with a separate URL and opening and closing minutes in the sale timezone. A blank presale close follows the general opening on later edits. An earlier close permits a gap. The read-only preview runs after the entry ticket, permissions and nonce have been checked. Native disclosures let the organizer inspect each destination and local and UTC times without scripts.

Implementation in `e22dc21`. See [validation](34-VALIDATION.md) and [installed results](34-RESULTS.json).
