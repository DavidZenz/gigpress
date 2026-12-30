# Phase 32 installed qualification

At `5e010ca03e66e1e193091c6c9d925bbbcf8ad503`, **131 of 131 jobs passed**. The [compatibility report](32-RESULTS.json) has no failed or missing jobs. It retains all 129 names from the [Phase 31 run](../31-scheduled-announcements/31-RESULTS.json) and adds `publication-7.0.9` and `publication-7.1.5`. The two new jobs are also part of source compatibility CI.

## Build and installation

The [candidate tool](../../../../tools/release/candidate.py) ran from a clean clone. Two independent Git exports produced byte-identical ZIP and manifest files using temporary 2.10.0 metadata. The [manifest](32-MANIFEST.json) matched all 155 packaged files. An independent check compared 152 files directly to source and the remaining three to the temporary plugin header and release text. The archive contained no clock fixture, synthetic performance, test harness or planning material. Both digests match the Phase 31 rehearsal. The tracked plugin remains at 2.9.0.

| Artifact | Bytes | SHA-256 |
| --- | ---: | --- |
| `gigpress-2.10.0.zip` | 669300 | `6c3de618726b34a3b6c46f8c9b15ccbbf783423131d4c6a8b6a25fd1b313c274` |
| `gigpress-2.10.0.manifest.json` | 15660 | `ba1261d8aa867df784d2279fd873398393387dbce800df50fb3b48438a5684f9` |

The previous release was [pinned to 2.9.0](../../../../tools/release/baseline.json). Its ZIP digest was `153ce45ff2477e85c0682221459209501aec38ddf9509bf12685e1311bdaf330` and its manifest digest was `fa200fe8735997d666d97d9d5885049bfb76eb913dbc77a1e779a248b8e722e7`. All five core archives matched their expected hashes. The native block, visitor, publication and upgrade jobs used the actual candidate archive. The other jobs used the tested checkout.

## One tour, one deadline

The [browser journey](../../../../tests/compat/publication-tour.cjs) downloaded the 24-column template. A contributor with management access imported 30 private dates, selected all three pages, previewed them and edited one price. The preview was private, non-storable and excluded from indexing. Two other sessions could not reuse it. A publisher reviewed the same IDs in order, changed a venue, postponed the group by a day and cancelled a separate pending announcement. Changing the site timezone to Auckland left the announcement instant intact.

| UTC in 2027 | Fresh origin result on each site |
| --- | --- |
| June 30, 08:00 | Baseline, draft import, private edit and scheduling each showed one public performance for the artist. Draft changes left public validators and bodies unchanged. |
| July 1, 08:00 | The superseded deadline revealed nothing new. |
| July 2, 07:59:59 | The 30 tour dates remained absent. A multi-page response spanning the deadline kept its original body and validator. |
| July 2, 08:00:00 | The next conditional GET returned 200 with all 30 dates plus the control. No administrative visit, CLI read or WP-Cron task intervened. |
| July 10, 12:00 | The artist still had 31 public events. Moving one and cancelling another changed one revision each. The two private controls remained absent. |

The [signed-out observer](../../../../tests/compat/publication-origin.cjs) checked the theme override, shortcode, native block, sidebar, JSON-LD events, visitor filters, RSS, individual downloads and each subscription. It compared GET and HEAD revalidation, route-specific event identities, status and time. The two runs included 222 individual download requests. All 33 shows were checked on each side of the boundary. The 105 tied paging controls and the last two of three tied past rows remained eligible in the broad feeds. A private tour-only feed returned 404 until publication.

The original visitor jobs independently repeated administration with scripts on and off, both CSV exports and the first fresh listing or feed request. [Live readers](32-CLIENTS.md) verified the subscriber view in Los Angeles and Auckland.

## Native upgrade and recovery

All four sites uploaded the 2.9.0 ZIP over 2.4.5, rejected an incomplete ZIP and retried through the native updater. Each preserved activation, all original shows, relationships, clocks, presets, mappings, preferences, review fingerprints, both pages and the theme override. The [two pending reviews](../../../../tests/compat/updates/pending.php) belonged to different owners and versions. Each confirmed exactly once as a draft. An attempted publication override and token replay failed. Both new downloads contained zero events.

| WordPress | PHP | Site | Original public shows | Recovered drafts | Distinct route UIDs | Subscription reads |
| --- | --- | --- | ---: | ---: | ---: | ---: |
| 7.0.9 | 8.6.1 | single | 26 | 2 | 78 | 32 |
| 7.0.9 | 8.6.1 | network | 26 | 2 | 78 | 32 |
| 7.1.5 | 8.3.38 | single | 26 | 2 | 78 | 32 |
| 7.1.5 | 8.3.38 | network | 26 | 2 | 78 | 32 |

Each site had 26 events per route, 52 regular and stable identifiers combined, and 78 distinct UIDs across four routes because the filtered calendar shares the all-dates identities. The 24 reads before and through upgrade were followed by eight more after confirming both drafts. The [separate twelve-date journey](32-CLIENTS.md#earlier-subscriptions) also passed the full transfer and re-export.

## Runtimes and spreadsheets

The [measurements](32-MEASUREMENTS.json) include 98 runtime cells, the 50,000-row archive exercise and five equal traversals of 5,783 eligible rows across 58 pages. No page exceeded 100 rows or repeated a row. The 45,454-event stream and snapshot stayed within 128 MiB. These timings describe one local run.

The matrix used WordPress 7.0.7, 7.0.9, 7.1.2, 7.1.3 and 7.1.5 with PHP 8.3.38, 8.4.29, 8.5.14, 8.6.1, MariaDB 11.4.5 and Chromium 159.0.8154.112. PHP 8.2 was used only for the floor check. All 179 PHP files passed lint on four supported builds, each with 61 CSV mapping assertions. WordPress 7.0 under PHP 8.6.1 reported the same two core deprecations in 3 jobs as in Phase 31. They came from `wp-includes/pomo/streams.php` and `wp-includes/plugin.php`. No GigPress error was waived.

[Calc acceptance](../../../../tools/release/spreadsheet.py) used `LibreOfficeDev 26.8.0.0.alpha0 2c87e51eeaa2b413ff4ae097b2705eea1995d8e5`. It checked 5,000 selected rows, three original-format sites and two timezone-format sites. The latter imported four rows, rejected two, identified one conflict and left one unselected. Both formats produced zero formulas.

| Format | Matching export and round-trip SHA-256 |
| --- | --- |
| 23 columns | `b57416f5b6724e963c0d8e856a6327f2020bd66889da867c9ec30f7441c56132` |
| 24 columns | `3aff676d4da52d8e2cd01d9c11d5268af149b95c8b11a05aaac3abf823d3d05b` |

## Reproduce

Follow the [reader and rehearsal instructions](../../../../tests/compat/README-calendar-acceptance.md#run-both-subscribed-clients) from a clean clone. Use the same verified pins, three workers and `--rehearse 2.10.0`. Then run the [three replay commands](32-CLIENTS.md#replay). The output directory contained only the installation archive, manifest and compatibility report. Release validation refused the rehearsal as publication evidence. The archive is disposable. [Next steps](32-HANDOFF.md) require a separate milestone audit and release decision.
