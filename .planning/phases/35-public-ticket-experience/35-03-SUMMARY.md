---
phase: 35-public-ticket-experience
plan: "03"
subsystem: tickets
tags: [wordpress, sales, visitors]
provides: ["Feed and calendar transitions"]
key-files:
  modified: [lib/calendar-state.php, output/feed.php, tests/compat/public-feeds.php]
requirements-completed: [FEED-14, PUB-14]
completed: 2026-12-31
---

# Phase 35 plan 03 · Feed and calendar transitions

Separated RSS notice text from the active purchase link and updated iCalendar descriptions with the current timed destination. Retained existing ETags derived from content, revision tracking and permanent identities. The cancellation fixture checks active and cancelled content separately.

Implementation in `ea04892`, `c15d43c` and `dce9b14`. See [validation](35-VALIDATION.md) and [installed results](35-RESULTS.json).
