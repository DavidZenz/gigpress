---
phase: 16-advanced-calendar-subscriptions
plan: "01"
subsystem: calendars
tags: [ical, wordpress]
provides: ["Canonical multi-selection calendars"]
affects: [milestone-audit]
key-files:
  modified: [lib/calendar-selection.php, gigpress.php, admin/calendar-builder.php, output/ical.php, tests/compat/public-filtered-calendar.php]
requirements-completed: [ICAL-07, ICAL-08]
duration: 3 min
completed: 2026-12-24
---

# Phase 16 plan 01 · Canonical multi-selection calendars

Commits 7135eec and aaff346 implement D-01 and D-02. Normalized ID lists feed ordered lookups and prepared predicates. The preview serializer moved forward from plan 02 so single-ID selections continue working between waves. All 87 public contract assertions passed on WordPress 7.1.5 and PHP 8.3, including exact membership, two populated tours, caps, tied pages, status changes, old links and invalid members. All eight local reproductions of the Phase 15 CI job also passed.
