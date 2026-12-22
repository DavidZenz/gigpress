---
phase: 12-release-automation-and-compatibility-testing
plan: "04"
subsystem: release
tags: [github, wordpress, releases]
provides: ["Publish only the approved pair and rehearse failures"]
affects: [milestone-audit]
key-files:
  created: [tools/release/publish.py, tools/release/test_release.py, docs/releasing.md]
  modified: [README.md, .github/workflows/compatibility.yml]
requirements-completed: [REL-05]
duration: 8 min
completed: 2026-12-22
---

# Phase 12 plan 04 — Publish only the approved pair and rehearse failures

Commits `acf66f6` and `3c95baf` implemented and documented draft creation, safe resume and verification of both assets. GitHub confirmed immutable releases enabled for future publications. A fresh dispatch must validate master again and obtain approval before publication.

Ten offline tests exercised refusal, tag and asset mismatches, interruption and recovery. The in-memory GitHub substitute also accepted the actual passing review bundle, compared both downloads and rejected incomplete checks before any simulated write. No live release or tag was created.

## Self-Check: PASSED

The implementation, checks and listed commits are present.
