---
phase: 27-public-listings-and-calendar-accuracy
plan: "01"
subsystem: publishing
tags: [wordpress, shows, timezones]
provides: ["Use the correct local day before counting and limiting public shows"]
key-files:
  modified: [gigpress.php, lib/public-day.php, lib/listing-selection.php, output/gigpress_sidebar.php, output/gigpress_related.php, tests/compat/hardening-time-calendar.php, tests/compat/public-days.php, output/gigpress_shows.php]
requirements-completed: [PUB-09]
completed: 2026-12-27
---

# Phase 27 plan 01 · Use the correct local day before counting and limiting public shows

The [public day helper](../../../../lib/public-day.php) groups the supported timezone names by date at one request instant, keeping the legacy empty choice. The [listing source](../../../../lib/listing-selection.php), sidebar and related views share the same day test. Sorting keeps the advertised order with show ID as the final tie breaker.

The [tests](../../../../tests/compat/public-days.php) reproduced expired rows taking limited slots at `7e290e7`. After `ff6ebf0`, the focused WordPress 7.1.5 / PHP 8.3 run passed the initial cases. WordPress 7.0.9 / PHP 8.6 also passed the extended set of 18 checks, including date-line membership, a visitor period, 11:00 UTC, midnight and the database expression across all 419 names.

## Deviations from plan

The initial fix removed the expired purchase link from HTML. A test still found its URL in JSON-LD. The structured offer guard originally considered in plan 03 was brought forward.

## Self-Check: PASSED
