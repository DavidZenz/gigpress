---
phase: 23
slug: multiple-date-scheduling
status: validated
nyquist_compliant: true
wave_0_complete: true
---

# Phase 23 validation

The [WordPress entry case](../../../../tests/compat/administration-entry.php) runs [scheduling checks](../../../../tests/compat/multiple-date-scheduling.php) against an isolated site. The [browser checks](../../../../tests/compat/multiple-date-scheduling.cjs) run the native forms on an installed ZIP. The [matrix](../../../../tools/release/matrix.py) requires evidence of both.

| Task | Coverage | Observable result | Result |
| --- | --- | --- | --- |
| 01-01 | DATE-01, DATE-03 | Individual dates from one form appear in order. Cancel leaves complete snapshots intact. | Pass |
| 01-02 | DATE-02, DATE-03 | Exactly 12 Fridays after an exclusion, 100-date limit, invalid dates and empty schedules correctable. | Pass |
| 02-01 | DATE-01, DATE-04 | Venue and time overrides update only one row, preserving distinct times and multi-day spans. | Pass |
| 02-02 | DATE-03, DATE-04 | Repeated and existing matches identified. Expiry, isolation, edit and replay checks protect reviews. | Pass |
| 03-01 | DATE-04, DATE-05 | Recheck after a competing insert. Persist independent IDs and verified private results atomically. | Pass |
| 03-02 | DATE-05 | Retry a failed subset once. Verify partial failures, later edits, deletion and cleanup. | Pass |
| 04-01 | DATE-01 through DATE-05 | Installed keyboard and no-script tests exercise real forms, edit links and counts. | Pass |
| 04-02 | DATE-01 through DATE-05 | Negative evidence tests and full rehearsal pass on clean source, with existing workflows preserved. | Pass |

## Reproduction

- Run `rtk proxy bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 --scenario administration-workflows --case entry-create` with the prepared WordPress archives and Docker images. Use `--case all` for the eight administration cases.
- Run the hardening scenario with `--case permanent-delete`, `--case uninstall` or `--case all`. The [archive benchmark](../../../../tests/compat/hardening-archive-bench.php) runs separately.
- Follow the [installed fixture guide](../../../../tests/compat/ADMIN-BROWSER.md#multiple-dates-acceptance). Use `GIGPRESS_DATES_LAYOUT=1` and `GIGPRESS_DATES_AXE=1` together for the extended layout and accessibility checks.
- Run `rtk proxy python3 -B -m unittest discover -s tools/release` for offline regression tests. Follow the [local rehearsal instructions](../../../../docs/releasing.md#rehearse-locally) with the verified 2.7.1 baseline and a clean checkout. The [ZIP acceptance](23-ZIP-ACCEPTANCE.md) and [full report](23-RESULTS.json) identify the exact tested source and bytes.

## Results

The clean run used `3769115`. The nine administration jobs cover WordPress 7.0.9 and 7.1.5 on PHP 8.3.38, 8.4.29, 8.5.14 and 8.6.1, plus WordPress 7.1.3 on PHP 8.3.38. Each required 81 named scheduling assertions in entry-create and the 48 existing bulk assertions in list-bulk. All 16 full hardening jobs required two named uninstall checks and one permanent-deletion check for each workflow. All 37 offline release tests passed, including a regression for the missing browser diagnostic that omits the private executable path.

A detailed administration run on WordPress 7.1.5 with PHP 8.3.38 passed all 1,569 checks across the eight cases. Entry creation passed 90 checks, recovery 283, controls 78, settings save 64, settings sections 403, single actions 34, list navigation 360 and bulk editing 257. A separate WordPress 7.0.9 run on PHP 8.6.1 passed all 320 hardening checks, including 57 on permanent deletion and 22 on uninstall.

## Failure and recovery

- Previews, edits and cancellation preserved the original shows and related records. Repeated starts could become two performances. Sold-out and cancelled shows counted as matches. Trash did not. A match arriving after review skipped only its own row. A disappearing match stayed skipped and lost its obsolete link.
- A busy site, expired review, wrong user, wrong site, changed timezone, modified confirmation, missing destination and nontransactional storage all prevented unreviewed changes. A shared choice that disappeared during correction produced a draft retaining the new override.
- Forced insert and readback failures isolated affected performances. A failed duplicate read, report reservation or report finalization prevented lasting writes. A failed retry claim rolled back. Two competing retries could not save the same row twice. New matches during retry were skipped and successful siblings kept later edits.
- Results without outstanding retries dropped the shared ticket, note and post data. Expiry denied access before physical cleanup. Permanent removal pruned affected links and preserved survivors. Default uninstall retained data, and opt-in cleanup removed the owned history.

## Independent calendar checks

A supplemental, offline comparison ran the committed expansion and clock helpers on each of PHP 8.3, 8.4, 8.5 and 8.6. A separate Python date calculation used a fixed seed of `235000`. For weekly ranges it enumerated calendar days, filtered by ISO weekday and exclusions, and compared the full ordered result or rejection reason. For time changes it tried both possible offsets, converted to UTC and back, and counted the distinct instants that reproduced the requested time.

| Cases per PHP version | Result |
| --- | --- |
| 1,000 finite weekly ranges including leap centuries and the database date bounds | 671 exact lists, 194 over the limit and 135 empty. All matched. |
| 960 quarter-hour samples over ten date and timezone combinations | 840 unambiguous times, 110 gaps and 10 repeated times. All matched. |

The clock samples included Vienna, New York, Lord Howe Island, Apia, Kathmandu, Adelaide and a fixed +05:45 offset. The cases included the skipped December 30, 2011 in Apia. This local cross-check supplements the repository tests and does not add jobs to the matrix.

## Checks and limitations

See the [interface review](23-UI-REVIEW.md) for Chromium, keyboard, layout and accessibility coverage. The [installed checks](23-ZIP-ACCEPTANCE.md) also covered the 100-performance boundary and Europe/Vienna transitions on disposable installations. No production data was used.

## Validation audit 2026-12-26

| Metric | Count |
| --- | ---: |
| Requirements covered | 5 of 5 |
| Tasks covered | 8 of 8 |
| Remaining gaps | 0 |
