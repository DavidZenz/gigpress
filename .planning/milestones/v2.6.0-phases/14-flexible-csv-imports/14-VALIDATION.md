---
phase: "14"
slug: flexible-csv-imports
status: validated
nyquist_compliant: true
wave_0_complete: true
created: "2026-12-23"
---

# Phase 14 · Validation

## Test infrastructure

The [parser checks](../../../../tests/compat/csv-mapping.php) run in the PHP compatibility images. The [WordPress runner](../../../../tests/compat/run.sh) supplies disposable sites. The [browser guide](../../../../tests/compat/CSV-BROWSER.md) describes the Playwright and Calc checks. The [results](14-RESULTS.json) distinguish the tested runtime commit from the final browser test.

## Per-task coverage

| Task | Requirements | Verified behavior | Result |
| --- | --- | --- | --- |
| 14-01-01 | CSV-03, CSV-07 | All separators, quoting, embedded line breaks, literal values, UTF-8, strict native headings, row and column boundaries | PASS |
| 14-01-02 | CSV-04, CSV-05 | Reordered fields, aliases, collisions, ignored fields, required destinations, four date formats, impossible dates, midnight and unspecified times | PASS |
| 14-02-01 | CSV-05, CSV-06 | Owner and site isolation, expiration, confirmation only from review, server date check, back invalidation, no show changes before confirmation and removal of the stored source | PASS |
| 14-02-02 | CSV-03 through CSV-06 | Five samples, manual separator correction, mapping errors, empty review recovery, original and interpreted values, paged review, keyboard interaction and cancellation | PASS |
| 14-03-01 | CSV-03 through CSV-07 | The browser imported two ready records with scripts disabled, skipped three rows, retained existing shows and exported both new records | PASS |
| 14-03-02 | CSV-06, CSV-07 | The native and custom exports match the reference digest. Related-post readback and native preview continuity passed. Offline release validation rejects divergent exports | PASS |

## Validation audit · 2026-12-23

- Four PHP branches from 8.3 through 8.6 each linted 109 files and passed 61 parser assertions. An additional PHP 8.3 parser exercise read 5,000 rows with all five required fields at the end of 100 columns under a 128 MB limit.
- Nine native CSV workflow jobs, eight import-preview jobs and two upgrade jobs passed. The two upgrades include single and network installations on WordPress 7.0.9 and 7.1.5. WordPress 7.0.9 logged its existing PHP 8.6 core deprecations. The [browser fixture](../../../../tests/compat/CSV-BROWSER.md) passed 18 smoke checks on WordPress 7.1.2 with PHP 8.3.
- The [UI review](14-UI-REVIEW.md) covers both widths and script modes. The separate three-site spreadsheet run preserved all 23 fields with zero formulas. LibreOfficeDev emitted font configuration warnings. Text and byte comparisons passed and all sites were removed.
- The 25 offline release tests, JavaScript syntax check, workflow lint and Git whitespace checks passed.

All six tasks have passing automated coverage. This phase ran 23 targeted checks plus independent tests. Run the full 125-job inventory on the integrated milestone for release qualification.
