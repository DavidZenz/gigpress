# Phase 26 installed checks

The [complete report](26-RESULTS.json) records 129 passing jobs, no failures and no missing jobs. This was a local rehearsal on commit `03944daa43c8928ecc419f8e83ce53f177ed92b1`. The public release remains [2.8.0](../25-timezone-foundations/25-BASELINE.md). Only the disposable build snapshots used 2.9.0 metadata.

## Build and verification

[The candidate runner](../../../../tools/release/candidate.py) built two independent copies from the clean commit. Both archives and manifests matched byte for byte. The ZIP passed its integrity check. All 142 runtime files matched the manifest and corresponding source, allowing the temporary version metadata. The [matrix validator](../../../../tools/release/matrix.py) accepted the exact code revision, package digests, pinned baseline, runtime identities and complete job inventory.

| Private test file | Bytes | SHA-256 |
| --- | ---: | --- |
| `gigpress-2.9.0.zip` | 636423 | `7068367e6d844adae9919944fdba97e0d57e5be0f1f4ad69095b892a67f17658` |
| `gigpress-2.9.0.manifest.json` | 14356 | `b880db3d6da0cbd99a78f6bc767d35cbb72d36ae742a8d9736a11953510aea5b` |

## Upgrading existing sites

Each site started on 2.4.5, used WordPress ZIP replacement to reach the pinned 2.8.0 release and exercised the native update to the test ZIP. The [fixture](../../../../tests/compat/updates/fixtures.py) verified the inputs. [The site check](../../../../tests/compat/updates/site.php) compared installed files, settings, the pending import, every original row, calendar state and starts on a manual +05:45 site. The plugin-owned schema changed from 1.6 to 1.7 with empty show and venue timezones. The installed venue form could set a named default, change it and clear it.

| WordPress | PHP | Mode | Calendar IDs retained | Review comparisons retained | Result |
| --- | --- | --- | ---: | ---: | --- |
| 7.0.9 | 8.6.1 | single | 52 | 28 | PASS |
| 7.0.9 | 8.6.1 | network | 52 | 28 | PASS |
| 7.1.5 | 8.3.38 | single | 52 | 28 | PASS |
| 7.1.5 | 8.3.38 | network | 52 | 28 | PASS |

The 26 shows include midnight, a second-accurate time and 24 entries with unspecified times. The first two calendar values remained `20320505T181500Z` and `20320506T141517Z`. All 24 unspecified starts stayed `20320506`. The 52 identifiers per installation cover both original subscriptions. [Preferences and published pages](../../../../tests/compat/updates/preferences.php) retained the saved CSV mapping, calendar and listing presets, show preferences, original block, shortcode and theme override. The same fixture compared each show's review value, the bulk destination and the scheduled venue across the update. A rejected ZIP left the old installation usable and a valid retry succeeded.

## Coverage in the existing 129 jobs

- All 16 hardening jobs checked 31 existing timezone assertions each. All 9 administration jobs checked 46 entry and six list assertions each. The two installed [browser runs](26-UI-REVIEW.md) exercised entry, corrections, per-venue copy, date moves, Undo, exact UTC previews and both download choices, with and without JavaScript. The nine upgrade-preservation jobs covered fresh, historical and interrupted installs. The report records the full WordPress archive and image pins.
- The [spreadsheet check](../../../../tools/release/spreadsheet.py) retained 23 fields across 3 sites with 0 formulas and 5,000 selected rows. This run used `LibreOfficeDev 26.8.0.0.alpha0 2c87e51eeaa2b413ff4ae097b2705eea1995d8e5`. A second file retained 24 columns across 2 more sites. Calc preserved every nonempty text cell and produced no formulas. The first new site imported 4 shows, rejected 2 bad rows, identified 1 conflict and left 1 ready row unselected.
- All 9 complete administration jobs required 11 schedule, 14 bulk and seven move checks for Phase 26. All 9 complete CSV jobs required 18 additional checks for both formats. Each installed visitor job verified `international_tours_browser`.
- The unchanged 23-column export and the mapped re-export shared `b57416f5b6724e963c0d8e856a6327f2020bd66889da867c9ec30f7441c56132`. The 24-column export and its independent re-export shared `3aff676d4da52d8e2cd01d9c11d5268af149b95c8b11a05aaac3abf823d3d05b`.
- The [regression inventory](../../../../tools/release/matrix.py) also retained existing publishing, calendar, large archive, updater and minimum-runtime checks. PHP 8.2 is diagnostic. The supported matrix used 8.3.38, 8.4.29, 8.5.14, 8.6.1.

## Diagnostics

Three WordPress 7.0 jobs on PHP 8.6.1 reported core deprecations. Each recorded one constructor return in `pomo/streams.php` and 355 calls to `spl_object_hash()` in `plugin.php`. These are the two notices seen in the [2.8.0 baseline](../25-timezone-foundations/25-BASELINE.md). The plugin diagnostic checks passed. The report excludes private session files, passwords, nonces and local workstation paths.

## Interrupted attempt

A prior run on the same commit finished with 89 passes and 40 interrupted jobs after the local Docker connection went away. Three stopped disposable projects were removed and their cleanup verified. The accepted report comes from a new 129-job run with two workers. Its ZIP and manifest were byte-identical to those in the first attempt. No jobs were carried forward.

## Reproduce

On the exact source commit above, follow the [local rehearsal instructions](../../../../docs/releasing.md) and [fixture setup](../../../../tests/compat/README-international-tours.md). Run `python3 -B tools/release/candidate.py --rehearse 2.9.0 --jobs 2 --output <new-private-directory>`. This run used the local cache of pinned images and verified archives. Keep private session files out of the evidence. Final tour and client validation remain in Phase 28. No approval bundle was produced.
