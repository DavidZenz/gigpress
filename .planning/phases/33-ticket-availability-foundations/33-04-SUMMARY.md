---
phase: 33-ticket-availability-foundations
plan: "04"
subsystem: tickets
tags: [wordpress, sales, shows]
provides: ["Preserve timing through changes"]
key-files:
  modified: [admin/announcement-screen.php, admin/bulk-publish.php, admin/entry-publication.php, admin/new.php, admin/reschedule-dates.php, admin/reschedule-screen.php, admin/sale-time.php, lib/sale.php]
requirements-completed: [SALE-04]
completed: 2026-12-30
---

# Phase 33 plan 04 · Preserve timing through changes

Bound the copy form to its timed or untimed origin. Timed copies start without the destination and restriction. Keeping them requires a selection and a valid time. The performance and announcement review screens show timing conflicts without recalculating the original instants. Damaged stored schedules require a replacement before the editor can save.

Implementation in `ade0e99`. See [validation](33-VALIDATION.md) and [installed results](33-RESULTS.json).
