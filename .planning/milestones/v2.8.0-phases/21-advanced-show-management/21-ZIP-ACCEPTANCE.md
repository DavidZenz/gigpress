# Phase 21 installed ZIP acceptance

**Passed December 26, 2026** · [129/129 jobs](21-RESULTS.json) · 33/33 offline release tests · 2 builds · 4 upgrade sites

The clean source revision was `d8622aa569edd5a3ca70f394045703d6aaefbd6e`. The [candidate tool](../../../../tools/release/candidate.py) created a private rehearsal of 2.8.0. It changed version text in temporary copies of `gigpress.php`, `readme.txt` and `changelog.txt`. The working plugin remains at 2.7.1. No tag, upload or publication occurred.

| Verified file | SHA-256 |
| --- | --- |
| [2.7.1 ZIP](https://github.com/DavidZenz/gigpress/releases/download/2.7.1/gigpress-2.7.1.zip) | `54b051e2264670e4765aa0d05ca6b9aad40a23eea7e7eb03fb36b023690a2eec` |
| [2.7.1 manifest](https://github.com/DavidZenz/gigpress/releases/download/2.7.1/gigpress-2.7.1.manifest.json) | `a293ea2f4f78de8a1cea24a6a9178c1dda23ee208306f7b330f801f25e25236c` |
| Rehearsal ZIP | `7ce9f4d7b5feebecee180dafa46db9e74a0031cb5058d52558f4fe5c0713f36f` |
| Rehearsal manifest | `bb63bd4b5e92fe728db32c62be399bc3d647782d26b02b9e2ff2dc9b95f60bdf` |

Both builds agreed. The package retained all 124 paths from the [verified baseline](../../../../tools/release/baseline.json). It added `admin/show-list.php`, `admin/show-selection.php` and `scripts/listing-filters.js`. All 127 installed paths were checked against the manifest. Comparing the uncompressed files to the source with the three temporary overrides found no discrepancy. Planning, test and release tooling stayed out of the installation.

## Exercise and evidence

- The [matrix validator](../../../../tools/release/matrix.py) accepted the exact commit, version, runtime pins, package digests and complete inventory. Every expected job passed once in the final report. The job names match the [previous 129-job report](../../v2.7.0-phases/20-visitor-experience-and-accessibility/20-RESULTS.json). Both visitor jobs now also require the installed Shows exercise.
- On WordPress 7.0.9 and 7.1.5 with PHP 8.3.38, the [Shows test](../../../../tests/compat/show-management.cjs) exercised keyboard input, no-script navigation, review, row actions, return and cancellation on the installed ZIP. The visitor test followed the same package through Trash and Undo, including cancelled and sold-out shows. The block, Calendar Builder and Listing Builder checks passed. The [layout and accessibility review](21-UI-REVIEW.md) used the byte-identical package from `d8622aa`.
- On WordPress 7.1.2 with PHP 8.3.38, the [native HTTP exercise](../../../../tests/compat/browser-bootstrap.php) passed 57 checks. It submits the displayed forms, follows their action URLs and verifies database snapshots after preview, cancellation and confirmation. See [validation](21-VALIDATION.md) for all nine administration combinations, 16 hardening runs and the archive benchmark.
- The [upgrade exercise](../../../../tests/compat/updates/browser.cjs) covered a single site and a network on each of WordPress 7.1.5 with PHP 8.3.38 and WordPress 7.0.9 with PHP 8.6.1. Each went from 2.4.5 to 2.7.1 by manual ZIP replacement and then to the rehearsal through the native updater. All four retained settings, rows, 26 calendar identities in each of two feeds, a reusable CSV profile and a calendar preset. The exercise checked permissions, offline handling, bad-package refusal, retry and deactivation.
- The [spreadsheet check](../../../../tools/release/spreadsheet.py) compared exports across three sites using LibreOfficeDev 26.8.0.0.alpha0. All 23 fields survived. The spreadsheet contained zero formulas. Both exports had digest `b57416f5b6724e963c0d8e856a6327f2020bd66889da867c9ec30f7441c56132`. A separate fixture verified the sparse selection and 5,000-row no-script import.

## Diagnostics and earlier runs

Three WordPress 7.0 jobs under PHP 8.6 reported the same two core deprecations and counts as Phase 20. Each recorded one constructor return in `pomo/streams.php` and 346 calls to `spl_object_hash()` in `plugin.php`. The compatibility checks reported no plugin diagnostic failures.

Early parallel fixtures stopped when OrbStack became unavailable. Serial testing resumed after cleanup. The accessibility and stale-warning corrections superseded the first rehearsal. A subsequent run exposed the old Trash selector and timeouts in the WordPress upload and artist setup forms. The [review](21-REVIEW.md) describes the fixes. Only the complete run on `d8622aa` is retained as acceptance evidence. The report contains no browser credentials, nonces or private selection URLs.
