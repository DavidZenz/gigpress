---
phase: "17"
slug: multi-selection-show-listings
status: verified
threats_open: 0
register_authored_at_plan_time: true
asvs_level: 1
created: "2026-12-24"
---

# Phase 17 control verification

| Plan | Implemented control | Functional evidence |
| --- | --- | --- |
| T-17-01 | Bound each list before normalization. Resolve all unique IDs and require an active tour. Use the existing parameterized membership helper and fixed sort choices. | [Listing checks](../../../../tests/compat/public-listings.php) compare exact IDs and verify malformed, oversized, missing and deleted selections, empty results and helper parity. |
| T-17-02 | Generate the all-dates URL from validated public IDs and escape it at output. Keep the date form’s existing destination checks and label relationship. Resolve theme overrides independently. | [Browser checks](../../../../tests/compat/public-listings.cjs) follow the real link and validate the event count. [Template checks](../../../../tests/compat/public-layout.php) confirm owner context and footer priority. |
| T-17-03 | Pin the published ZIP and manifest. Compare files after upload and update. Require matching per-site preference results, the old pending review and both calendar ID sets. Keep browser CI read-only. | The [upgrade exercise](../../../../tests/compat/updates/browser.cjs) rejected a bad ZIP and retried on four installations. [Release tests](../../../../tools/release/test_release.py) reject incomplete evidence and propagate fixture failures. |

The browser sites used synthetic data on loopback. The report stores counts, public artifact digests and pass flags. It excludes session files, private saved preferences, uploaded rows and credentials.
