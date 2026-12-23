---
phase: 14-flexible-csv-imports
plan: "03"
subsystem: imports
tags: [csv, wordpress]
provides: ["Browser and release regression coverage"]
affects: [15-import-profiles-and-conflict-management, milestone-audit]
key-files:
  modified: [.github/workflows/compatibility.yml, tests/compat/custom-csv.cjs, tests/compat/CSV-BROWSER.md, tests/compat/hardening-import-preview.php, tools/release/spreadsheet.py, tools/release/matrix.py, tools/release/test_release.py, README.md, docs/releasing.md]
requirements-completed: [CSV-03, CSV-04, CSV-05, CSV-06, CSV-07]
duration: 12 min
completed: 2026-12-23
---

# Phase 14 plan 03 · Browser and release regression coverage

Commits `5940d89` and `39ab537` added WordPress and browser checks, integrated the parser into compatibility testing and required an independent custom import in the spreadsheet check. In `dde4d55` the browser waits for WordPress administration to load after login and checks recovery from a review with no ready rows. Commit `f495462` documents both import paths and the reproducible tests.

The [targeted checks](14-RESULTS.json) passed on both WordPress lines and PHP 8.3–8.6. Four upgrades preserved pending CSV reviews. The three-site round trip through LibreOfficeDev Calc and a separate custom import produced identical 23-column exports. All 25 offline release tests passed, including rejection of a mismatched mapped export. No changes were made to the plugin version or the published baseline.

The test and documentation work expanded beyond the initial file list to make the new checks part of ongoing compatibility and release validation. The release inventory remains at 125 jobs.

## Self-Check: PASSED

See [validation](14-VALIDATION.md) for phase evidence.
