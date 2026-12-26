# Phase 24 installed ZIP acceptance

**Passed December 26, 2026** · [129/129 compatibility jobs](24-RESULTS.json) · 38/38 release tests · 2 matching builds · 4 upgrade sites · 128 calendar client refreshes

The [candidate tool](../../../../tools/release/candidate.py) rehearsed 2.8.0 at clean source `7f57a6dd79e3e3ee5af92faa2e7146524110ff51`. It built two independent exports from Git and compared both ZIPs and both manifests byte for byte. The temporary version edits applied only to `gigpress.php`, `readme.txt` and `changelog.txt` in the exports. The tracked plugin and verified baseline remain at 2.7.1. No approval bundle, release tag or deployment was created.

| Artifact | SHA-256 |
| --- | --- |
| ZIP with 140 files and 623,822 bytes | `444116ba496f0fef29119e49f3b0bee02c60549a97582259b70e83aaf5085815` |
| Manifest | `82da344a183e553bf3cb537afc4888c747588019017c023a5e95e090d77488bf` |
| [Compatibility report](24-RESULTS.json) | `ef7a78e37d65854cff95e4dedee4578f6ab722adadef32f86e88e72e20c8d3d8` |

An independent byte comparison checked every file against the manifest and the committed source with those three overrides. All four rescheduling modules were present. There were no duplicate paths. The archive had the expected plugin inventory, with no tests, planning or development tools. The [matrix validator](../../../../tools/release/matrix.py) accepted the exact source, ZIP and manifest. The expected job list matched [Phase 23](../23-multiple-date-scheduling/23-RESULTS.json).

## Rehearsal history

The earlier run at `042c93c` passed all 129 jobs with Chromium 149.0.7827.55. [Review](24-REVIEW.md) identified additional calendar bounds, wording and regression checks. The new run at `7f57a6d` started in a fresh output directory with Playwright 1.58.2 and Chromium 145.0.7632.6. Only five packaged files changed between rehearsals, all in the administration code. All observations below refer to the second run unless explicitly identified as supplemental.

## Twelve-date tour on the installed ZIP

Both WordPress 7.0.9 and 7.1.5 ran PHP 8.3.38. The [visitor job](../../../../tools/release/matrix.py) checked the installed directory against the manifest. On each installation, the [scheduler](../../../../tests/compat/multiple-date-scheduling.cjs) created two sets of twelve independent performances, one with JavaScript off and one with it on, for separate artists. Each set contained eleven timed performances and an untimed show at the second venue. Each performance lasted two calendar days. All dates in the table are in 2027, in Europe/Vienna.

The [rescheduling exercise](../../../../tests/compat/rescheduling.cjs) began by selecting the first show and trying a seven-day shift into the second show. The preview named the existing show and offered no confirmation. After cancelling, the administrator checked three shows across two pages, corrected an invalid entry, cancelled a preview and returned to the same selection. A ten-day shift then moved the three shows. Opening the private history and choosing Undo restored the entire original snapshot. The final pass repeated the shift and used separate status edits.

| Performance in the original order | Original dates | Final dates | Final public result |
| --- | --- | --- | --- |
| 3 | March 19–20 | March 29–30 | Still 19:30 local after the clock change |
| 4 | March 26–27 | April 5–6 | Untimed, original venue override and individual price |
| 12 | May 28–29 | June 7–8 | Still 19:30 local |
| 6 | April 16–17 | Same | Cancelled |
| 7 and 9 | April 23–24 and May 7–8 | Same | Sold Out |
| 1, 2, 5, 8, 10 and 11 | Six original date ranges | Same | All fields unchanged |

The comparison used the original database IDs. Each final snapshot had exactly six changed shows and six untouched controls. All other performances, relationships and posts matched the initial snapshot. The original block and shortcode pages returned HTTP 200 on the same URLs at every stage. Anonymous visitors saw the expected IDs, start and end dates, local times, omitted time for the untimed show and status labels. Nobody republished either page.

## Subscription refresh in a calendar client

The [feed comparison](../../../../tests/compat/tour-calendars.cjs) captured the original UIDs for the regular, all-dates, stable and artist-filtered URLs. Each feed retained its own eligible set and every UID appeared once. The artist filter used the all-dates identity. The comparison checked local starts, ends, all-day exclusive ends, status and revision against the site records. The repeated download matched the first event map, including modification timestamps. Unrelated events stayed unchanged.

