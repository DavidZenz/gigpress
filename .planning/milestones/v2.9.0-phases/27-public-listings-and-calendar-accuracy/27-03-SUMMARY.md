---
phase: 27-public-listings-and-calendar-accuracy
plan: "03"
subsystem: publishing
tags: [wordpress, shows, timezones]
provides: ["Align calendars, RSS and structured data with the published performance"]
key-files:
  modified: [output/ical.php, output/feed.php, admin/calendar-builder.php, tests/compat/public-calendar-times.php, tests/compat/hardening-time-calendar.php, tests/compat/public-feeds.php]
requirements-completed: [FEED-10, FEED-12, PUB-10, PUB-09]
completed: 2026-12-27
---

# Phase 27 plan 03 · Align calendars, RSS and structured data with the published performance

[Public calendar checks](../../../../tests/compat/public-calendar-times.php) at `71d1e89` exposed nine mismatches in feed membership, calendar previews and RSS. At `e027c96` the feeds apply the public day before limiting rows, including the inner history ranking and outer membership. RSS shares the public status, time and calendar actions.

All 30 new HTTP, sample and serialization checks passed on WordPress 7.1.5 with PHP 8.3. Vienna, London and New York at 20:00 produced 18:00Z, 19:00Z and midnight UTC the next day. The March span kept seconds across a 23-hour interval. July 19–20 ended on July 21 in date-only calendar files. Public publishing and the separate query evidence case passed. Administration workflows passed on WordPress 7.0.9 with PHP 8.6.

## Deviations from plan

The existing event boundary conversion already produced the right values. The previous plan applied the structured offer guard. The separate query evidence case now explains the same history predicate as the real feed.

## Self-Check: PASSED
