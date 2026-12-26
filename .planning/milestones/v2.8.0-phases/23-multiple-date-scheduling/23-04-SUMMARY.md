---
phase: 23-multiple-date-scheduling
plan: "04"
subsystem: administration
tags: [wordpress, shows, multiple-date-scheduling]
provides: ["Verify installed scheduling and release evidence"]
affects: [24-rescheduling-and-calendar-continuity]
key-files:
  modified: [tests/compat/multiple-date-scheduling.cjs, tests/compat/ADMIN-BROWSER.md, README.md, tools/release/matrix.py, tools/release/test_release.py, css/gigpress-admin.css, admin/schedule-screen.php, admin/schedule-dates.php, admin/schedule.php, admin/schedule-save.php, tests/compat/multiple-date-scheduling.php, tests/compat/shows-block.cjs, tests/compat/visitor-filters.cjs, docs/releasing.md]
requirements-completed: []
completed: 2026-12-26
---

# Phase 23 plan 04 · Verify installed scheduling and release evidence

The [installed browser workflow](../../../../tests/compat/multiple-date-scheduling.cjs) exercises individual entry, an invalid leap date, a repeated performance, correction, a 100-date review and a twelve-date weekly tour. It checks an excluded week, individual venue and time, retained details, private history, independent edits and a match added by another tab. The [README](../../../../README.md#schedule-several-dates-at-once) and [fixture guide](../../../../tests/compat/ADMIN-BROWSER.md#multiple-dates-acceptance) explain both workflows.

The [release matrix](../../../../tools/release/matrix.py) runs scheduling last on both installed visitor sites. It requires the exact named administration and cleanup checks in the right cases. The negative tests reject missing or duplicate cases, missing assertions, wrong counts, false values and booleans substituted for integer counts.

All 37 offline tests and all 129 [compatibility jobs](23-RESULTS.json) passed on `3769115`. Two independent builds produced the same 136 files. The [additional installed checks](23-ZIP-ACCEPTANCE.md) covered the maximum batch and both clock changes. The [interface review](23-UI-REVIEW.md) records 364 layout combinations and 28 automated accessibility scans. No version, publication or remote reference changed.

## Deviations from plan

Review exposed an obsolete match link and a lost correction when a tour became unavailable. Both were fixed and tested. Completed results now drop unused retry details. A narrow-screen radio label and the keyboard path through a long review were also corrected. The existing visitor and WordPress jobs carry the new checks, preserving all 129 job names. Four jobs in the first rehearsal failed before browser startup. The two scripts now honor the configured executable. A diagnostic regression test and a fresh full run verified the fix.

## Self-Check: PASSED
