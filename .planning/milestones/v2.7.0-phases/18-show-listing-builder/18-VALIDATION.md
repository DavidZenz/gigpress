---
phase: 18
slug: show-listing-builder
status: validated
nyquist_compliant: true
wave_0_complete: true
---

# Phase 18 validation

All six tasks passed. The [verification report](18-VERIFICATION.md) maps the [integrated results](18-RESULTS.json) to each roadmap criterion. The [installed package checks](18-ZIP-ACCEPTANCE.md) record the additional comparisons and selection boundaries.

| Task | Requirements | Verified behavior |
| --- | --- | --- |
| 01-01 | BUILD-02, BUILD-04 | WordPress parsed the [generated shortcode](../../../../tests/compat/listing-preview.php). Default settings omitted all attributes. Canonical lists, labels, menus and limits round-tripped. Invalid and unavailable selections stopped the request. |
| 01-02 | BUILD-03, BUILD-04 | Of 26 fixture shows, 25 were eligible. A limit of two displayed three grouped rows or two flat rows. All four scopes, ties, custom and alphabetical order, ongoing shows, statuses, empty results and query failure passed. A visitor date did not change the preview. |
| 02-01 | BUILD-01, BUILD-02 | An editor without access to Settings reached the builder after Shows. A subscriber could not. An author found two artists and two venues, changed the search, then removed a selection by keyboard. The form worked with JavaScript disabled. |
| 02-02 | BUILD-03, BUILD-04 | Older successes and a failed request left no obsolete code available. Retry restored current data. Browser copy and manual selection worked. A real Shortcode block on a signed-out page returned IDs 26 and 25 in the previewed order. |
| 03-01 | BUILD-05 | Site, user and preference isolation, duplicate names, stale review, an unavailable tour, confirmation and [scoped cleanup](../../../../tests/compat/hardening-uninstall.php) passed. |
| 03-02 | BUILD-01 through BUILD-05 | The editor reopened, changed, renamed and deleted a listing. Anonymous visitors retained the original page. Missing browser or PHP evidence invalidated a report in the [offline tests](../../../../tools/release/test_release.py). |

## Reproduction and evidence

- The unchanged layout baseline passed 41 checks at cf3f307 before implementation. The targeted WordPress 7.1.5 and PHP 8.3 runs passed 57 public checks, 402 settings checks and 17 uninstall checks. The full hardening scenario passed 310.
- The [browser exercise](../../../../tests/compat/listing-builder.cjs) passed on both supported WordPress lines. On Ubuntu 24.04, Playwright 1.58.2 and Chromium 145.0.7632.6 passed the public listing, calendar and listing builder tests in order. The macOS run used Playwright 1.62.1 and Chromium 149.0.7827.55. The [interface review](18-UI-REVIEW.md) covers the accessibility checks.
- `python3 -B tools/release/release.py` confirmed the published version and baseline. All 30 offline tests passed. Both workflows passed actionlint 1.7.9. The standalone `matrix.py --fixtures` checks passed after setting the local paths for Playwright and Chromium.
- The [rehearsal procedure](../../../../docs/releasing.md) ran in a separate clean local clone at 9d7b62b. It used `candidate.py --rehearse 2.7.0 --jobs 2` with the five checksum-verified WordPress archives, pinned container images and the published upgrade assets. Both builds and all 125 jobs came from that commit. The resulting ZIP and manifest were temporary.

## Test environment notes

An early screenshot attempt timed out with mismatched browser tooling. A matched local browser completed the captures. The first standalone fixture invocation could not use Docker inside the sandbox. The next lacked Playwright on Node's module path. Running with the configured external dependencies passed all four fixtures. No project dependency, pass criterion or release target changed.

The first integrated attempt passed 124 of 125 jobs. While the machine was sleeping intermittently, Chromium timed out at the duplicate column mapping step in `custom-csv.cjs`. The process reported the failure two seconds after wake. Sleep is a likely contributor. The timeout did not recur with idle sleep inhibited for the test process. The isolated spreadsheet exercise on the same checkout passed with 23 fields across three sites, zero formulas and 5,000 imported rows. The native and mapped export checksums matched the reviewed baseline.

A fresh run used two workers to reduce load. It repeated every job, including the spreadsheet exercise, with unchanged timeouts. The PHP 8.2, 8.4 and 8.5 image IDs had refreshed since the first attempt. All PHP versions remained identical. The ZIP and manifest matched both earlier builds byte for byte. The attached report contains only the fresh run.

Three PHP 8.6 rows recorded the same WordPress 7.0.7 and 7.0.9 core notices as [Phase 17](../17-multi-selection-show-listings/17-RESULTS.json). Both messages and counts matched the earlier run. The notices refer to the constructor in `wp-includes/pomo/streams.php` and `spl_object_hash()` in `wp-includes/plugin.php`.
