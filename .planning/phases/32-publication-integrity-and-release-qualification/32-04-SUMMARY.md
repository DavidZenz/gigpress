---
phase: 32-publication-integrity-and-release-qualification
plan: "04"
subsystem: publication qualification
tags: [wordpress, compatibility, calendars]
provides: ["Verify the four native update paths"]
key-files:
  modified: [tests/compat/updates/browser.cjs, tests/compat/updates/pending.php, tests/compat/updates/site.php, tools/release/matrix.py, tools/release/test_release.py]
requirements-completed: []
completed: 2026-12-30
---

# Phase 32 plan 04 · Verify the four native update paths

A second disposable reviewer creates a named-zone preview on the pinned version. The runner compares the stored review across failure and retry, rejects a request to publish either previous review and confirms each once as a draft. It checks all original rows, neutral deadlines, both theme listings and eight more subscription responses.

Implementation commits — `8beb728`, `125e0fb`.

## Verification

The focused 7.1.5 run used the actual 2.4.5 and 2.9.0 archives and a temporary 2.10.0 rehearsal. The tour transfer, single site and network all passed. Both upgraded sites kept 26 published shows and two drafts. All 46 offline tests passed, including bad counts and missing post-review evidence on each of four paths. The complete matrix repeats this on both lines.

## Deviations from plan

A dedicated pending.php fixture separates the 2.9.0 review from the original 2.4.5 review. Reused the existing subscription reader unchanged to compare the additional two reads per route.

## Self-check

PASSED · UPD-11 · [Plan](32-04-PLAN.md)
