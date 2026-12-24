---
phase: 13-release-workflow-improvements
plan: "02"
subsystem: release
tags: [github, wordpress, releases]
provides: ["Native update rehearsal and evidence"]
affects: [milestone-audit]
key-files:
  modified: [tools/release/matrix.py, tools/release/candidate.py, tests/compat/updates/browser.cjs, tests/compat/updates/fixtures.py]
requirements-completed: [UPD-06, REL-07]
duration: 4 min
completed: 2026-12-23
---

# Phase 13 plan 02 · Native update rehearsal and evidence

Commits `1c78093` and `8e36c23` parameterized the browser fixtures and the matrix checks. Eighteen offline tests and 61 PHP assertions passed. The first browser login timed out. Registering the WordPress navigation wait before submitting the form resolved it. On WordPress 7.1.5 with PHP 8.3 both single and network sites passed the 2.4.5 manual bridge, the rejected ZIP and native retry from published 2.5.0 to an unpublished 2.5.1. Both sites retained all 52 calendar IDs. See the phase verification for the second WordPress line and integrated 2.6.0 rehearsal.

## Self-Check: PASSED

The changes and evidence are recorded above. No production release was requested or performed.
