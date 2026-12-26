---
phase: 24-rescheduling-and-calendar-continuity
plan: "03"
subsystem: publishing
tags: [wordpress, shows, rescheduling, calendar]
provides: ["Verify six tour changes and existing subscriptions"]
key-files:
  modified: [admin/reschedule-screen.php, tests/compat/ADMIN-BROWSER.md, tests/compat/PUBLIC-BROWSER.md, tests/compat/browser-bootstrap.php, tests/compat/multiple-date-scheduling.cjs, tests/compat/rescheduling.cjs, tests/compat/run.sh, tests/compat/tour-calendars.cjs, tests/compat/tour-client.py]
requirements-completed: [PUB-07, FEED-09]
completed: 2026-12-26
---

# Phase 24 plan 03 · Verify six tour changes and existing subscriptions

- Exercised cross-page review, conflicts, correction, cancellation, confirmation and Undo by keyboard. Reviewed seven screens with scripts off and on across thirteen widths (182 layout checks per site) and fourteen axe checks with scripts enabled.
- On WordPress 7.1.5 and 7.0.9 with PHP 8.3, both original published pages still matched the exact database IDs and statuses. The final state moved three shows by ten local days, cancelled one and marked two sold out. Six controls and all unrelated records were unchanged.
- Checked upcoming, all-date, stable and artist-filtered subscriptions twice per stage. Original UIDs persisted, with three revisions on the move, three on Undo and four on final confirmation including cancellation. The sold-out shows stayed confirmed. Verified dates, times and cancellation through a separate vdirsyncer and khal profile for each tour on 7.0.9. The installed ZIP repeats the checks in plan 04.

## Deviations from plan

UI review caught an unusable prompt on an entirely blocked selection and ambiguous restored dates. Corrected both and added assertions. The fixture visits the public front page before the database baseline so WordPress can initialize its navigation post without masking any later change. Calendar checks and the isolated client live in separate test helpers.

## Self-Check: PASSED
