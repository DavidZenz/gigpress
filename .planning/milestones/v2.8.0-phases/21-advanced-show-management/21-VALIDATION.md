---
phase: 21
slug: advanced-show-management
status: validated
nyquist_compliant: true
wave_0_complete: true
---

# Phase 21 validation

Each plan includes automated checks in the same commit sequence as its behavior. The isolated tests compare IDs as well as counts.

| Task | Requirements | Automated evidence | Result |
| --- | --- | --- | --- |
| 01-01 | FIND-01, FIND-02 | Literal matches, exact ID, status combinations, open and inclusive ranges in list-navigation. | Pass |
| 01-02 | FIND-03, FIND-04 | Two of three artists, unavailable members, intersected groups, tied pages, reset and direct links. | Pass |
| 02-01 | SEL-01 | Native page changes, added and removed rows, sort and limit, owner, stale page and incomplete-form checks. | Pass |
| 02-02 | SEL-02, FIND-04 | Review, clear, filter confirmation, row Trash, cancellation and status-preserving Undo. | Pass |
| 03-01 | FIND-01 through FIND-04, SEL-02 | Native filter controls and responsive layout with entry and return paths. | Pass |
| 03-02 | SEL-01, SEL-02 | Keyboard, dynamic count and JavaScript-disabled form parity. | Pass |
| 04-01 | All six | Installed-package browser regression and report validation on WordPress 7.0.9 and 7.1.5. | Pass |
| 04-02 | All six | Administration, archive performance, release tests, review and documentation. | Pass |

## Test infrastructure and reproduction

- Run `rtk proxy bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 --scenario administration-workflows --case list-navigation` for the focused list and selection tests. Use `--case all` for the full administration checks.
- Follow the [installed browser exercise](../../../../tests/compat/ADMIN-BROWSER.md#shows-administration-acceptance) for native and enhanced form interactions. Run `rtk proxy python3 -B -m unittest discover -s tools/release` for the offline release checks.
- Run `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario hardening --case archive-bench` for the separate large archive test. The benchmark builds comparison indexes only on the synthetic database.
- Use the [release guide](../../../../docs/releasing.md) for a clean, local rehearsal. The [report](21-RESULTS.json) and [package exercise](21-ZIP-ACCEPTANCE.md) identify the exact source, ZIP and manifest.

## Results

All nine administration jobs at `d8622aa` passed the same 1,397 checks per job, including 358 navigation, 34 single-row and 168 bulk checks. The eight current combinations cover WordPress 7.0.9 and 7.1.5 with PHP 8.3.38, 8.4.29, 8.5.14 and 8.6.1. The ninth covers WordPress 7.1.3 with PHP 8.3.38. The navigation cases recorded no warnings or fatal errors.

[PHP assertions](../../../../tests/compat/show-management.php) include the 24-of-26 membership example, a 301-row selection, two-tab invalidation and an exact database comparison after Undo. [Browser coverage](../../../../tests/compat/show-management.cjs) verifies row identity across a three-page selection, named controls, stale references, both submission modes and both release lines. All 33 offline release tests passed. Node syntax checks passed for all eight changed scripts. Each of the 16 hardening jobs completed 314 checks, including uninstall behavior.

## Archive results

The [archive benchmark](../../../../tests/compat/hardening-archive-bench.php) ran at `d8622aa` on WordPress 7.1.3, PHP 8.3.38 and MariaDB 11.4.5-MariaDB-ubu2404. All 31 assertions passed. Each measurement is the median of five warm PHP calls after a warmup. The benchmark checks the expected IDs against the fixture generator, before adding any temporary comparison indexes.

| Shows seeded | Query | Matches | Page rows | Queries | Median ms |
| ---: | --- | ---: | ---: | ---: | ---: |
| 1,000 | City text | 909 | 25 | 2 | 4.360 |
| 1,000 | Two artists, venue, dates and status | 18 | 8 | 4 | 0.631 |
| 1,000 | Eligible selected shows | 18 | 8 | 5 | 2.026 |
| 10,000 | City text | 9,090 | 25 | 2 | 40.708 |
| 10,000 | Two artists, venue, dates and status | 181 | 10 | 4 | 5.077 |
| 10,000 | Eligible selected shows | 25 | 10 | 5 | 1.384 |
| 50,000 | City text | 45,454 | 25 | 2 | 220.774 |
| 50,000 | Two artists, venue, dates and status | 908 | 10 | 4 | 25.765 |
| 50,000 | Eligible selected shows | 25 | 10 | 5 | 0.627 |

The city search requested page three at 25 rows. The narrow filter and review requested page two at 10 rows. At 1,000 shows, only eight rows remained on that page. Review excluded a trashed ID and an unrelated ID. The number of queries stayed constant for each operation. Text search still takes longer on larger archives. These timings measure database and PHP work on the local fixture. No schema or index change ships.

## Manual checks and limitations

No acceptance criterion is manual-only. The [UI review](21-UI-REVIEW.md) describes the separate visual, contrast and table checks. These tests cover the supported WordPress combinations and Chromium. They do not measure screen-reader speech or production latency.

## Validation audit 2026-12-26

| Metric | Count |
| --- | ---: |
| Requirements covered | 6 of 6 |
| Plan tasks covered | 8 of 8 |
| Remaining gaps | 0 |
| Escalated checks | 0 |

All six requirements are covered. The first accessibility and stale-warning checks exposed issues. They passed after the fixes in `9f56e58`. Four single-show checks then identified incorrect wording for one selected or restored show. The changes in `12b4fc5` fixed those cases. The [package report](21-ZIP-ACCEPTANCE.md) records the superseded runs and the successful clean run.
