---
phase: 28
slug: calendar-interoperability-and-release-qualification
status: validated
nyquist_compliant: true
wave_0_complete: true
created: "2026-12-28"
---

# Phase 28 validation

All ten tasks have executable evidence. The [four requirements](../../v2.9.0-REQUIREMENTS.md#calendar-interoperability-and-release-qualification) use the same installed candidate, version and baseline as the [qualification report](28-ZIP-ACCEPTANCE.md).

## Test infrastructure

- The [upgrade runner](../../../../tests/compat/updates/run.sh) creates isolated sites, installs the pinned archives, exercises the native update and checks the actual database, public feeds and browser output. The [test guide](../../../../tests/compat/README-calendar-acceptance.md) includes focused and full commands.
- The [calendar controller](../../../../tests/compat/calendar/clients.cjs) uses four profiles per WordPress version. The additional [reference profiles](28-MEASUREMENTS.json) cover every route under both script modes.
- `python3 -B -m unittest discover -s tools/release -v` passed all 45 release tests. The [two builds](../../../../tools/release/candidate.py) and [full inventory](../../../../tools/release/matrix.py) ran with cache verification, two workers and serial browser jobs.

## Per-task checks

| Task | Requirements | Test and measured result | Status |
| --- | --- | --- | --- |
| 01-01 | UPD-09 | [Original routes](../../../../tests/compat/updates/subscriptions.cjs) kept 26 events per feed and 78 distinct UIDs per installation. The direct probe rejected omitted, repeated, swapped and incorrectly revised events. | Passed |
| 01-02 | UPD-09 | [Both installed upgrade jobs](28-RESULTS.json) passed on single sites and networks with a failed ZIP, retry and all saved state checks. | Passed |
| 02-01 | TOUR-01, UPD-09 | [Twelve original performances](../../../../tests/compat/updates/journey.cjs) kept IDs, clocks, relationships and subscriptions from 2.8.0 through the native update. | Passed |
| 02-02 | TOUR-01 | [All eleven stages](28-CLIENTS.md#revisions-per-profile) matched the published pages and UTC boundaries. Both [24-column transfers](../../../../tests/compat/updates/transfer.cjs) preserved all twelve rows. | Passed |
| 03-01 | ICAL-02, TOUR-01 | [khal and vdirsyncer](../../../../tests/compat/calendar/reader.py) checked 88 refreshes across two zones and two WordPress lines at both storage and display precision. | Passed |
| 03-02 | ICAL-02, TOUR-01 | [Thunderbird](../../../../tests/compat/calendar/thunderbird.py) delivered 88 refreshes and 1,056 event comparisons. No repeated refresh introduced a duplicate. | Passed |
| 04-01 | REL-13, UPD-09 | [Matrix tests](../../../../tools/release/test_release.py) and [reader evidence tests](../../../../tools/release/test_calendar_proof.py) reject incomplete reports, changed runtimes, duplicate profiles, altered observations and inconsistent jobs. | Passed |
| 04-02 | REL-13, ICAL-02 | [Replay](../../../../tests/compat/calendar/verify.py) against both temporary raw reports and the retained [checked observations](28-CLIENTS.json) returned 176 refreshes and 2,112 matching events. | Passed |
| 05-01 | REL-13, UPD-09 | Both builds of `2095b8e` matched. The [exact 129-job report](28-RESULTS.json) passed a separate validation after the builder exited. CRC and all 143 file hashes matched. | Passed |
| 05-02 | TOUR-01, ICAL-02, UPD-09, REL-13 | [Evidence](28-HANDOFF.md), [review](28-REVIEW.md), [security controls](28-SECURITY.md) and [fresh timezone sweeps](28-TRANSITIONS.json) are recorded. The three earlier verification reports passed after the recheck. | Passed |

## Manual-only checks and limits

No outstanding manual acceptance check. Actual Thunderbird table cells and khal output were read in disposable profiles. External provider refresh intervals, live delivery, other calendar clients and production deployment are outside these tests.

## Validation audit

On December 28, 2026 the negative fixtures exposed incomplete release and replay validation. The corrections and reproductions appear in the [review](28-REVIEW.md). The plan originally looked for a direct shell-to-tour call. The fixed link checks follow the shell through the browser driver to both tour and transfer modules. No unmet requirement, waiver or unresolved verification gap remains.
