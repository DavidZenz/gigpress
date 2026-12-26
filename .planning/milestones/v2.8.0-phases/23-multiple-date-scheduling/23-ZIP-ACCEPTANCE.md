# Phase 23 installed ZIP acceptance

**Passed December 26, 2026** · [129/129 compatibility jobs](23-RESULTS.json) · 37/37 offline release tests · 2 matching builds · 4 upgrade sites

The [candidate tool](../../../../tools/release/candidate.py) rehearsed 2.8.0 in a detached clean checkout at `37691153e89d7bb6bc7272b33a716bad707e9950`. The two independent builds produced identical archives and manifests. The only temporary version overrides were `gigpress.php`, `readme.txt` and `changelog.txt`. The tracked plugin and pinned upgrade baseline remain 2.7.1. No release, tag or publication bundle was created.

| Artifact | SHA-256 |
| --- | --- |
| ZIP, 136 files and 614,841 bytes | `ddcc5289a31ea569392fe9b84b6851a52e436d6dc3dee4fcfda593a92cc2f5db` |
| Manifest | `87e66abe3f4cfb807d8ecf5f4de343a09c022cb5f47b3142859f57cb4babfce1` |
| [Compatibility report](23-RESULTS.json) | `3a2528ebf72ec2e23367b0bb4617aa0da70f8949536d2e6203b1de7de8dc93b3` |

An independent byte comparison matched every packaged file against both its manifest hash and the committed source with those three overrides. The ZIP had no duplicate paths, test files, planning records or development tools. The [matrix validator](../../../../tools/release/matrix.py) accepted the report for the exact revision and both digests. The 129 expected job names match the [previous rehearsal](../22-bulk-editing/22-RESULTS.json).

## Rehearsal history

The initial attempt at `5e05c2a` passed 125 jobs. The block and visitor scripts on both sites looked for an absent default Chromium instead of using the configured executable. The [browser setup](../../../../docs/releasing.md#rehearse-locally) now supports both paths consistently. The final clean run at `3769115` started from an empty output directory. Both artifacts matched the first build byte for byte. All 129 job results come from the final run with Chromium 149.0.7827.55. A separate run repeated the two block and two visitor jobs with Playwright 1.58.2 and its default Chromium 145.0.7632.6. All four passed with the same ZIP and manifest.

## Installed behavior

- WordPress 7.0.9 and 7.1.5 on PHP 8.3.38 verified every installed file. Each visitor job exercised [Shows](../../../../tests/compat/show-management.cjs), [bulk editing](../../../../tests/compat/bulk-editing.cjs), [visitor filters](../../../../tests/compat/visitor-filters.cjs) and [multiple dates](../../../../tests/compat/multiple-date-scheduling.cjs) in order. The new workflow ran with JavaScript off and on. Both sites separately passed the installed native block check.
- Scheduling Fridays from March 5 through May 28, 2027, excluding April 2, produced 12 independent two-day performances. The fourth used another venue and an unspecified time. Changing its price from €35 to €42 left the fifth at €35 with its original dates and time. Reopening private history returned the same 12 edit links. A competing insert produced one saved date and one skipped date.
- Single-site and network upgrades on WordPress 7.0.9 with PHP 8.6.1 and WordPress 7.1.5 with PHP 8.3.38 moved from 2.4.5 to verified 2.7.1 and then through the native updater to the rehearsal. Each [upgrade test](../../../../tests/compat/updates/browser.cjs) verified preserved data, a reusable CSV profile and calendar preset, 52 calendar identifiers and failure recovery.
- The [spreadsheet comparison](../../../../tools/release/spreadsheet.py) passed on three disposable sites with LibreOfficeDev 26.8.0.0.alpha0. All 23 fields survived. Formula count was zero. The sparse selection exercise used 5,000 rows. The original and mapped CSV hashes matched at `b57416f5b6724e963c0d8e856a6327f2020bd66889da867c9ec30f7441c56132`.

## Supplemental installed checks

These local checks extended the [browser procedure](../../../../tests/compat/ADMIN-BROWSER.md#multiple-dates-acceptance) on two fresh installations of the same ZIP. They are separate from the 129 jobs.

- With JavaScript off and on, paste January 1 through April 9, 2032 in reverse order. Set a three-day length and midnight start. Override the last start to 23:59:59. Each of four independent runs stored 100 distinct dates and IDs, 99 midnight starts and the final override. February 29 ended on March 2. History reopened the same 100 edit links. Re-entering the dates initially skipped 99, then skipped all 100 after the last override matched. There was no Create button. Database counts remained at 100 per run.
- On 7.0.9, switch the site to Europe/Vienna and enable automatic post creation for ordinary shows. Enter March 27, October 31 and November 7, 2027 with two-day lengths at 02:30. Confirmation stayed unavailable until correcting both the nonexistent March 28 end time and repeated October 31 start. Database readback in both script modes gave 01:45, 03:15 and 02:30 respectively. All six shows had no related post, and the post count remained four.
- The [interface review](23-UI-REVIEW.md) covers 364 layout combinations, 28 automated accessibility scans and keyboard navigation. The temporary sites recorded zero plugin PHP diagnostics and were removed with their volumes.

## Diagnostics

Three WordPress 7.0 jobs on PHP 8.6.1 recorded the same two core deprecations and counts as the previous rehearsal. Each recorded one constructor return in `pomo/streams.php` and 346 calls to `spl_object_hash()` in `plugin.php`. No plugin diagnostic failed. The saved report was checked for local sessions, credentials, nonces and form tokens.
