---
phase: 32-publication-integrity-and-release-qualification
plan: "05"
subsystem: publication qualification
tags: [wordpress, compatibility, calendars]
provides: ["Require installed publication jobs and reject stale reports"]
key-files:
  modified: [tests/compat/browser-bootstrap.php, tests/compat/calendar/verify_publication.py, tests/compat/publication-origin.cjs, tests/compat/publication-tour.cjs, tests/compat/run.sh, tests/compat/tour-calendars.cjs, tools/release/matrix.py, tools/release/test_publication_proof.py, tools/release/test_release.py]
requirements-completed: []
completed: 2026-12-30
---

# Phase 32 plan 05 · Require installed publication jobs and reject stale reports

Added publication-7.0.9 and publication-7.1.5 to the existing inventory. Each installs the extracted ZIP for qualification, compares all files to the manifest and records ten ordered stages under `publication_tour`. The two jobs also run without client accounts in the source fixtures. The report validator checks the exact counts, clock, transitions, types, revision, target and both digests. Reader replay requires a complete matrix.

Implementation commits — `89243a7`, `2caab2e`, `d28b4f6`.

## Verification

All 51 offline release tests passed, including five tests for missing, stale or inconsistent publication and reader results. A focused 7.0.9 ZIP run completed all ten stages and replayed all four reader profiles. The 7.1.5 source job passed, including the rerun after isolating its clock. The full qualification uses the final committed fixture on both lines.

## Deviations from plan

A negative test caught the existing administration result named `publication`. Kept it separate from the new journey. The visitor seed uses the host date, which could displace fixed archive controls in June 2027. Added a dedicated publication case using the same installed-file checks, organizer and publisher but no host-relative dates. Checked exact global counts, venue per UID and all tour-filtered events.

## Self-check

PASSED · REL-14, PUB-12, FEED-13, TOUR-02 · [Plan](32-05-PLAN.md)
