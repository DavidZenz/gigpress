# Phase 27 installed compatibility checks

All 129 jobs passed on `7721422ca59b1e1e23f7d3b59cbbde1cb7566440` with no failures or missing jobs. The [machine-readable report](27-RESULTS.json) comes from a single local rehearsal. GitHub’s current plugin baseline remains [2.8.0](../25-timezone-foundations/25-BASELINE.md). Only disposable package snapshots received 2.9.0 version metadata.

## Package

The [runner](../../../../tools/release/candidate.py) compared both clean builds byte for byte. An independent build pair had the same ZIP and manifest digests. The ZIP integrity check passed. All 143 file hashes matched the manifest and the expected source, including the temporary metadata. No test site, private session, test code or planning file was in the package. The migration guide had no broken relative links inside the ZIP.

| File | Bytes | SHA-256 |
| --- | ---: | --- |
| `gigpress-2.9.0.zip` | 637959 | `86bcbfb693b0a2ce07f173e30692715a237f315cff2a111dd18604177db93513` |
| `gigpress-2.9.0.manifest.json` | 14450 | `5fd91e8829250437bc3b2a67ebba55b7eb0c9c671a91395d8f6351782ab8a19f` |

The initial local run on `657d022` was stopped after package inspection found a link to a repository-only file and a Google link check exposed an extra character. Its test sites were removed. The corrected build started from an empty results directory with two workers. No results were carried forward.

## Public shows and calendars

- Each of 16 complete hardening jobs required all 66 date, label and output checks and all 17 revision and paging checks. The [release validator](../../../../tools/release/matrix.py) required true values in the source cases and exact totals in the report. All 39 release-tool unit tests passed, including incomplete and malformed evidence.
- All 9 complete publishing jobs retained 29 layout and template assertions, 19 native block assertions and 26 visitor filtering assertions per job. Calendar and feed cases also passed. [Time comparisons](27-TRANSITIONS.md) used the same runtime images and extracted files.
- Both [visitor installations](27-UI-REVIEW.md) retained the earlier organizer workflows and passed `public_timezones_browser`. Each followed a filtered subscription across bulk edits, date changes and Undo. The visitor then read nine shows on each of four pages and downloaded a cancellation by keyboard from every surface offering calendar actions. These tests read Google URLs locally.
- The [query case](../../../../tests/compat/public-feeds.php) on WordPress 7.1.5 took 58 pages to traverse 5,783 of 6,100 rows. It returned every eligible row once, with at most 100 per page. Peak memory was 46.5 MiB. No new index was required by the fixture.
- The [50,000-show archive](../../../../tests/compat/hardening-archive-bench.php) on WordPress 7.1.3 took 44.49 seconds for the initial identity snapshot. Streaming 45,454 eligible events took 43.56 seconds. Peak memory was 95.5 MiB under a 128 MiB limit. These are local component timings. The compatibility report records the full job durations.

An [independent comparison](27-HTTP.md) on two additional installations verified the public downloads, event links, RSS timestamps, structured data and unchanged HTTP responses for the same nine shows. These checks are supplemental to the 129 jobs.

## Earlier workflows

The [upgrade checks](../../../../tests/compat/updates/site.php) used the original 2.4.5 installation, manual replacement with the pinned 2.8.0 and native update to the private ZIP. The [preference checks](../../../../tests/compat/updates/preferences.php) retained the original shortcode, block and theme override, organizer settings, CSV mapping, calendar and listing presets, pending review comparisons and calendar IDs.

| WordPress | PHP | Mode | Calendar IDs retained | Published listings | Theme override |
| --- | --- | --- | ---: | --- | --- |
| 7.0.9 | 8.6.1 | single | 52 | Passed | Passed |
| 7.0.9 | 8.6.1 | network | 52 | Passed | Passed |
| 7.1.5 | 8.3.38 | single | 52 | Passed | Passed |
| 7.1.5 | 8.3.38 | network | 52 | Passed | Passed |

All 16 hardening jobs also retained the 31 Phase 25 clock checks. Each of 9 administration jobs checked 46 entry and six list cases plus 11 new schedule, 14 bulk and seven move checks from Phase 26. The nine full CSV jobs each checked 18 international transfer assertions.

The [spreadsheet check](../../../../tools/release/spreadsheet.py) used `LibreOfficeDev 26.8.0.0.alpha0 2c87e51eeaa2b413ff4ae097b2705eea1995d8e5`. The 23-column export, mapping and fresh-site comparison retained `b57416f5b6724e963c0d8e856a6327f2020bd66889da867c9ec30f7441c56132`. The 24-column export and re-export retained `3aff676d4da52d8e2cd01d9c11d5268af149b95c8b11a05aaac3abf823d3d05b`. Calc found no formulas. The timezone fixture imported four rows, rejected two, identified one conflict and left one unselected. The separate selection limit test covered 5,000 rows.

## Diagnostics and limits

The supported matrix used PHP 8.3.38, 8.4.29, 8.5.14, 8.6.1. PHP 8.2 tested the minimum version guard. Three WordPress 7.0 jobs with PHP 8.6.1 each recorded one core constructor notice in `pomo/streams.php` and 355 core `spl_object_hash()` deprecations in `plugin.php`. These match the [baseline](../25-timezone-foundations/25-BASELINE.md). The plugin diagnostic checks passed.

To reproduce, use the [release setup](../../../../docs/releasing.md), the [public timezone guide](../../../../tests/compat/README-public-timezones.md) and `python3 -B tools/release/candidate.py --rehearse 2.9.0 --jobs 2 --output <new-private-directory>` at the exact source revision above. The observed run used a cache of verified archives and images. The results omit local session paths and credentials. No approval bundle, tag or release was created. The full tour, client observations and release qualification remain in [Phase 28](27-HANDOFF.md).
