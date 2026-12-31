---
phase: 34-presales-and-tour-wide-management
plan: "03"
subsystem: tickets
tags: [wordpress, presales, tours]
provides: ["Per-show review of tour sales"]
key-files:
  modified: [admin/announcement-change.php, admin/announcement-screen.php, admin/announcements.php, admin/bulk-edit.php, admin/bulk-fields.php, admin/bulk-sales.php, admin/bulk-screen.php, admin/bulk-store.php, css/gigpress-admin.css]
requirements-completed: [BULK-09, BULK-10]
completed: 2026-12-31
---

# Phase 34 plan 03 · Per-show review of tour sales

Added per-field Keep, Set and Clear choices for publishers. A shared zone produces simultaneous instants. Venue-local mode falls back to the performance zone when the venue has none. A retained endpoint keeps its UTC instant. The comparison includes each show's URLs, phone, local and UTC times and any validation conflicts. Pending dates use the existing announcement revision path.

Implementation in `d830491`. See [validation](34-VALIDATION.md) and [installed results](34-RESULTS.json).
