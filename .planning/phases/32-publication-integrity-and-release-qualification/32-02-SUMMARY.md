---
phase: 32-publication-integrity-and-release-qualification
plan: "02"
subsystem: publication qualification
tags: [wordpress, compatibility, calendars]
provides: ["Prove anonymous publication at the exact second"]
key-files:
  modified: [tests/compat/announcement-browser.cjs, tests/compat/fixtures/publication-tour.php, tests/compat/publication-origin.cjs, tests/compat/publication-tour.cjs, tests/compat/tour-calendars.cjs, tests/compat/tour-reference.cjs]
requirements-completed: [PUB-12]
completed: 2026-12-30
---

# Phase 32 plan 02 · Prove anonymous publication at the exact second

The observer checks HTML, theme rows, sidebar clocks, visitor options, filtered IDs, JSON-LD events, RSS, individual downloads and each of the four calendar feeds. A private edit keeps response bodies and validators intact. A multi-page read begun one second early stays private, then the first new request with the old tag returns every newly public date.

Implementation commits — `ea7cdcb`, `a683a0e`.

## Verification

The eight stages through the later read passed on a fresh WordPress 7.1.5 site with WP-Cron disabled. GET and HEAD revalidation, private control exclusion, metadata, 105 equal page keys and the two-entry history cap passed. All 30 private downloads were empty before publication and matched public identities at the cutoff. The signed-out context ended each stage with no cookies.

## Deviations from plan

The common calendar reader now accepts a well-formed calendar with zero events and verifies both opening and closing event counts. JSON-LD uses the tour as the event name and the artist as the performer. These are verified independently.

## Self-check

PASSED · PUB-12, TOUR-02, FEED-13 · [Plan](32-02-PLAN.md)
