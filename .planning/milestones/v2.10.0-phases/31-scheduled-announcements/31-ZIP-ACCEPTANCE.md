# Phase 31 installed acceptance

All 129 jobs passed at `52b94b76a15728ac2dfe309aab1ca5749e55492b`. The [machine-readable report](31-RESULTS.json) contains the expected inventory, 129 completed results, no failed jobs and no missing jobs.

## Candidate and baseline

The [local rehearsal](../../../../tools/release/candidate.py) built two independent packages with temporary 2.10.0 metadata. Both builds agreed. The package check recomputed all 155 file hashes and compared the manifest with the source inventory. The ZIP contains the five new announcement files and no test clock, test harness or planning files. No approval bundle was created. The repository version remains 2.9.0.

| File | Bytes | SHA-256 |
| --- | ---: | --- |
| `gigpress-2.10.0.zip` | 669300 | `6c3de618726b34a3b6c46f8c9b15ccbbf783423131d4c6a8b6a25fd1b313c274` |
| `gigpress-2.10.0.manifest.json` | 15660 | `ba1261d8aa867df784d2279fd873398393387dbce800df50fb3b48438a5684f9` |

The pinned 2.9.0 archive has SHA-256 `153ce45ff2477e85c0682221459209501aec38ddf9509bf12685e1311bdaf330`. Its manifest has SHA-256 `fa200fe8735997d666d97d9d5885049bfb76eb913dbc77a1e779a248b8e722e7`. The five cached core archive hashes matched the [compatibility baseline](../../../../tools/release/baseline.json).

## Announcement at the origin

[Installed Chromium checks](../../../../tests/compat/announcements.cjs) used a publisher, a contributor and a signed-out visitor with no cookies. WordPress 7.0.9 and 7.1.5 passed with JavaScript enabled and disabled. The [fixture](../../../../tests/compat/fixtures/announcements.php) created the draft performances on an isolated site. The clock advanced only through that fixture. WP-Cron stayed disabled.

The publisher checked 30 drafts on three pages, corrected a missing time and reviewed an explicit repeated occurrence. The final selection used one deadline. A contributor made a separate private copy. The publisher reviewed a venue change for the fourth date, kept its Vienna performance clock and postponed the group by a day. A different announcement for a single show was cancelled. The site timezone changed from Europe/Vienna to Pacific/Auckland.

| Fresh request or action | Verified outcome for the selected artist |
| --- | --- |
| July 1, 2027 at 08:00:00 UTC, the original deadline | Only the unrelated public control appeared. |
| July 2 at 07:59:59 UTC | All 30 shows stayed private. The unchanged conditional requests returned 304. The tour-only filter had no public match. |
| A feed crosses the deadline during its first database page | The page marker verified at least two queries. The response kept its original validator. More than 100 public control dates forced paging, including ties on date and time. |
| July 2 at 08:00:00 UTC, 10:00 in Vienna | The next conditional calendar request returned 200 with all 30 dates plus the control. There was no intervening admin, CLI or cron request. In the other script mode the first fresh page showed the complete selection. |
| July 10 after a quiet interval | The same 31 public dates were present. The separate cancelled announcement, unrelated draft and copy were still private. The reads left the show rows unchanged. |

The shortcode, server-rendered block and JSON-LD showed the expected shows and event times. Vienna, London and New York performances retained 20:00 local time. Their corresponding UTC times were 18:00, 19:00 and 00:00 the following day. RSS, individual downloads, the regular, all-dates, stable and filtered calendars, event identities, conditional GET and HEAD and both CSV exports agreed with the respective filters. The public control remained visible throughout. The 23-column export matched the 24-column file after removal of the timezone column.

## Required server checks

| Suite | Checks per run | Full runs | Executions |
| --- | ---: | ---: | ---: |
| `administration-workflows` | 58 | 9 | 522 |
| `hardening` | 4 | 16 | 64 |
| Total | 62 | 25 | 586 |

The [validation map](31-VALIDATION.md) records rollback on incomplete writes, changed destinations, a deadline during a transaction, stale confirmation, an old Undo after cancellation, deletion cleanup and the timezone checks. The prior publication and draft management suites contributed 1,381 and 574 additional executions respectively. All 45 offline release tests passed.

## Installed upgrades

Each site installed 2.4.5, replaced it with 2.9.0 and took the native update to the local package. The [upgrade checks](../../../../tests/compat/updates/site.php) covered existing shows, review fingerprints, site preferences, clocks, presets, mappings, public output and template overrides. Pending legacy imports remained private. The [browser checks](../../../../tests/compat/updates/browser.cjs) repeated copy, preview and publication after the upgrade.

| WordPress | PHP | Mode | Original calendar IDs | Private legacy import | Copy, preview and publication |
| --- | --- | --- | ---: | --- | --- |
| 7.0.9 | 8.6.1 | network | 52 | PASS | PASS |
| 7.0.9 | 8.6.1 | single | 52 | PASS | PASS |
| 7.1.5 | 8.3.38 | network | 52 | PASS | PASS |
| 7.1.5 | 8.3.38 | single | 52 | PASS | PASS |

## Spreadsheets

The [spreadsheet check](../../../../tools/release/spreadsheet.py) ran `LibreOfficeDev 26.8.0.0.alpha0 2c87e51eeaa2b413ff4ae097b2705eea1995d8e5`. It exercised 5,000 selected rows, three sites for the original format and two sites for the timezone format. Four zoned shows were imported, two rejected, one identified as a conflict and one left unselected. No formulas were created.

| Format | SHA-256 of matching files |
| --- | --- |
| 23 columns | `b57416f5b6724e963c0d8e856a6327f2020bd66889da867c9ec30f7441c56132` |
| 24 columns | `3aff676d4da52d8e2cd01d9c11d5268af149b95c8b11a05aaac3abf823d3d05b` |

## Runtime and scope

The rehearsal used WordPress 7.0.7, 7.0.9, 7.1.2, 7.1.3, 7.1.5, PHP 8.3.38, 8.4.29, 8.5.14, 8.6.1 and MariaDB 11.4.5. The separate PHP 8.2 check covered the unsupported floor. All 177 tracked PHP files passed lint on the four supported builds. Each also passed 61 CSV mapping assertions. The report records 2 distinct WordPress core deprecations across 3 jobs. They concern `wp-includes/pomo/streams.php` and `wp-includes/plugin.php`. No plugin diagnostic was waived.

The [review](31-REVIEW.md) documents findings resolved before this run. Caches and subscribers may obtain new content later than the origin. [Phase 32](31-HANDOFF.md) covers the whole milestone journey and release qualification.
