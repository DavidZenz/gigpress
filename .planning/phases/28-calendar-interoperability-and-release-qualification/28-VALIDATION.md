---
phase: 28
slug: calendar-interoperability-and-release-qualification
status: draft
nyquist_compliant: false
wave_0_complete: false
created: "2026-12-28"
---

# Phase 28 validation

Use the [upgrade harness](../../../tests/compat/updates/run.sh), isolated installed clients and the [candidate builder](../../../tools/release/candidate.py). Run focused checks after each change. Retain the approved release baseline and do not touch live calendar data.

| Task | Requirement | Evidence to collect |
| --- | --- | --- |
| 01-01 | UPD-09 | Four unchanged URLs and route-specific identifiers on a verified upgrade |
| 01-02 | UPD-09 | Single-site and network checks after failure, retry and preservation of original reviews |
| 02-01 | TOUR-01 | Entry of twelve independent performances on 2.8.0 and in-place native upgrade |
| 02-02 | TOUR-01 | Same IDs and UTC boundaries through named zones, transfer, moves, cancellation and Undo |
| 03-01 | ICAL-02 | Two independent reader zones in real khal profiles after each change |
| 03-02 | ICAL-02 | Isolated Thunderbird table values, status and unchanged refreshes in both zones |
| 04-01 | REL-13 | Validator rejects missing or inconsistent tour and upgrade observations |
| 04-02 | REL-13, ICAL-02 | Repeatable runbook, safe evidence and complete client observations |
| 05-01 | REL-13, UPD-09 | Verify both clean builds and run all 129 jobs from a clean source revision |
| 05-02 | TOUR-01, ICAL-02, UPD-09, REL-13 | Preserve sanitized evidence, validate inventory and refresh impacted earlier verifications |

Treat mismatched clocks, missing or duplicated events, unverified clients, leaks, source drift or failed jobs as blocking. Keep the two known WordPress core diagnostics visible.
