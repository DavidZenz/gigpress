---
phase: 24
slug: rescheduling-and-calendar-continuity
status: planned
nyquist_compliant: true
wave_0_complete: false
---

# Phase 24 validation

| Task | Coverage | Observable result | Result |
| --- | --- | --- | --- |
| 01-01 | MOVE-01 | Signed list entry, strict day count, old and new dates, cancellation and correction. | Planned |
| 01-02 | MOVE-01, MOVE-02 | Both clock changes, untimed and multi-day rows, exact duplicates and dependencies. | Planned |
| 02-01 | MOVE-02, FEED-09 | Locked confirmation, preserved identities, group savepoints and accurate partial results. | Planned |
| 02-02 | MOVE-02 | Private, expiring Undo skips later changes and occupied slots. Cleanup removes owned history. | Planned |
| 03-01 | PUB-07, MOVE-01, MOVE-02 | Real cross-page forms, six intended changes and six controls, existing block and shortcode. | Planned |
| 03-02 | FEED-09 | Refresh each existing URL after move and Undo. Verify eligibility, UID, revision, cancellation and repeat reads. | Planned |
| 04-01 | UPD-08 | Single and network upgrades on both supported lines preserve saved and published data after failure and retry. | Planned |
| 04-02 | REL-12 | Reject incomplete proof, compare clean builds, run the full suite and review its evidence. | Planned |

## Feedback loop

Start with failing WordPress cases in [list-bulk](../../../tests/compat/administration-list.php). Run the affected case after each change, then all administration and relevant hardening cases. Check browser scripts with Node and on installed WordPress. Check report validation with Python unit tests, including negative cases. Finish with the full candidate rehearsal and an isolated client refresh. Automate the required interactions with and without scripts. No publication step is included.
