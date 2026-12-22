---
phase: 09-filtered-all-dates-subscriptions
plan: "01"
subsystem: calendar
tags: [icalendar, subscriptions, wordpress]
requires: []
provides:
  - Filtered public subscriptions with per-selection history
  - Shared selector and label resolution
affects: [09-02, 10]
tech-stack:
  added: []
  patterns: [prepared equality filters, keyset pagination]
key-files:
  created: [lib/calendar-selection.php, tests/compat/public-filtered-calendar.php]
  modified: [gigpress.php, lib/feed-response.php, output/ical.php, tests/compat/public-feeds.php, tests/compat/hardening-feeds.php]
key-decisions:
  - "Use a separate gigpress-ical-filtered route. Preserve the existing all-dates and UUID feeds."
requirements-completed: [ICAL-01, ICAL-03, ICAL-04]
duration: 4 min
completed: 2026-12-21
---

# Phase 09 plan 01 — Filtered subscriptions

**The public calendar accepts all seven combinations and applies the history cap to matching shows.**

| Task | Commit | Result |
| --- | --- | --- |
| Serve the selection | d0334c2 | Shared ID validation, names, HTTP errors, membership and all-dates UIDs |
| Check behavior across requests | d34f8cc | Capped and unlimited tied pages, revisions, venue transfer, conditional requests, pretty permalinks and interrupted reads |

On unmodified 2.4.5, 22 new checks failed and all 38 original checks passed. The implementation then passed 61 checks. With the additional regressions, WordPress 7.1.5 and PHP 8.3.38 passed all 69 checks in `ical-all-contract` and 26 in `calendar-errors`. ICAL-05 also depends on the shortcode regression in plan 02.

## Deviations

None. The extra fixture runs inside the existing public case. No database or settings migration is needed.

## Self-Check: PASSED

Both commits and both new files are present. The next plan can reuse the same selection helpers.
