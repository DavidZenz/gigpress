# Phase 22 installed ZIP acceptance

**Passed December 26, 2026** · [129/129 compatibility jobs](22-RESULTS.json) · 35/35 offline release tests · 2 independent builds · 4 upgrade sites

The clean revision was `0b55b27c2d701afe60038e6c6ed8f11287235f00`. The [candidate tool](../../../../tools/release/candidate.py) created a private rehearsal of 2.8.0 from that revision. Version overrides affected only temporary copies of `gigpress.php`, `changelog.txt` and `readme.txt`. The working plugin and the published release remain at 2.7.1. No release tag or upload was created.

| Verified file | SHA-256 |
| --- | --- |
| [2.7.1 ZIP](https://github.com/DavidZenz/gigpress/releases/download/2.7.1/gigpress-2.7.1.zip) | `54b051e2264670e4765aa0d05ca6b9aad40a23eea7e7eb03fb36b023690a2eec` |
| [2.7.1 manifest](https://github.com/DavidZenz/gigpress/releases/download/2.7.1/gigpress-2.7.1.manifest.json) | `a293ea2f4f78de8a1cea24a6a9178c1dda23ee208306f7b330f801f25e25236c` |
| Temporary 2.8.0 ZIP | `8e4c7bf67d71e54953e63b47ae2cfab3b6f828692d618f08970ebce5b0463fb4` |
| Temporary 2.8.0 manifest | `19bfa157082d28686c8a8ffdfa636cd1169490dbc23e9b533e154e8e7ea4b871` |

Both builds produced byte-identical ZIPs and manifests. The 598,903-byte archive contained 132 files. Independent checks verified the archive CRCs, each uncompressed file against the manifest and the committed source with the three temporary overrides. The installation includes all five bulk editing modules. It excludes planning, tests and release tooling.

## Exercise and evidence

- The [validator](../../../../tools/release/matrix.py) checked the expected inventory against the recorded revision, runtime pins and digests. Job names match the [Phase 21 report](../21-advanced-show-management/21-RESULTS.json). Each administration run now requires the named bulk checks. The hardening jobs require cleanup evidence.
- The [Shows](../../../../tests/compat/show-management.cjs), [bulk editing](../../../../tests/compat/bulk-editing.cjs) and [visitor](../../../../tests/compat/visitor-filters.cjs) exercises ran in that order on each installed ZIP, on WordPress 7.0.9 and 7.1.5 with PHP 8.3.38. They checked real selection, correction, cancellation, confirmation, history, competing changes, Undo and public subscriptions. The [UI review](22-UI-REVIEW.md) covers the separate installed layout and accessibility probes.
- The native HTTP exercise on WordPress 7.1.2 passed 57 checks. The [validation record](22-VALIDATION.md) covers the nine administration jobs, full hardening runs, archive and 301 selected shows.
- The [upgrade exercise](../../../../tests/compat/updates/browser.cjs) covered a single site and a network on WordPress 7.0.9 with PHP 8.6.1 and WordPress 7.1.5 with PHP 8.3.38. Each moved manually from 2.4.5 to 2.7.1 and through the native updater to the rehearsal. Each preserved site data, reused the CSV profile and calendar preset, and retained 52 calendar identifiers across two feeds. Permission, unavailability, retry and deactivation checks passed.
- The [spreadsheet check](../../../../tools/release/spreadsheet.py) compared exports across three sites with LibreOfficeDev 26.8.0.0.alpha0. It retained 23 fields and reported zero formulas. The sparse selection and 5,000-row import passed. Original and mapped exports shared SHA-256 `b57416f5b6724e963c0d8e856a6327f2020bd66889da867c9ec30f7441c56132`.

## Diagnostics

Three WordPress 7.0 jobs under PHP 8.6 recorded the same two core deprecations and counts as the previous rehearsal. Each job reported one constructor return in `pomo/streams.php` and 346 calls to `spl_object_hash()` in `plugin.php`. No plugin diagnostic failed. The saved report contains no browser credentials, nonces or private selection URLs.
