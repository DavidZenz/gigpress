---
phase: 16-advanced-calendar-subscriptions
plan: "02"
subsystem: calendars
tags: [ical, wordpress]
provides: ["Live and native subscription previews"]
affects: [milestone-audit]
key-files:
  modified: [admin/calendar-builder.php, output/ical.php, tests/compat/administration-calendar.php, css/gigpress-admin.css, scripts/gigpress-admin.js, tests/compat/calendar-builder.cjs]
requirements-completed: [FEED-06, FEED-07]
duration: 4 min
completed: 2026-12-24
---

# Phase 16 plan 02 · Live and native subscription previews

Commits c84de73 and b4842eb implement D-04. The first settings run passed 370 assertions on WordPress 7.1.5 and PHP 8.3. Chromium 149 exercised search, keyboard, copy, invalid combinations, stale previews and native checkbox submissions at desktop and mobile widths. The synthetic site has 26 shows on the same day at the same venue. The sample now includes IDs to distinguish those rows and shows times and cancellation status where applicable. Plan 03 repeats the checks with presets enabled.
