---
phase: 22-bulk-editing
plan: "04"
subsystem: administration
tags: [wordpress, shows, bulk-editing]
provides: ["Verify the installed workflow and compatibility"]
affects: [23-multiple-date-scheduling, 24-rescheduling-and-calendar-continuity]
key-files:
  modified: [tests/compat/bulk-editing.php, tests/compat/bulk-editing.cjs, tools/release/matrix.py, tools/release/test_release.py, css/gigpress-admin.css, README.md, admin/bulk-apply.php, admin/bulk-screen.php, admin/bulk-store.php, tests/compat/ADMIN-BROWSER.md, tests/compat/administration-list.php]
requirements-completed: [BULK-01, BULK-02, BULK-03, BULK-04, BULK-05]
completed: 2026-12-26
---

# Phase 22 plan 04 · Verify the installed workflow and compatibility

The [installed browser workflow](../../../../tests/compat/bulk-editing.cjs) and 301-show test landed in 2020f16. Commit edecfa6 corrected value presentation after Undo, widened destination controls and added a competing tab. Commit cc4e808 documented the workflow. Commit 6415a9e extended the [release checks](../../../../tools/release/matrix.py). The review led to verified rollback handling in ca671cc and linked post and calendar tests in 0b55b27.

All 35 release-tool tests passed. The [clean 129-job rehearsal](22-RESULTS.json) passed on `0b55b27` with both installed WordPress lines, all four upgrade sites and the LibreOffice export. The ZIP and manifest were identical across builds. The [package record](22-ZIP-ACCEPTANCE.md) identifies the files, runtime and existing WordPress diagnostics. The working version remains 2.7.1.

## Deviations from plan

Used the existing visitor fixture for an additional real admin workflow. The new checks restore the fixture's original show data before public tests run. The job count remains 129. Added an explicit failure case for an unavailable readback and checked calendar revision behavior with a linked WordPress post.

## Self-Check: PASSED
