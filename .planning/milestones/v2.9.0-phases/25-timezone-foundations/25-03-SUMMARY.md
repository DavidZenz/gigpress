---
phase: 25-timezone-foundations
plan: "03"
subsystem: administration
tags: [wordpress, shows, timezones]
provides: ["Save venue defaults and preview show timezones"]
key-files:
  modified: [admin/handlers.php, admin/venues.php, admin/new.php, admin/timezones.php, gigpress.php, scripts/gigpress-admin.js, css/gigpress-admin.css, tests/compat/administration-entry.php, tests/compat/administration-timezones.php, admin/schedule-dates.php]
requirements-completed: [ZONE-01, ZONE-02, ZONE-03, ZONE-04, ZONE-05]
completed: 2026-12-27
---

# Phase 25 plan 03 · Save venue defaults and preview show timezones

The venue and inline forms share a named timezone selector. The show editor starts from the venue for new entries and reads the saved choice on Edit and Copy. [The clock validator](../../../../admin/timezones.php) checks each endpoint before any related creation. The native Preview time button and authenticated live updates use the same calculation. A changed named result requires a fresh review under the mutation lock. A new timed post gets both its site date and UTC date. Editing the show leaves existing posts alone.

The initial failing test at `9f3b450` exposed a write during preview. After `110139d`, all eight administration cases passed on WordPress 7.1.5 / PHP 8.3 (1,672 checks). The 136 entry-create assertions also passed on WordPress 7.0.9 / PHP 8.6. Coverage includes an interrupted final insert and reuse of the venue and post on retry, denied permissions and nonce, stale clocks, independent defaults, exact seconds and both DST boundaries. After `aea6f9b` the keyboard and browser workflow passed with scripts disabled and enabled on 7.1.5.

## Deviations from plan

The multi-date scheduler used a placeholder clock while validating shared fields. Applying stricter date checks to the placeholder misplaced its overflow error. Extracted shared metadata validation so scheduling keeps its own date and time checks. The browser also measured a 483-pixel form on a 320-pixel screen. Narrow controls now fit and the venue list scrolls within its own labeled region.

## Self-Check: PASSED
