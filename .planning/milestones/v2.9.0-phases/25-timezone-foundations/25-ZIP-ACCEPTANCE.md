# Phase 25 installed checks

The [complete report](25-RESULTS.json) records 129 passing jobs, no failures and no missing jobs. This was a local rehearsal on commit `11b9ca676c113d5b81379fa13874d43f80cefcc8`. The public release remains [2.8.0](25-BASELINE.md). Only the disposable build snapshots used 2.9.0 metadata.

## Build and verification

[The candidate runner](../../../../tools/release/candidate.py) built two independent copies from the clean commit. Both archives and manifests matched byte for byte. The ZIP passed its integrity check. All 141 runtime files matched the manifest and corresponding source, allowing the temporary version metadata. The [matrix validator](../../../../tools/release/matrix.py) accepted the exact code revision, package digests, pinned baseline, runtime identities and complete job inventory.

| Private test file | Bytes | SHA-256 |
| --- | ---: | --- |
| `gigpress-2.9.0.zip` | 631026 | `5b2b57b64c954182199fc8cbb30bad72407852e4fe4b65830ac9b5ff316a3bf4` |
| `gigpress-2.9.0.manifest.json` | 14261 | `be9aeb9665059583f67e0942faf08364862c88b55f458fa34b5cff603323a3a0` |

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

- All 16 hardening jobs checked 31 timezone assertions each. All nine administration jobs checked 46 entry and six list assertions each. The two installed [browser runs](25-UI-REVIEW.md) exercised both scripted and native entry. The nine upgrade-preservation jobs covered fresh, historical and interrupted installs. The report records the full WordPress archive and image pins.
- The [spreadsheet check](../../../../tools/release/spreadsheet.py) retained 23 fields across three sites with zero formulas and 5,000 selected rows. LibreOfficeDev 26.8.0.0.alpha0 used the existing format. The original and mapped re-exports shared SHA-256 `b57416f5b6724e963c0d8e856a6327f2020bd66889da867c9ec30f7441c56132`. Mixed-zone transfer is a Phase 26 requirement.
- The [regression inventory](../../../../tools/release/matrix.py) also retained existing publishing, calendar, large archive, updater and minimum-runtime checks. PHP 8.2 is diagnostic. The supported matrix used 8.3.38, 8.4.29, 8.5.14, 8.6.1.

## Diagnostics

Three WordPress 7.0 jobs on PHP 8.6.1 reported core deprecations. Each recorded one constructor return in `pomo/streams.php` and 355 calls to `spl_object_hash()` in `plugin.php`. These are the two notices seen in the [2.8.0 baseline](25-BASELINE.md). The plugin diagnostic checks passed. The report excludes private session files, passwords, nonces and local workstation paths.

## Reproduce

On the exact source commit above, follow the [local rehearsal instructions](../../../../docs/releasing.md) and [fixture setup](../../../../tests/compat/README-timezones.md). With a new output directory, run `python3 -B tools/release/candidate.py --rehearse 2.9.0 --jobs 3 --output dist/phase-25-rehearsal`. This run used the local cache of pinned images and verified archives. Keep private session files out of the evidence. Final tour and client validation remain in Phase 28. No approval bundle was produced.
