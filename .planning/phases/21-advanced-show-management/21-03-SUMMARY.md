---
phase: 21-advanced-show-management
plan: "03"
subsystem: administration
tags: [wordpress, shows, selection]
provides: ["Make the Shows screen usable with or without scripts"]
affects: [22-bulk-editing]
key-files:
  modified: [admin/new.php, admin/shows.php, admin/show-list.php, admin/handlers.php, admin/listing-builder.php, gigpress.php, css/gigpress-admin.css, scripts/gigpress-admin.js, scripts/listing-builder.js, scripts/listing-filters.js, tests/compat/administration-list.php, tests/compat/hardening-admin-usability.php, tests/compat/show-management.php]
requirements-completed: [FIND-04]
completed: 2026-12-26
---

# Phase 21 plan 03 · Make the Shows screen usable with or without scripts

- `281b91a` added a canonical Back to Shows link to Edit and Copy, preserved it through form posts, and made dates and oversized choices correctable. The entry form rebuilds a local admin URL from known list fields.
- `c3aaae0` shared searchable, removable name controls with the Listing Builder and added live counts, a mixed-state header, explicit keyboard actions and a responsive filter panel. The page form retains the native submission path.
- Full administration-workflows on WordPress 7.0.9 and 7.1.5 / PHP 8.3 and hardening admin-usability on 7.1.5 passed after restarting OrbStack and rerunning interrupted cells. The browser-fixture PHP run passed 358 navigation, 32 single and 168 bulk checks. Node parsed all three changed scripts.
- Chromium showed no overflow at 320, 841 and 1380 CSS pixels. Checked the select-all header, partial selection, accent-insensitive name lookup, cross-page review, warning and confirmation. A native 320-pixel keyboard pass worked with JavaScript off. Plan 04 repeats the workflow on the installed package.

## Deviations from plan

The name picker was extracted from the Listing Builder into one small script enqueued on both screens. Rapid headless navigation could skip a WordPress page transition. Browser automation uses reduced motion and continues to report uncaught errors.

## Self-Check: PASSED
