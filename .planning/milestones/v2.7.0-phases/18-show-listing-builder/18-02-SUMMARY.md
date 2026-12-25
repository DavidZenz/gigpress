---
phase: 18-show-listing-builder
plan: "02"
subsystem: publishing
tags: [wordpress, listings, shortcodes]
provides: ["Accessible Listing Builder and safe copying"]
affects: [19-native-wordpress-block]
key-files:
  modified: [admin/listing-builder.php, gigpress.php, css/gigpress-admin.css, scripts/listing-builder.js, tests/compat/administration-settings.php, tests/compat/administration-listing.php, tests/compat/browser-bootstrap.php, tests/compat/listing-builder.cjs]
requirements-completed: [BUILD-01, BUILD-02, BUILD-03, BUILD-04]
completed: 2026-12-25
---

# Phase 18 plan 02 · Accessible Listing Builder and safe copying

Commits f495ad9 and 7d3eee9 implement D-01 through D-03. The page follows Shows with its configured permission. Native forms and live previews use the same validated PHP result. Editing clears both copy paths immediately. Requests have a timeout and an order check. The read-only field provides manual fallback.

All 388 settings-sections assertions passed on WordPress 7.1.5 and PHP 8.3. Chromium exercised an editor without Settings, a denied subscriber, name search and keyboard removal, failed and out-of-order replies, retry, an empty tour, clipboard success and denial, and 320 and 1440 pixel layouts. Both native and scripted tests published the actual shortcode on loopback. A separate signed-out context matched the preview IDs.

## Deviations from plan

The optional screenshot path timed out with the older Linux test dependency against the local macOS browser. Full-page captures and both flows passed with the local Playwright 1.62.1 installation. No project dependency changed.
