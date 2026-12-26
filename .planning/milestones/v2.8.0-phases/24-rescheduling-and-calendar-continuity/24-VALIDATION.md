---
phase: 24
slug: rescheduling-and-calendar-continuity
status: validated
nyquist_compliant: true
wave_0_complete: true
---

# Phase 24 validation

| Task | Coverage | Observable result | Result |
| --- | --- | --- | --- |
| 01-01 | MOVE-01 | Signed list entry, strict day count, old and new dates, cancellation and correction. | Pass |
| 01-02 | MOVE-01, MOVE-02 | Both clock changes, untimed and multi-day rows, exact duplicates and dependencies. | Pass |
| 02-01 | MOVE-02, FEED-09 | Locked confirmation, preserved identities, group savepoints and accurate partial results. | Pass |
| 02-02 | MOVE-02 | Private, expiring Undo skips later changes and occupied slots. Cleanup removes owned history. | Pass |
| 03-01 | PUB-07, MOVE-01, MOVE-02 | Real cross-page forms, six intended changes and six controls, existing block and shortcode. | Pass |
| 03-02 | FEED-09 | Refresh each existing URL after move and Undo. Verify eligibility, UID, revision, cancellation and repeat reads. | Pass |
| 04-01 | UPD-08 | Single and network upgrades on both supported lines preserve saved and published data after failure and retry. | Pass |
| 04-02 | REL-12 | Reject incomplete proof, compare clean builds, run the full suite and review its evidence. | Pass |

## Feedback loop

Start with failing WordPress cases in [list-bulk](../../../../tests/compat/administration-list.php). Run the affected case after each change, then all administration and relevant hardening cases. Check browser scripts with Node and on installed WordPress. Check report validation with Python unit tests, including negative cases. Finish with the full candidate rehearsal and an isolated client refresh. Automate the required interactions with and without scripts. No publication step is included.

## Test infrastructure and results

- The [WordPress administration case](../../../../tests/compat/rescheduling.php) checks real list forms, local dates, exact matches, command ownership, history, group writes, timing and recovery. The focused run passed 304 assertions on WordPress 7.1.5 with PHP 8.3 and WordPress 7.0.9 with PHP 8.6. The [compatibility matrix](../../../../tools/release/matrix.py) requires 47 named rescheduling checks per full administration job and four per full hardening job.
- The [installed browser exercise](../../../../tests/compat/rescheduling.cjs) compares the full dataset, actual page URLs, displayed dates, times and status labels. [Calendar checks](../../../../tests/compat/tour-calendars.cjs) verify each UID on its own feed. [Isolated client checks](../../../../tests/compat/tour-client.py) exercise each URL twice at four stages. The [interface review](24-UI-REVIEW.md) covers keyboard operation, narrow screens and accessibility.
- [Update checks](../../../../tests/compat/updates/browser.cjs) reuse settings, profile, presets, published listings and theme files on the verified release, after an intentionally rejected ZIP and after the successful retry. [Release tests](../../../../tools/release/test_release.py) reject missing, false, string and numeric substitutes for required evidence. All 38 release tests passed.
- The [installed rehearsal](24-ZIP-ACCEPTANCE.md) and [full report](24-RESULTS.json) cover every previous job on the final source. The date-limit regression, inaccurate conflict wording, storage message and missing error association failed before correction and passed afterward.

The PHP 8.6 administration rerun on WordPress 7.0.9 passed 90 entry creation, 283 recovery, 78 controls, 64 settings save, 403 settings section, 34 single action, 360 navigation and 304 bulk and rescheduling checks. The matching focused bulk case passed on 7.1.5 with PHP 8.3. Simulated nontransactional storage left both the private review and Undo available. Restoring transactional storage allowed the original commands to proceed.

## Independent cross-checks

For seven adjacent dates, each slot was empty, occupied by an unselected performance or occupied by a selected performance. Every arrangement with at least one selection was tested with shifts of one and two days in both directions. Walking to the end of each run independently predicted the outcome in 8,236 schedules. Of 20,412 proposals, 13,432 could move and 6,980 were blocked. Changing each ready show in turn blocked exactly its connected run on recheck.

An independent Python timezone comparison checked the original and proposed endpoints against PHP 8.3 and 8.6. It counted distinct UTC instants that round-trip to each local time. Each run matched 13,482 valid cases, 1,131 missing times and 507 repeated times. The 15,120 cases covered Vienna, New York, Lord Howe Island, Apia, Kathmandu, Adelaide, UTC and a fixed +05:45 offset. The cases included leap day, midnight, unspecified time and multi-day spans.

These local checks supplement the committed WordPress cases. The matrix job count remains 129. No requirement relies solely on manual testing.

## Validation audit 2026-12-26

| Metric | Count |
| --- | ---: |
| Requirements covered | 6 of 6 |
| Tasks covered | 8 of 8 |
| Remaining gaps | 0 |
| Escalated checks | 0 |
