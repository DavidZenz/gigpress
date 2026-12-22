---
phase: 11-github-updates-in-wordpress
plan: "03"
subsystem: updates
tags: [github, wordpress, releases]
provides: ["Prove the manual and native upgrade paths"]
affects: [12]
key-files:
  created: [tests/compat/updates/browser.cjs, tests/compat/updates/compose.yaml, tests/compat/updates/fixtures.py, tests/compat/updates/run.sh, tests/compat/updates/site.php, tests/compat/updates/transport.php]
  modified: [README.md, readme.txt, tests/compat/ADMIN-BROWSER.md, lib/updates.php, tests/compat/updates/contracts.php]
requirements-completed: [UPD-01, UPD-02, UPD-03, UPD-04, UPD-05]
duration: 12 min
completed: 2026-12-22
---

# Phase 11 plan 03 — Prove the manual and native upgrade paths

The [browser tests](11-BROWSER.md) proved both upgrade steps on single-site and multisite. The [regression results](11-RESULTS.json) include 20 passing compatibility jobs and two additional preservation jobs. The PHP contract suite passed 61 checks per runtime.

| Commit | Outcome |
| --- | --- |
| b291992 | Fixed manual refresh when the core transient is absent and WordPress.org is unreachable. |
| dcfa81f | Added synthetic release packages, a controlled transport and native installation tests with independent database checks. |
| 1826a80 | Documented installation, recovery, privacy and acceptance commands. |

## Deviations

The initial network fixture lacked WordPress's global table registration step. After matching WordPress setup, the corrected fixture passed. The two deprecations under WordPress 7.0.9 and PHP 8.6.1 come from core. No production release was created.

## Self-Check: PASSED

The implementation, checks and listed commits are present.
