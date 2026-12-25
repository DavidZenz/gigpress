---
phase: 17-multi-selection-show-listings
plan: "03"
subsystem: release
tags: [wordpress, updates, ci]
provides: ["Upgrade continuity and earlier Linux checks"]
affects: [milestone-audit]
key-files:
  modified: [tests/compat/updates/site.php, tests/compat/updates/browser.cjs, tools/release/baseline.json, tools/release/matrix.py, tools/release/test_release.py, tools/release/candidate.py, .github/workflows/compatibility.yml, docs/releasing.md, tests/compat/updates/preferences.php, tests/compat/public-listings.cjs, tests/compat/PUBLIC-BROWSER.md, tests/compat/calendar-builder.cjs, tests/compat/custom-csv.cjs]
requirements-completed: [UPD-07, REL-10]
duration: 145 min
completed: 2026-12-24
---

# Phase 17 plan 03 · Upgrade continuity and earlier Linux checks

Commits b09d7e0 and c8b17ca pinned the published 2.6.0 pair and moved the read-only Ubuntu fixtures to development pushes and pull requests while keeping manual dispatch. The release validator now requires the public browser case, all listing checks and both preference results. Commit 593639f made native keyboard selection work on Linux and macOS. Commits c9b2354 and 8300847 keep the underlying browser error visible, wait for the subscriber profile to initialize and check the visible ZIP rejection notice. Commit ee345a6 synchronizes scripted form filling with WordPress autofocus and verifies form validity in both script modes.

The four fresh sites retained the pending import and both sets of 26 calendar identifiers through the manual upgrade from 2.4.5 to 2.6.0, the rejected ZIP and the successful native update. A saved mapping interpreted a fresh source row correctly. A saved calendar reopened with all 26 events. The subscriber received a 403 and had no update action.

All 29 offline tests and 125 jobs in the independent 2.7.0 rehearsal passed. The [validation notes](17-VALIDATION.md) record earlier failures and WordPress core notices. The [browser review](17-UI-REVIEW.md) records the local Linux exercise. GitHub-hosted CI still requires a push or pull request. The source version remains 2.6.0.
