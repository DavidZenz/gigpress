---
phase: 32-publication-integrity-and-release-qualification
plan: "06"
subsystem: publication qualification
tags: [wordpress, compatibility, calendars]
provides: ["Rehearse the candidate and retain qualification evidence"]
key-files:
  modified: [docs/releasing.md, tests/compat/README-calendar-acceptance.md, tests/compat/README-publication-tour.md, tests/compat/calendar/verify_publication.py, tests/compat/calendar/verify_reference.py, tests/compat/publication-tour.cjs, tests/compat/rescheduling.cjs, tests/compat/tour-calendars.cjs, tools/release/candidate.py, tools/release/test_publication_proof.py, tools/release/test_release.py]
requirements-completed: [TOUR-02, PUB-12, FEED-13, UPD-11, REL-14]
completed: 2026-12-30
---

# Phase 32 plan 06 · Rehearse the candidate and retain qualification evidence

Documented the phased announcement, signed-out diagnostics, cache behavior and recovery after a rejected update. The candidate review now shows the two installation results and keeps the separate desktop reader observations explicit. Added a check for all 16 Vienna profiles against the installed revision and both artifact digests. Ran a clean local clone of `5e010ca03e66e1e193091c6c9d925bbbcf8ad503` with the pinned 2.9.0 release and temporary 2.10.0 version metadata.

Implementation commits — `087b14d`, `6d5b89e`, `5e010ca`.

## Verification

All 53 offline tests and all 131 compatibility jobs passed. The two clean builds agreed on the ZIP and manifest. Independent inspection checked every packaged file and matched the original 129 job results. Four upgrade paths passed. Calc round-tripped both schemas with zero formulas. Three independent replays accounted for 464 refreshes and 5,728 event comparisons. The [qualification report](32-ZIP-ACCEPTANCE.md) and [reader report](32-CLIENTS.md) record the scope and limits.

## Deviations from plan

The original Vienna profiles required manual comparison. Added a verifier for exact membership, counts, sequence history, commit and digests, with negative tests. The active phase lock remained in the main worktree, so qualification used a clean local clone of the same revision. No release metadata changed in the checkout. Two existing WordPress 7.0 core deprecations under PHP 8.6.1 matched the previous run.

## Self-check

PASSED · TOUR-02, PUB-12, FEED-13, UPD-11, REL-14 · [Plan](32-06-PLAN.md)
