---
phase: 10-calendar-subscription-management
plan: "01"
subsystem: calendar
tags: [wordpress, subscriptions]
requires:
  - phase: 09
    provides: Filtered calendar routes and names
provides: [Read-only subscription preview, Server-rendered builder]
affects: [10-02]
key-files:
  created: [admin/calendar-builder.php, tests/compat/administration-calendar.php]
  modified: [gigpress.php, admin/settings.php, output/ical.php, tests/compat/administration-settings.php]
requirements-completed: []
duration: 4 min
completed: 2026-12-22
---

# Phase 10 plan 01 — Subscription preview

| Task | Commit | Result |
| --- | --- | --- |
| Preview selection | e1ea4b2 | Counts, URLs, shortcodes and protected AJAX handler. The settings case passed 360 checks. |
| Server controls | 46386b2 | Added an independent GET form with explicitly associated inputs in the existing Feeds table. All 366 settings checks passed on WordPress 7.1.5 and PHP 8.3.38. |

Compared 36 previews with anonymous calendar downloads across two limit configurations, two scopes and nine selections. Confirmed every all-dates shortcode target. Invalid or removed selections return an error. The second plan covers the live UI and completes the requirements.

## Deviations

The existing single-save assertion now counts the controls owned by the settings form. A second assertion verifies the independent preview form.

## Self-Check: PASSED

Both commits and new files are present.
