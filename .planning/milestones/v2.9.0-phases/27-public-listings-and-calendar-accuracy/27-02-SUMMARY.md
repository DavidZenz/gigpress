---
phase: 27-public-listings-and-calendar-accuracy
plan: "02"
subsystem: publishing
tags: [wordpress, shows, timezones]
provides: ["Publish readable show clocks without changing theme overrides"]
key-files:
  modified: [lib/event-time.php, gigpress.php, lib/listing-preview.php, admin/calendar-builder.php, templates/shows-list.php, templates/related.php, templates/sidebar-list.php, css/gigpress.css, tests/compat/public-times.php, tests/compat/hardening-time-calendar.php]
requirements-completed: [PUB-08]
completed: 2026-12-27
---

# Phase 27 plan 02 · Publish readable show clocks without changing theme overrides

The [timezone formatter](../../../../lib/event-time.php) supplies readable, event-specific offsets and both sides of a clock change. [Preparation](../../../../gigpress.php) retains the clock-only field for custom themes. The bundled sidebar adds a time line for explicitly zoned timed shows. Eligible cancellations use one download action in both listings and related shows.

The [18 named tests](../../../../tests/compat/public-times.php) cover the four views, both previews, clock-only and combined values, date-only shows, actual midnight and a partial-hour offset. After `6705ba4` exposed missing labels and the related-show action, `995e2b8` passed the focused hardening case and the complete public-publishing scenario on WordPress 7.1.5 / PHP 8.3.38.

## Deviations from plan

The disposable CLI site activates the plugin after WordPress initialization. Reusing the existing block fixture registered the real dynamic block in that process.

## Self-Check: PASSED
