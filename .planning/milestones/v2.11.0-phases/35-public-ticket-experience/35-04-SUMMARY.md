---
phase: 35-public-ticket-experience
plan: "04"
subsystem: tickets
tags: [wordpress, sales, visitors]
provides: ["Restricted transfer feedback"]
key-files:
  modified: [admin/csv-export.php, admin/import-export.php]
requirements-completed: [CSV-17]
completed: 2026-12-31
---

# Phase 35 plan 04 · Restricted transfer feedback

The filtered preview uses a single conditional aggregate to count public shows losing one or more restricted contacts. Static and dynamic summaries share translated feedback. Existing file columns, import mappings and timezone loss confirmation remain in place.

Implementation in `5936f75`. See [validation](35-VALIDATION.md) and [installed results](35-RESULTS.json).
