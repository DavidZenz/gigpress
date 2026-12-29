---
phase: 30-draft-management-and-previews
plan: "06"
subsystem: draft management
tags: [wordpress, shows, publication]
provides: ["Verify installed workflows and document the new controls"]
key-files:
  modified: [tests/compat/publication.cjs, tests/compat/updates/browser.cjs, tests/compat/updates/site.php, tools/release/matrix.py, tools/release/test_release.py, README.md, tests/compat/ADMIN-BROWSER.md, css/gigpress-admin.css, docs/releasing.md, tests/compat/selection-csv.cjs, admin/db.php, tests/compat/upgrade-preservation-migrations.php, tests/compat/custom-csv.cjs]
requirements-completed: []
completed: 2026-12-29
---

# Phase 30 plan 06 · Verify installed workflows and document the new controls

Added installed workflow checks on both WordPress lines and on upgraded single sites and networks. Required 56 named draft checks in the release validator. Documented the private preparation workflow, CSV defaults, explicit publication and recovery. Corrected narrow-screen wrapping, the upgrade fixture, the keyboard capacity test and concurrent version upgrades.

Implementation commits — `e5b3ff4`, `aaa9a1e`, `41ffdf8`, `a9e6b9e`, `4ce0bde`, `3770c14`, `4d4e672`, `3cc3537`.

## Verification

The [installed rehearsal](30-ZIP-ACCEPTANCE.md) passed 129 of 129 jobs on two matching local builds. All 45 release-tool tests passed. Verified four upgraded sites, the 11-step touring exercise on each line, script and native forms, the 5,000-row selection and byte-identical spreadsheet transfers in both formats. The [interface review](30-UI-REVIEW.md) covers 15 widths and the [implementation review](30-REVIEW.md) records fixes from earlier rehearsals.

## Deviations from plan

The initial run failed two upgrade jobs and the large-file selection step. The next run passed the upgrade jobs and stopped on the fifth mapped upload. Retained the existing assertions, initialized the legacy request correctly, synchronized the historical ZIP replacement and verified keyboard selection for repeated uploads. A two-connection regression also showed that upgrades could run while the site lock was busy. The upgrade now reloads its metadata under that lock. The plugin and schema versions are unchanged.

## Self-Check: PASSED
