---
phase: 13-release-workflow-improvements
plan: "01"
subsystem: release
tags: [github, wordpress, releases]
provides: ["Release inputs and package validation"]
affects: [milestone-audit]
key-files:
  modified: [tools/release/candidate.py, tools/release/release.py, tools/release/test_inputs.py]
requirements-completed: [REL-06]
duration: 2 min
completed: 2026-12-23
---

# Phase 13 plan 01 · Release inputs and package validation

Commit `c30d9f7` added a pinned previous release, canonical metadata checks and temporary source overrides for rehearsals. The source remains 2.5.0. All 15 offline tests passed, including separate 2.5.1 and 2.6.0 clean builds, metadata disagreement and both altered baseline assets. The saved published pair passed verification across 107 files. Plan 02 connects these checks to the end-to-end report.

## Self-Check: PASSED

The changes and evidence are recorded above. No production release was requested or performed.
