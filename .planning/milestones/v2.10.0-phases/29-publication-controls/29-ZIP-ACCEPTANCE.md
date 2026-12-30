# Phase 29 installed acceptance

All 129 jobs passed on the clean implementation revision `8a3ea49ae033dc66a35ed282f549c6973a98e940`. No job was missing. The [machine-readable results](29-RESULTS.json) have SHA-256 `bf51b0818e0f30328aa27b8528be02e012e4c6152ae951d651738fe15495822c`. The installed version was synthetic. The tracked plugin and [published release](https://github.com/DavidZenz/gigpress/releases/tag/2.9.0) remain at 2.9.0.

## Package and baseline

The [candidate runner](../../../../tools/release/candidate.py) created two separate snapshots, changed the temporary version metadata and built the ZIP and manifest twice. Both pairs matched byte for byte. A separate read verified ZIP integrity, every one of the 146 runtime files against the manifest and the manifest against the checkout with only the rehearsal overrides. The [validator](../../../../tools/release/matrix.py) accepted the inventory, source revision, runtime pins, baseline, package digests and evidence from all jobs. The output directory contained the report and the following two temporary files.

| File | Bytes | SHA-256 |
| --- | ---: | --- |
| `gigpress-2.10.0.zip` | 647213 | `c42a1a85f9854afcf279a60159eb963c8f5a4f3e82e22138f4706641b4e211ef` |
| `gigpress-2.10.0.manifest.json` | 14747 | `4ff297c5ee60f71709a78898abba66a2604c1b5173de479e4d1c1775a6315f27` |

The two local 2.9.0 files matched the [approved baseline](../../../../tools/release/baseline.json). The ZIP had SHA-256 `153ce45ff2477e85c0682221459209501aec38ddf9509bf12685e1311bdaf330`. Its manifest had SHA-256 `fa200fe8735997d666d97d9d5885049bfb76eb913dbc77a1e779a248b8e722e7`. No approval bundle, tag, remote update or release was created.

## Installed upgrades

All four sites installed 2.4.5, used WordPress ZIP replacement to reach 2.9.0 and took the native update to the rehearsal package. [The site checks](../../../../tests/compat/updates/site.php) compared installed files, settings, review values, the pending import and original records. Upgrading schema 1.7 to 1.8 kept the old 26 shows published. Separate [migration cases](../../../../tests/compat/upgrade-preservation-migrations.php) checked Trash, interrupted upgrades, the private default, recovery and an unexpected default.

| WordPress | PHP | Mode | Original calendar IDs | Save, change, publish |
| --- | --- | --- | ---: | --- |
| 7.0.9 | 8.6.1 | single | 52 | PASS |
| 7.0.9 | 8.6.1 | network | 52 | PASS |
| 7.1.5 | 8.3.38 | single | 52 | PASS |
| 7.1.5 | 8.3.38 | network | 52 | PASS |

Each installation retained 52 original calendar IDs across the two original subscriptions. The broader four-route comparison made 24 reads and covered 78 distinct identifiers. The saved CSV profile, calendar and listing presets, show preferences, original pages, timezone behavior and theme override remained intact.

In each [upgrade browser](../../../../tests/compat/updates/browser.cjs), the existing public editor offered **Update public show**. The user saved a new show for September 11, 2036 at 19:30:18 in Vienna, reopened it and marked it sold out. A signed-out visitor saw the same original listings after both private saves. Publication added exactly one row to each page with the original ID, status and clock.

## Publication checks

The [required tests](../../../../tools/release/matrix.py) include 113 named publication checks in three suites. Across the complete runs they executed 1,381 times. These counts exclude the browser and migration checks.

| Suite | Checks per run | Runs | Executions |
| --- | ---: | ---: | ---: |
| `administration-workflows` | 56 | 9 | 504 |
| `csv-workflows` | 5 | 9 | 45 |
| `hardening` | 52 | 16 | 832 |

- Both [visitor workflows](../../../../tests/compat/publication.cjs) used Chromium 159.0.8154.112 with JavaScript enabled and disabled. A contributor, a publisher and an anonymous visitor exercised the shared draft, linked post, visibility, time preview, cancellation, Trash and Undo. The [interface review](29-UI-REVIEW.md) records the supplementary 15-width and accessibility checks.
- With identity encoding, conditional reads of RSS, upcoming, all-dates and stable calendars returned 304 with an empty body after draft edits and 200 with a changed validator after publication. Separately, the decoded compressed RSS response stayed byte-identical while private and changed on publication. [The handoff](29-HANDOFF.md) explains the server's compressed validator behavior.
- All nine public-publishing jobs passed 29 listing checks, 19 block checks and 26 visitor checks apiece. All nine upgrade-preservation jobs passed. The supported WordPress 7.0.9 and 7.1.5 lines ran with PHP 8.3.38, 8.4.29, 8.5.14 and 8.6.1 and MariaDB 11.4.5. The inventory includes older WordPress 7.0.7, 7.1.2 and 7.1.3 fixtures. PHP 8.2 is diagnostic only.

## Spreadsheet and release tooling

The [spreadsheet check](../../../../tools/release/spreadsheet.py) ran with LibreOfficeDev 26.8.0.0.alpha0. Neither format produced formulas. The 23-field workflow covered three sites and a 5,000-row selection. The mapped export matched the original. The 24-field timezone workflow covered two sites. It imported four rows, rejected two, identified one conflict and left one unselected. Its re-export also matched.

| Format | Original and re-export SHA-256 |
| --- | --- |
| 23 fields | `b57416f5b6724e963c0d8e856a6327f2020bd66889da867c9ec30f7441c56132` |
| 24 fields | `3aff676d4da52d8e2cd01d9c11d5268af149b95c8b11a05aaac3abf823d3d05b` |

All 45 release-tool unit tests passed separately, including validation of required publication evidence. The [code review](29-REVIEW.md) records corrections found during rehearsals. At `05f6e74`, 127 jobs passed and both visitor runs detected the status-label regression. The corrected visitor sequence also exposed a public timezone fixture that relied on the old default. After both corrections, `22a71a0` passed all 129 jobs. Four new theme tests then exposed a separate problem with private directory names. The final run repeated all 129 jobs, including those four assertions. Compared with the intermediate build, only `gigpress.php` and five admin files changed inside the ZIP.

## Diagnostics and reproduction

3 WordPress 7.0 jobs on PHP 8.6.1 recorded the two known core deprecations, a constructor return in `pomo/streams.php` and `spl_object_hash()` in `plugin.php`. Each of these jobs recorded one constructor return and 367 calls to the deprecated function. No GigPress diagnostic failed. The report excludes private browser sessions, local workstation paths and credentials.

On the exact source revision above, follow the [rehearsal instructions](../../../../docs/releasing.md) and [browser setup](../../../../tests/compat/ADMIN-BROWSER.md). Use a new output directory. The local run used the pinned images and a cache of verified archives.

```sh
rtk proxy python3 -m unittest discover -s tools/release -p 'test_*.py'
rtk proxy python3 -B tools/release/candidate.py --output dist/phase-29-rehearsal --rehearse 2.10.0 --jobs 3
```

Phase 32 will qualify the complete announcement workflow and the release candidate after the remaining features are implemented.
