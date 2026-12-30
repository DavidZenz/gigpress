---
phase: 32-publication-integrity-and-release-qualification
plan: "03"
subsystem: publication qualification
tags: [wordpress, compatibility, calendars]
provides: ["Verify persistent subscribers through publication and edits"]
key-files:
  modified: [tests/compat/calendar/clients.cjs, tests/compat/calendar/reader.py, tests/compat/calendar/verify.py, tests/compat/calendar/verify_publication.py, tests/compat/publication-origin.cjs, tests/compat/publication-tour.cjs]
requirements-completed: []
completed: 2026-12-30
---

# Phase 32 plan 03 · Verify persistent subscribers through publication and edits

Started each disposable profile with one public performance, then kept the same filtered URL and database over ten stages. The public move shifts one New York interval by one day. The public cancellation affects a different London show. The observer retains route-specific identities, compares UTC endpoints and checks only the intended revision changed. A separate verifier reconstructs local display rows from IANA zones.

Implementation commits — `35864f9`, `1ef3af7`.

## Verification

The focused WordPress 7.1.5 run passed all 80 refreshes and 1,040 displayed events on khal 0.14.1 and Thunderbird 153.9.0esr in Los Angeles and Auckland. All four reader histories replayed correctly. The original two calendar proof tests passed. The full two-site candidate check is part of plans 05 and 06.

## Deviations from plan

The Thunderbird accessibility reader already handles larger tables. Only the shared expectation, change tracking and replay helpers needed adaptation. Dedicated report names prevent overwriting twelve-date evidence.

## Self-check

PASSED · FEED-13, TOUR-02, PUB-12 · [Plan](32-03-PLAN.md)
