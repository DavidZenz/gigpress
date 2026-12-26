---
phase: 22
slug: bulk-editing
status: validated
nyquist_compliant: true
wave_0_complete: true
---

# Phase 22 validation

The [WordPress cases](../../../../tests/compat/bulk-editing.php) compare exact IDs and full database snapshots. The [browser checks](../../../../tests/compat/bulk-editing.cjs) follow real form submissions. The [release validator](../../../../tools/release/matrix.py) checks for the named evidence from both.

| Task | Requirements | Required observation | Status |
| --- | --- | --- | --- |
| 01-01 | BULK-01, BULK-02 | The list opens the checked IDs alone. Correct or cancel a review with no show, related record or settings writes. | Pass |
| 01-02 | BULK-01, BULK-02 | Six validated choices, distinct per-row differences, malformed or expired requests refused. | Pass |
| 02-01 | BULK-03, BULK-04 | Stale shows and destinations, loss of access, no-op, failed write, failed report and replay. | Pass |
| 02-02 | BULK-03, BULK-04 | Only unresolved failures can enter a second confirmation. | Pass |
| 03-01 | BULK-05 | Private history and exact-once restore of original values, preserving later edits. | Pass |
| 03-02 | BULK-05 | Expiry, deletion, opt-in cleanup and independent Trash Undo. | Pass |
| 04-01 | BULK-01 through BULK-05 | Installed keyboard, no-script, narrow browser and 301-row selection. | Pass |
| 04-02 | BULK-01 through BULK-05 | Negative evidence tests and complete 2.8.0 compatibility rehearsal from 2.7.1. | Pass |

## Reproduction

- Run `rtk proxy bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 --scenario administration-workflows --case list-bulk` with the prepared WordPress archives and Docker images. Use `--case all` for the eight-case administration run.
- Run the hardening scenario with `--case uninstall`, `--case permanent-delete` or `--case archive-bench`. The latter runs separately on synthetic schedules.
- Follow the [installed fixture guide](../../../../tests/compat/ADMIN-BROWSER.md#shows-administration-acceptance) to exercise keyboard, no-script and browser behavior. Run `rtk proxy python3 -B -m unittest discover -s tools/release` for the offline release tests.
- From a clean checkout, follow the [rehearsal instructions](../../../../docs/releasing.md) using the 2.7.1 baseline. The [installed results](22-ZIP-ACCEPTANCE.md) and [full report](22-RESULTS.json) identify the exact tested source and files.

## Results

The clean run used `0b55b27`. Each of nine administration jobs passed 1,486 checks, including 257 in list-bulk, 358 in list-navigation and 34 in list-single. The eight current combinations cover WordPress 7.0.9 and 7.1.5 with PHP 8.3.38, 8.4.29, 8.5.14 and 8.6.1. The ninth is WordPress 7.1.3 with PHP 8.3.38. The matrix requires 48 named bulk checks per administration job. All 16 full hardening jobs passed 317 checks each, including 56 permanent deletion and 20 uninstall checks. Two named uninstall checks and one purge check are mandatory in each report. All 35 release-tool tests passed.

The fault tests rejected nontransactional storage and a busy site lock. An isolated failed write, zero affected rows, incorrect value or transient read failure left that row unchanged. A persistent failure verifying rollback aborted the operation. Failed history reservation and finalization left the review available and made no lasting show changes. A failed Undo report preserved the first edit and could be retried.

A linked WordPress post stayed unchanged. Cancelling its show and restoring the original status preserved the start and three calendar UIDs. The sequence advanced on each distinct change and stayed unchanged on a repeated read.

## Archive and selection

The [archive fixture](../../../../tests/compat/hardening-archive-bench.php) passed all 31 checks on WordPress 7.1.3 with PHP 8.3.38 and 11.4.5-MariaDB-ubu2404. Across 1,000, 10,000 and 50,000 shows, each query type used a fixed number of database calls. At 50,000 shows the medians of five warm PHP calls after warmup were as follows.

| Query | Matches | Page rows | Queries | Median ms |
| --- | ---: | ---: | ---: | ---: |
| City text | 45,454 | 25 | 2 | 152.084 |
| Two artists, venue, range and status | 908 | 10 | 4 | 17.905 |
| Eligible selected shows | 25 | 10 | 5 | 0.492 |

A separate test selected 300 rows on one page and one on the next. The confirmation form contained two hidden inputs. All 301 selected shows changed and were restored. Two unchecked neighbors remained intact. The query benchmark measures list access. Bulk review and writes scale with the number of checked shows.

## Checks and limitations

[Chromium and accessibility checks](22-UI-REVIEW.md) covered both installed WordPress lines. No production workload or screen-reader speech was measured. Access to a record ends at expiry even when WordPress scheduled cleanup is delayed. No production data was used.

## Validation audit 2026-12-26

| Metric | Count |
| --- | ---: |
| Requirements covered | 5 of 5 |
| Tasks covered | 8 of 8 |
| Remaining gaps | 0 |
| Escalated checks | 0 |
