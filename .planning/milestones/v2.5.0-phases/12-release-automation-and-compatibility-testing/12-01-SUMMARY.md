---
phase: 12-release-automation-and-compatibility-testing
plan: "01"
subsystem: release
tags: [github, wordpress, releases]
provides: ["Run the full inventory against pinned runtimes"]
affects: [milestone-audit]
key-files:
  created: [tools/release/matrix.py, tools/release/diagnostics.py, tools/release/spreadsheet.py, tests/compat/release-csv.cjs, tests/compat/fixtures/csv/release.csv]
  modified: [.github/workflows/compatibility.yml, tests/compat/run.sh, tests/compat/compose.yaml]
requirements-completed: [REL-01]
duration: 15 min
completed: 2026-12-22
---

# Phase 12 plan 01 — Run the full inventory against pinned runtimes

Commits `ed26fdf` and `6c80c33` preserve the 101 historical jobs and add 24 checks. The release inventory includes older CI pins on PHP 8.6, diagnostic and runner contracts, first subscriptions, the calendar builder, updater, site upgrades and Calc. The code review prompted a separate browser stage in `67feaeb`. The two-site CSV exercise reproduces the previous export digest after explicit text import.

Every job must identify the tested revision. The [complete report](12-RESULTS.json) records the inputs and outcomes. The ten offline tests exercised missing, duplicate, stale and failed results. Both workflow files passed actionlint.

## Self-Check: PASSED

The implementation, checks and listed commits are present.
