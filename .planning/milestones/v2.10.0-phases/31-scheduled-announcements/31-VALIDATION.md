---
phase: 31
slug: scheduled-announcements
status: validated
nyquist_compliant: true
wave_0_complete: true
---

# Phase 31 validation

## Test infrastructure

The Phase 30 baseline passed the disposable administration list cell on WordPress 7.1.5 and PHP 8.3. All five WordPress archives match the prior recorded SHA-256 values. The existing browser fixture, Chromium, axe, LibreOffice and release tooling are available.

## Plan coverage

| Plan | Requirements | Fast feedback | Verified behavior |
| --- | --- | --- | --- |
| [31-01](31-01-SUMMARY.md) | ANN-03 ANN-05 | upgrade-preservation | Old shows and private records retain their state. A malformed column or journal blocks the upgrade. A valid scheduled row crosses once. Empty or malformed states and unrelated drafts stay private. |
| [31-02](31-02-SUMMARY.md) | ANN-01 ANN-02 | administration-workflows | Vienna resolves to 08:00 UTC. Gaps, overlaps and malformed input are distinguished. An offset is never chosen silently. Resolving a time does not change any show. |
| [31-03](31-03-SUMMARY.md) | ANN-01 ANN-02 ANN-03 | administration-workflows | Only eligible reviewed drafts can enter the group. Lost access, a stale page or a replay fails. Failed writes and concurrent changes leave the entire selection untouched. Review expiry and delayed cron cannot move a confirmed release. |
| [31-04](31-04-SUMMARY.md) | ANN-01 ANN-04 ANN-05 | administration-workflows | The original instant is inert. No cancellation changes a performance, post or calendar identity. Concurrent decisions and late submissions fail. A venue change needs a current review and rotates the group. New or restored copies cannot inherit a release. |
| [31-05](31-05-SUMMARY.md) | ANN-01 ANN-02 ANN-04 ANN-05 | administration-workflows | A publisher schedules one or many dates with scripts off or on. An organizer without publishing rights cannot submit a schedule. Users can find, revise and cancel pending announcements with the keyboard. Long values fit a narrow screen. |
| [31-06](31-06-SUMMARY.md) | ANN-01 ANN-02 ANN-03 ANN-04 ANN-05 | public-publishing | Exact eligible IDs appear together with original named-zone times. No duplicate, private or cancelled announcement is exposed. A clean candidate passes every required job. Keep release approval, tags and dispatch separate. |

## Per-task results

All six plans ran their focused checks, followed by the [complete rehearsal](31-ZIP-ACCEPTANCE.md) at `52b94b7`.

| Plan | First task | Second task | Result |
| --- | --- | --- | --- |
| 31-01 | Upgrade existing shows, keep the old review signatures | Verify the common cutoff across show, archive and directory queries | Pass |
| 31-02 | Resolve dates and offsets in the chosen zone | Require a valid choice in the overlap and allow correction in the gap | Pass |
| 31-03 | Bind the eligible subset to its publisher and review | Commit the site group, show fields and result together, rolling back a failed write | Pass |
| 31-04 | Replace only a pending revision after fresh review | Recheck changed performance and shared records, block stale edits and Undo | Pass |
| 31-05 | Exercise selection and review by keyboard | Check the pending directory, single change, postponement, cancellation and result screens in both script modes | Pass |
| 31-06 | Test 30 dates on either side of the revised announcement with WP-Cron disabled | Require both installed visitor results, named checks, upgrades, matching packages and real spreadsheet tests | Pass |

## Automated feedback

- [Server tests](../../../../tests/compat/announcements.php) run in `administration-workflows` under `list-bulk`. The matrix requires 58 named checks per run. [Permanent deletion](../../../../tests/compat/hardening-permanent-delete.php) and [uninstall](../../../../tests/compat/hardening-uninstall.php) contribute four more in `hardening`.
- [Browser procedures](../../../../tests/compat/ADMIN-BROWSER.md#scheduled-announcement-acceptance) cover the origin, the two CSV downloads, keyboard navigation, correction and both roles. See the [interface measurements](31-UI-REVIEW.md).
- [Release tests](../../../../tools/release/test_release.py) reject a missing or false assertion, a duplicated case, incomplete browser evidence or a wrong count. The 45-test suite passed on the committed implementation. The full report records 586 executions of the 62 required server checks and two installed announcement browser jobs.

## Supplementary timezone check

Ran the [resolver](../../../../admin/announcement-time.php) in each pinned PHP image with a different default server zone. Used the offsets immediately before and after each transition to derive the expected UTC candidates independently. Checked January and the minute before, first, middle, last and next minute around every offset change in 2027–2030 and 2044. Included seven fixed offsets from UTC−12 to UTC+14, including half and quarter hours. Checked the saved label, offset and UTC second as well as the number of candidates.

| PHP | Timezone data | Named zones | Transitions | Gaps sampled | Overlaps sampled | Ordinary times | Samples |
| --- | --- | ---: | ---: | ---: | ---: | ---: | ---: |
| 8.3.38 | 2026.1 | 419 | 1306 | 1956 | 1962 | 4714 | 8632 |
| 8.4.29 | 2026.6 | 419 | 1243 | 1863 | 1866 | 4588 | 8317 |
| 8.5.14 | 2026.6 | 419 | 1243 | 1863 | 1866 | 4588 | 8317 |
| 8.6.1 | 2026.6 | 419 | 1243 | 1863 | 1866 | 4588 | 8317 |

All 33,583 comparisons passed. These were supplemental local checks. The permanent suite retains representative European and half-hour transitions, fixed offsets and post-2038 dates.

## Validation audit 2026-12-30

| Metric | Count |
| --- | ---: |
| Requirements covered | 5/5 |
| Tasks with automated evidence | 12/12 |
| Open coverage gaps | 0 |
| Manual-only requirements or waivers | 0 |

The [review](31-REVIEW.md) describes the failed checks that led to corrections. No human acceptance action remains for this phase. External refresh policies and the full tour journey are listed in the [handoff](31-HANDOFF.md).
