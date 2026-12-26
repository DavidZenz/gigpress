---
phase: 24-rescheduling-and-calendar-continuity
plan: "04"
subsystem: release
tags: [wordpress, shows, rescheduling, calendar]
provides: ["Qualify the installed ZIP and upgrade paths"]
key-files:
  modified: [README.md, admin/bulk-apply.php, admin/bulk-screen.php, admin/reschedule-dates.php, admin/reschedule-screen.php, admin/reschedule.php, docs/releasing.md, tests/compat/ADMIN-BROWSER.md, tests/compat/PUBLIC-BROWSER.md, tests/compat/browser-bootstrap.php, tests/compat/multiple-date-scheduling.cjs, tests/compat/rescheduling.cjs, tests/compat/rescheduling.php, tests/compat/tour-calendars.cjs, tests/compat/tour-client.py, tests/compat/updates/browser.cjs, tests/compat/updates/preferences.php, tools/release/candidate.py, tools/release/matrix.py, tools/release/test_release.py]
requirements-completed: [UPD-08, REL-12]
completed: 2026-12-26
---

# Phase 24 plan 04 · Qualify the installed ZIP and upgrade paths

- Extended the [upgrade fixture](../../../../tests/compat/updates/preferences.php) to preserve Shows preferences, a listing preset, original block and shortcode pages and the active theme override. Verified the pinned 2.7.1 ZIP, a rejected update and the successful retry on both WordPress lines in single-site and network mode.
- Added mandatory rescheduling, lifecycle, installed browser and upgrade evidence to the [release matrix](../../../../tools/release/matrix.py). The missing-evidence tests failed before validation was added. All 38 release tests passed on the final source.
- Rehearsed 2.8.0 twice, first at `042c93c` with Chromium 149 and then after the review corrections at `7f57a6d` with Chromium 145.0.7632.6. Each rehearsal built twice and passed 129 jobs. The [saved report](24-RESULTS.json) comes entirely from the second run. [Installed acceptance](24-ZIP-ACCEPTANCE.md) includes the twelve-date exercise, all four feeds and 128 calendar client refreshes. The tracked plugin stays at 2.7.1.

## Deviations from plan

Review uncovered a date boundary that could omit a required calendar property, ambiguous history and error labels, and a storage warning that mentioned bulk editing during a move. Added regression tests, corrected the labels and rejected dates that the feed cannot represent. Expanded the independent client exercise from one subscription per tour to all four. Added explicit site, capability, HTTP method and rollback checks. The final run repeated the entire suite from a clean source with the reviewed changes.

## Self-Check: PASSED
