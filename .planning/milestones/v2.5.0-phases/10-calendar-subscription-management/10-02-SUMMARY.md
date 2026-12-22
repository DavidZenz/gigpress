---
phase: 10-calendar-subscription-management
plan: "02"
subsystem: calendar
tags: [wordpress, subscriptions, shortcode, accessibility]
requires:
  - phase: 10-01
    provides: Native settings controls and the read-only preview endpoint
provides: [Live calendar builder, Copyable URL and shortcode, Browser acceptance test]
affects: [11, 12]
key-files:
  created: [tests/compat/calendar-builder.cjs]
  modified: [admin/calendar-builder.php, scripts/gigpress-admin.js, css/gigpress-admin.css, gigpress.php, tests/compat/ADMIN-BROWSER.md, README.md, readme.txt]
requirements-completed: [FEED-01, FEED-02, FEED-03, FEED-04]
duration: 12 min
completed: 2026-12-22
---

# Phase 10 plan 02 — Live calendar builder

| Task | Commit | Result |
| --- | --- | --- |
| Live controls | 30ad636 | Added automatic updates, search and reset, keyboard and pointer copying, manual selection and responsive styles. The focused case passed 366 checks. |
| Browser acceptance and documentation | 786c639 | Added a repeatable [browser test](../../../../tests/compat/calendar-builder.cjs), fixture instructions and examples in both readmes. |

The [results](10-RESULTS.json) cover 20 passing jobs with 12,455 assertions across runtimes. The [browser checks](10-UI-REVIEW.md) passed with scripts enabled and disabled. All six changed PHP files parsed on PHP 8.3–8.6. Both JavaScript files passed Node syntax checks.

## Deviations

The initial error state needed a small markup change in `admin/calendar-builder.php`. A bookmarked missing artist could leave the URL invisible after reset. The browser test reproduced the failure, then passed after the fix. The WordPress form layout also needed a local override of the old select width at phone sizes.

## Self-Check: PASSED

Both commits, the test script, and the documentation are present. All four requirements are covered by the two plans.
