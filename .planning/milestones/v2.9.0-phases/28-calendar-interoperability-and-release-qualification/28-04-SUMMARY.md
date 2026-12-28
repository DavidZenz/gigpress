---
phase: 28-calendar-interoperability-and-release-qualification
plan: "04"
subsystem: release
tags: [wordpress, subscription, calendar, qualification]
provides: ["Require complete evidence and document reproduction"]
key-files:
  modified: [tools/release/matrix.py, tools/release/test_release.py, tests/compat/README-calendar-acceptance.md, docs/releasing.md, tests/compat/calendar/reader.py, tests/compat/calendar/thunderbird.py, tests/compat/calendar/verify.py, tests/compat/updates/tour-data.cjs, tests/compat/updates/browser.cjs, tools/release/test_calendar_proof.py]
requirements-completed: [REL-13, ICAL-02, UPD-09]
completed: 2026-12-28
---

# Phase 28 plan 04 · Require complete evidence and document reproduction

### Work completed

- `e83a98f` validates each site's four route counts, aggregate identities and repeat reads. Both upgrade jobs must include exactly one complete, ordered tour, the same CSV and the target's ZIP, manifest, PHP and WordPress versions. A new negative test failed against the earlier validator when it accepted a missing tour. It passed after the change.
- `b319722` replays the separate subscriber observations against the recorded year and the actual installed jobs. `0dc4fd3` documents the client setup, local rehearsal, reproduction, observed limits and cleanup.
- `49ca15b` closes the two review findings. The offline replay now rejects conflicting upgrade details, including repeated jobs and a different baseline. Failures comparing the two earlier UID lists no longer dump the values.

### Checks

All 45 offline release tests passed. The job inventory still contains 129 entries. The live paired runs on WordPress 7.1.5 with PHP 8.3.38 and WordPress 7.0.9 with PHP 8.6.1 produced identical reader histories. The offline verifier matched those observations, rejected ten altered reader fixtures and rejected six inconsistent upgrade fixtures. The focused run on 7.0.9 emitted two known PHP 8.6 deprecation messages in WordPress core. Both installations and their cleanup passed.

The [release instructions](../../../../docs/releasing.md#rehearse-locally) and [client guide](../../../../tests/compat/README-calendar-acceptance.md) distinguish the mandatory browser and release evidence from the additional local profile observations. The latter are required for milestone acceptance.

## Deviations from plan

Added a local replay command and regression tests to make the client evidence independently checkable. The reference rows take the observed year so the replay remains deterministic after the fixture advances.

## Self-Check: PASSED
