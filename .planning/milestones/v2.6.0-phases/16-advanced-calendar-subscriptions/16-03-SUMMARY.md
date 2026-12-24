---
phase: 16-advanced-calendar-subscriptions
plan: "03"
subsystem: calendars
tags: [ical, wordpress, csv, release]
provides: ["Private calendar presets", "Integrated candidate rehearsal"]
affects: [milestone-audit]
key-files:
  modified: [README.md, admin/calendar-builder.php, admin/calendar-presets.php, admin/db.php, admin/settings.php, css/gigpress-admin.css, output/ical.php, scripts/gigpress-admin.js, tests/compat/ADMIN-BROWSER.md, tests/compat/CSV-BROWSER.md, tests/compat/administration-calendar.php, tests/compat/administration-settings.php, tests/compat/calendar-builder.cjs, tests/compat/hardening-uninstall.php, tools/release/matrix.py, tools/release/spreadsheet.py, tools/release/test_release.py]
requirements-completed: [FEED-05, FEED-06, FEED-07, ICAL-07, ICAL-08]
duration: 118 min
completed: 2026-12-24
---

# Phase 16 plan 03 · Private presets and integrated rehearsal

Commit 638fd32 added per-administrator, per-site preset management (D-03). The builder keeps the currently displayed selection separate from site settings and supports native keyboard and script-disabled use (D-04). A subscribed calendar continues following the original filters after a preset changes or disappears (D-01 and D-02).

Commit 51cdaa6 added release checks for calendar membership, preset isolation, preview agreement and a separate 5,000-row import. Commit d2f56d8 restored the Upcoming query shape required by the existing error test and added opt-in site-specific preset cleanup. The focused run passed 308 checks. The [implementation review](16-REVIEW.md) records the first attempt and the infrastructure interruption.

The [complete rehearsal](16-RESULTS.json) passed all 125 jobs at d2f56d8 after restarting OrbStack. The 118 minutes include the interrupted run, wait for approval and clean rerun. The published plugin remains at 2.5.0. No publication workflow ran.
