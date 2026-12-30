# Phase 30 installed acceptance

All 129 jobs passed on the clean implementation revision `3cc3537de069ac954b1fd1c63dd2cbbf047c6af3`. The [machine-readable results](30-RESULTS.json) have SHA-256 `7c90f52dd85a72dfcd46091135921c5086effb4f346d733dc48816b3f76e678c`. The [validator](../../../../tools/release/matrix.py) accepted the complete inventory, source, versions, package hashes and installed workflows with zero missing jobs. All 45 [release-tool tests](../../../../tools/release/test_release.py) passed.

## Candidate and baseline

The [rehearsal](../../../../tools/release/candidate.py) used two temporary snapshots with version 2.10.0. Both builds produced identical ZIP and manifest bytes. An independent pass checked every one of the 150 files against the manifest and the checkout with the temporary version changes. The ZIP contained only runtime files under `gigpress/`. The tracked plugin and [release](https://github.com/DavidZenz/gigpress/releases/tag/2.9.0) remain at 2.9.0. The output directory contained the report and two temporary package files.

| File | Bytes | SHA-256 |
| --- | ---: | --- |
| `gigpress-2.10.0.zip` | 655913 | `d57c3b1e07934db11b0d3459c525b9ba4be686733aec160a79f85ccef90ccca6` |
| `gigpress-2.10.0.manifest.json` | 15144 | `e00b7c3b7fe8fccee7bc05879fe31fd9d4d1dd6e18d282297bc28a0bed756c1c` |

The upgrade ZIP and manifest matched the [approved 2.9.0 baseline](../../../../tools/release/baseline.json). Their SHA-256 values were `153ce45ff2477e85c0682221459209501aec38ddf9509bf12685e1311bdaf330` and `fa200fe8735997d666d97d9d5885049bfb76eb913dbc77a1e779a248b8e722e7` respectively. The rehearsal created no tag, approval bundle or GitHub release.

## Installed upgrades

[WordPress replacement and update tests](../../../../tests/compat/updates/browser.cjs) installed 2.4.5, replaced it with the pinned 2.9.0 ZIP, then ran the native update to the local package. Each site kept the original 26 public shows, their identities, site preferences, saved CSV mapping, calendar and listing presets, clocks and theme override. The [site checks](../../../../tests/compat/updates/site.php) confirmed that a pending 2.4.5 import could create a single private draft and rejected a second confirmation.

| WordPress | PHP | Mode | Original calendar IDs | Private legacy import | Copy, preview and publication |
| --- | --- | --- | ---: | --- | --- |
| 7.0.9 | 8.6.1 | single | 52 | PASS | PASS |
| 7.0.9 | 8.6.1 | network | 52 | PASS | PASS |
| 7.1.5 | 8.3.38 | single | 52 | PASS | PASS |
| 7.1.5 | 8.3.38 | network | 52 | PASS | PASS |

Each site's four subscription routes covered 78 distinct identifiers across 24 reads. The publisher copied the September 11, 2036 performance to September 12, keeping 19:30:18 in Europe/Vienna. It stayed private during preview and appeared exactly once per listing after confirmation. The separate international tour test exercised 12 shows through 11 steps on each line, including transfer, edits, moves, cancellation and Undo.

## Draft management

The [required cases](../../../../tools/release/matrix.py) exercised 56 distinct checks 574 times. They supplement 1,381 assertions from the existing publication workflows. The browser and migration checks are additional.

| Suite | Checks per run | Full runs | Executions |
| --- | ---: | ---: | ---: |
| `administration-workflows` | 42 | 9 | 378 |
| `csv-workflows` | 4 | 9 | 36 |
| `hardening` | 10 | 16 | 160 |

The [installed browser workflow](../../../../tests/compat/publication.cjs) ran in Chromium 159.0.8154.112 on both WordPress lines with and without JavaScript. A contributor corrected a copy, privately previewed checked dates and edited a date that a publisher had already reviewed. Only the unchanged date went live. The second account session, publisher and anonymous visitor could not replay the contributor's preview. The [interface review](30-UI-REVIEW.md) documents the additional viewport and accessibility checks.

The CSV workflow prepared 26 drafts across two pages after correction. Two selected dates became public. The export summary reported 24 matching drafts excluded. Both downloaded files contained only the two public rows for that tour.

## Spreadsheets

The [Calc round trip](../../../../tools/release/spreadsheet.py) used LibreOfficeDev 26.8.0.0.alpha0 2c87e51eeaa2b413ff4ae097b2705eea1995d8e5 with text columns. Three sites compared the original 23-column export, the reimport and the custom mapping. Two more sites compared 24 columns, with 4 imported rows, 2 rejected rows, one conflict and one unselected row. No formulas were created. Each re-export matched its source bytes.

| Format | SHA-256 of matching files |
| --- | --- |
| 23 columns | `b57416f5b6724e963c0d8e856a6327f2020bd66889da867c9ec30f7441c56132` |
| 24 columns | `3aff676d4da52d8e2cd01d9c11d5268af149b95c8b11a05aaac3abf823d3d05b` |

The separate keyboard-only [capacity check](../../../../tests/compat/selection-csv.cjs) selected zero, two and then 5,000 rows. The public count moved from 26 to 28 to 5,028 after deliberate publication.

## Test conditions and corrections

The suite used WordPress 7.0.7, 7.0.9, 7.1.2, 7.1.3, 7.1.5 and supported PHP builds 8.3.38, 8.4.29, 8.5.14, 8.6.1. The PHP 8.2 rejection check is separate. All five cached WordPress archive digests matched. PHP 8.6.1 reported two known WordPress 7.0 core deprecations across 3 jobs, in `wp-includes/pomo/streams.php` and `wp-includes/plugin.php`. No plugin warning or error was accepted.

The initial rehearsal at `aaa9a1e` passed 126 jobs. Two upgrade checks lacked a required administration helper in the test request. The second large-file upload timed out on a simulated pointer click. The [review](30-REVIEW.md) records those corrections, the handoff between the historical release and the command-line reader, the migration lock regression and the narrow-screen fix. The next run at `4d4e672` passed 128 jobs. Its last job timed out on the fifth mapped upload after cancelling at phone width. The corrected test verifies keyboard selection and the resulting publication choice. The full spreadsheet job then passed independently. The final ZIP and manifest were byte-identical to those built at `4d4e672`. The complete run above started again on the final commit and retained all required jobs.
