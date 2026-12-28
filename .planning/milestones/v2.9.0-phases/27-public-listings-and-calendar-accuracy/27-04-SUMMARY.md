---
phase: 27-public-listings-and-calendar-accuracy
plan: "04"
subsystem: subscriptions
tags: [wordpress, shows, timezones]
provides: ["Verify existing subscriptions across tour edits and tied calendar pages"]
key-files:
  modified: [tests/compat/hardening-calendar-identities.php, tests/compat/public-zone-revisions.php, tests/compat/international-tours.cjs, tests/compat/tour-calendars.cjs]
requirements-completed: [FEED-11, PUB-09]
completed: 2026-12-27
---

# Phase 27 plan 04 · Verify existing subscriptions across tour edits and tied calendar pages

[Subscription checks](../../../../tests/compat/public-zone-revisions.php) at `c7d4d08` and `5807ca3` passed alongside the existing calendar identity tests on WordPress 7.1.5 with PHP 8.3. All 14 new assertions passed. Each route retained its original identity. Upcoming, all dates, filtered and UUID feeds agreed on the instant, revision and status after each edit. Equivalent July offsets and repeat reads had byte-identical bodies and unchanged validators.

The [international tour browser test](../../../../tests/compat/international-tours.cjs) observed the same London event on the filtered subscription after a real bulk timezone change, Undo, rescheduling and Undo, with scripting enabled and disabled. All four operations advanced the sequence once. A second fixture returned all 209 expected IDs exactly once across three pages including 205 ties, two eligible history rows and 16 cancellations. Neither an out-of-filter neighbor nor a deleted show consumed a slot.

## Deviations from plan

The existing revision and keyset code passed these checks without changes after plan 03. Reused the browser calendar reader for the reviewed writes. The HTTP test isolates additional route and cancellation transitions with direct fixture updates.

## Self-Check: PASSED
