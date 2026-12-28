---
phase: 25-timezone-foundations
plan: "04"
subsystem: release
tags: [wordpress, shows, timezones]
provides: ["Verify an installed upgrade and the organizer workflow"]
key-files:
  modified: [admin/db.php, admin/timezones.php, admin/bulk-fields.php, admin/schedule-dates.php, css/gigpress-admin.css, tests/compat/upgrade-preservation-migrations.php, tests/compat/timezones.php, tests/compat/timezones.cjs, tests/compat/README-timezones.md, tests/compat/updates/browser.cjs, tests/compat/updates/preferences.php, tests/compat/updates/site.php, tools/release/matrix.py, tools/release/test_release.py, README.md, docs/releasing.md]
requirements-completed: [ZONE-01, ZONE-02, ZONE-03, ZONE-04, ZONE-05, ZONE-06]
completed: 2026-12-27
---

# Phase 25 plan 04 · Verify an installed upgrade and the organizer workflow

The [installed organizer checks](../../../../tests/compat/timezones.cjs) and the [upgrade fixture](../../../../tests/compat/updates/browser.cjs) now run inside the existing [129-job compatibility suite](../../../../tools/release/matrix.py). The runner requires the clock and administration assertions, installed browser checks and the upgrade comparisons. The [reproduction guide](../../../../tests/compat/README-timezones.md) covers individual cases and disposable sites.

The initial installation checks passed on `16e2c14`. A further comparison against 2.8.0 found one false conflict in a bulk review. Both a real upgrade and the list regression at `4f55838` reproduced it. In `11b9ca6`, the same venue comparison handles the source, destination and scheduling records. All 310 list assertions passed, including rejection of an actual default change. Each installed update now compares 26 show values, a bulk destination and a scheduled venue with the published baseline.

At `11b9ca6` all [129 jobs](25-RESULTS.json) and 38 release-tool tests passed. The two clean test builds matched. All four native upgrade paths preserved the old records, settings, pending import, published pages, review comparisons and calendar IDs. See [installed results](25-ZIP-ACCEPTANCE.md), [implementation review](25-REVIEW.md), [interface review](25-UI-REVIEW.md) and [control verification](25-SECURITY.md). The runtime remains at 2.8.0. The private 2.9.0 rehearsal produced no approval bundle.

## Deviations from plan

The existing browser fixture and runner already provided the required isolation, so their entry points stayed unchanged. The installed update fixture and release checks carry the added evidence. Review also exposed clipped descriptions and obscured focus, an interruption after the database marker, conflicting migration settings and the destination comparison. Corrected and retested these cases before closing the phase.

## Self-Check: PASSED
