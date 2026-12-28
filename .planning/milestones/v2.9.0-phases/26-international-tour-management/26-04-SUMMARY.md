---
phase: 26-international-tour-management
plan: "04"
subsystem: csv
tags: [wordpress, shows, timezones]
provides: ["Round-trip explicit show timezones alongside legacy CSV files"]
key-files:
  modified: [admin/csv.php, admin/csv-preview.php, admin/csv-export.php, admin/csv-mapping.php, admin/csv-custom.php, admin/csv-custom-view.php, admin/csv-selection.php, admin/import-export.php, scripts/gigpress-admin.js, gigpress.php, tests/compat/csv-import.php, tests/compat/csv-timezones.php]
requirements-completed: [CSV-13, CSV-14]
completed: 2026-12-27
---

# Phase 26 plan 04 · Round-trip explicit show timezones alongside legacy CSV files

[Import](../../../../admin/csv.php) accepts the original ordered 23 fields or those fields with `Show timezone` appended. An omitted column keeps WordPress site time. An explicit value must be `site` or a named zone. Both mapping and native review show the interpreted clocks, reject invalid boundaries and report different choices in the same slot. Confirmation rechecks selected rows and preserves existing venue defaults.

[Export](../../../../admin/csv-export.php) counts named shows in the filtered result and offers both formats. The original download needs an acknowledgement when a named choice would be lost. The server verifies the user, site, filters and counts before sending it. The form works with native submissions and refreshes the warning for live filter changes.

The original parser failed the new header test. All 41 import-row assertions passed on WordPress 7.1.5 / PHP 8.3, including 18 new checks. All nine CSV cases passed on WordPress 7.0.9 / PHP 8.6 with 149 assertions. The independent spreadsheet check follows in plan 05.

Tests `9a0aefc` · imports `81e73d2` · downloads `776ace0`.

## Deviations from plan

Attached the tests to the existing import-rows case and extended the main export handler to handle the loss warning on script-free submissions.

## Self-Check: PASSED
