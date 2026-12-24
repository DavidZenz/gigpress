---
phase: 17-multi-selection-show-listings
plan: "01"
subsystem: publishing
tags: [wordpress, listings, shortcodes]
provides: ["Complete selections and stable show ordering"]
affects: [18-show-listing-builder]
key-files:
  modified: [lib/listing-selection.php, lib/calendar-selection.php, output/ical.php, output/gigpress_shows.php, tests/compat/public-layout.php, tests/compat/public-listings.php]
requirements-completed: [PUB-03, PUB-04]
duration: 5 min
completed: 2026-12-24
---

# Phase 17 plan 01 · Complete selections and stable show ordering

Commits 59798d1 and 91735d2 implement D-01 and D-02. The listing uses the calendar parser, complete entity lookup and prepared membership predicates. The helper shares the same eligibility. A common template loop preserves scalar variables, artist order, per-artist limits, flat limits, labels and structured events. Show IDs break time ties.

Four of the five initial regression checks failed before implementation. All 24 layout-main checks passed on WordPress 7.1.5 and PHP 8.3.38 after the second change. The two selected artists contributed 25 of the fixture’s 26 shows. A mismatched venue and a mismatched tour reduced the combined result to 23. Limit two yielded three grouped rows and two flat rows. Plan 02 continues PUB-06 with subscriptions and template overrides.
