---
phase: 31-scheduled-announcements
plan: "06"
subsystem: scheduled announcements
tags: [wordpress, shows, publication]
provides: ["Prove the international reveal on an installed candidate"]
key-files:
  modified: [tests/compat/announcements.cjs, tests/compat/fixtures/announcements.php, tools/release/matrix.py, tools/release/test_release.py, admin/announcement-store.php, admin/permanent-delete.php, tests/compat/announcements.php, tests/compat/hardening-permanent-delete.php, README.md, docs/public-template-adoption.md, docs/releasing.md, tests/compat/ADMIN-BROWSER.md, admin/import-export.php]
requirements-completed: [ANN-03]
completed: 2026-12-30
---

# Phase 31 plan 06 · Prove the international reveal on an installed candidate

The installed browser test now follows a 30-date selection through venue review, postponement, a separate cancellation and release without WP-Cron. It compares actual listings, blocks, metadata, feeds, calendars and both CSV downloads. The compatibility validator requires the named checks and both browser runs. The publisher and upgrade guides describe the workflow and the limits of cached responses.

Implementation commits — `22a4a5c`, `b6be2db`, `daf10a1`, `f9ee1c6`, `52b94b7`.

## Verification

Two clean builds at `52b94b7` matched. The [complete rehearsal](31-RESULTS.json) passed all 129 jobs and 45 offline tests passed. Four upgrades retained 52 calendar IDs each. Both installed WordPress lines passed with scripts on and off. LibreOffice preserved both CSV formats byte for byte and verified 5,000 selected rows. The [installed results](31-ZIP-ACCEPTANCE.md) show the exact cutoffs.

## Deviations from plan

The first test clock used a file the HTTP process could not write. The replacement uses a separate page marker and checks that the feed crossed the deadline. Review also exposed an unexpected group member and obsolete records after permanent removal. New regression checks failed before those fixes and passed afterwards. The project codebase map predates several milestones. The configured warning prompted a direct check of current source, workflow and package files.

## Self-Check: PASSED