The [client check](../../../../tests/compat/tour-client.py) used a fresh vdirsyncer 0.21.0 profile, local calendar store and khal 0.14.1 database per subscription. The same profile subscribed to the same read-only site URL throughout the exercise. After each sync, icalendar 7.3.3 read the synced revisions and khal listed the dates, local times and cancellation status. The HTTP adapter generates local identifiers from content, so UID comparisons used the original HTTP responses. The client had no access to personal calendars.

| Stage | Revisions across the twelve shows per profile | Cancelled | Successful client refreshes |
| --- | --- | ---: | ---: |
| Original | All 12 at 0 | 0 | 32 |
| Three moved | 9 at 0, 3 at 1 | 0 | 32 |
| Undo | 9 at 0, 3 at 2 | 0 | 32 |
| Moved again and statuses changed | 8 at 0, 1 at 1, 3 at 3 | 1 | 32 |

The four URLs, two script modes and two WordPress lines gave 16 profiles. Two refreshes at each of four stages yielded 128 checks. Each returned twelve performances, including one untimed show. Cancellation advanced the revision and stayed visible. The two sold-out shows retained confirmed calendar status and unchanged calendar content. No extra occurrences or revisions appeared on the second refresh.

| WordPress | Script mode | Profiles checked | Client refreshes |
| --- | --- | ---: | ---: |
| 7.0.9 | Disabled | 4 | 32 |
| 7.0.9 | Enabled | 4 | 32 |
| 7.1.5 | Disabled | 4 | 32 |
| 7.1.5 | Enabled | 4 | 32 |

The [client procedure](../../../../tests/compat/PUBLIC-BROWSER.md#tour-calendar-subscription-acceptance) produced a separate `checks.json` in each profile. The sixteen files contained the same stage counts and sorted sequences shown above. Each file had SHA-256 `1039ff10ae7a87d54b1290953201d98c573a5fd8edfdd5749751f1f8b37bff87`. These were explicit refreshes. The check did not measure background polling or test other calendar apps.

## Upgrading existing sites

The [verified baseline](../../../../tools/release/baseline.json) was GigPress 2.7.1. The [upgrade fixture](../../../../tests/compat/updates/browser.cjs) began with 2.4.5 and installed the baseline through the WordPress ZIP upload. It prepared saved data on 2.7.1, checked an intentionally incomplete installation, then retried with the exact rehearsal archive through the native updater.

| WordPress | PHP | Single site | Network | Original calendar IDs per installation |
| --- | --- | --- | --- | ---: |
| 7.0.9 | 8.6.1 | Pass | Pass | 52 |
| 7.1.5 | 8.3.38 | Pass | Pass | 52 |

Every path preserved shows and relationships, activation, the pending CSV review, saved CSV mapping, calendar and listing presets, Shows scope and page size. The saved date mapping still gave May 4, 2036. Both original listing URLs returned the original 26 IDs in order, and all 26 rows used the retained theme template. The [preference snapshot](../../../../tests/compat/updates/preferences.php) compared page IDs, content, theme and template hash across the baseline, rejected update and successful retry.

## Compatibility coverage

- Nine administration jobs each required 48 bulk editing checks, 81 scheduling checks and 47 rescheduling checks. Sixteen full hardening jobs each required the calendar identity, permanent deletion and both uninstall checks for rescheduling. The installed browser cases included block publishing and every administration workflow on both lines. See the [interface review](24-UI-REVIEW.md) and [validation record](24-VALIDATION.md).
- Each of the nine public publishing jobs reported 87 calendar checks, 29 listing checks, 19 block checks, 18 builder checks and 26 visitor checks.
- The [spreadsheet check](../../../../tools/release/spreadsheet.py) used LibreOfficeDev Calc 26.8.0.0.alpha0. It found zero formulas and preserved all 23 fields through export, save and reimport. The original, second-site and mapped third-site exports matched byte for byte. A separate site verified selection and import of 5,000 rows without scripts. The native and mapped export digests both equalled `b57416f5b6724e963c0d8e856a6327f2020bd66889da867c9ec30f7441c56132`.

## Diagnostics

Three WordPress 7.0 jobs on PHP 8.6.1 produced exactly the previously recorded core deprecations. Each reported one constructor return in `pomo/streams.php` and 346 calls to `spl_object_hash()` in `plugin.php`. The plugin diagnostic checks passed. The report was checked for local paths, private session data and form tokens. Client profiles, temporary logins and raw site snapshots are excluded.
