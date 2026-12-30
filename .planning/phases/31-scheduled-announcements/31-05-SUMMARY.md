---
phase: 31-scheduled-announcements
plan: "05"
subsystem: scheduled announcements
tags: [wordpress, shows, publication]
provides: ["Make scheduling and pending changes accessible in Shows"]
key-files:
  modified: [admin/announcement-screen.php, admin/announcements.php, admin/bulk-screen.php, admin/shows.php, css/gigpress-admin.css, gigpress.php, admin/announcement-store.php, admin/bulk-apply.php, tests/compat/announcements.php, tests/compat/announcements.cjs, tests/compat/browser-bootstrap.php, tests/compat/run.sh, tests/compat/fixtures/announcements.php]
requirements-completed: []
completed: 2026-12-30
---

# Phase 31 plan 05 · Make scheduling and pending changes accessible in Shows

Shows now exposes the schedule action, independent publication filter and pending view. The native screens cover time correction, review, confirmed changes, postponement, cancellation and safe return. A change review identifies the one changing show first.

Implementation commits — `5a14101`, `ca2ae04`.

## Verification

The administration suite passed. Chromium scheduled 30 selected dates across three pages with scripting on and off, corrected gaps and folds, saved a private copy, moved one venue, postponed the group and cancelled a separate date. Checks passed at nine viewport widths, with axe scans at 320 and 1280 CSS pixels. A rerun covered changing a show other than the first.

## Deviations from plan

The initial browser test exposed a country lookup warning. New test venues use the native UK code. The display also falls back to the stored code for an unknown legacy entry. The 430 list assertions include this regression. The disposable fixture uses a server-side clock filter and disables WP-Cron. No request parameter sets time.

## Self-Check: PASSED
