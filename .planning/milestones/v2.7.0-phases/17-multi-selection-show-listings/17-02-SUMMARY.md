---
phase: 17-multi-selection-show-listings
plan: "02"
subsystem: publishing
tags: [wordpress, listings, shortcodes]
provides: ["Matching date menus and subscription destinations"]
affects: [18-show-listing-builder]
key-files:
  modified: [output/gigpress_shows.php, lib/listing-selection.php, templates/shows-list-footer.php, tests/compat/public-listings.php, tests/compat/public-layout.php, README.md, readme.txt, templates/shows-list-empty.php, templates/shows-artist-heading.php, tests/compat/browser-bootstrap.php, tests/compat/public-listings.cjs, docs/public-template-adoption.md]
requirements-completed: [PUB-05, PUB-06]
duration: 5 min
completed: 2026-12-24
---

# Phase 17 plan 02 · Matching date menus and subscription destinations

Commits 321dbcf and aaa1343 implement D-03 and D-04. Standalone and embedded menus share the renderer’s category and scope checks and count by start date. Explicit date links still remove the display limit. The bundled footer and valid empty view use the normalized all-dates selection. Individual artist icons remain available on legacy grouped listings. The template and publishing guides describe adoption.

All ten migrated public cases passed on WordPress 7.1.5 and PHP 8.3, including 41 layout checks and 13 override checks. Chromium exercised native keyboard selection, reset and the 26-event calendar with JavaScript on at 1280px and off at 320px. A separate rollback-only check measured two show queries for a grouped limit, unchanged after adding 100 unselected artists. The disposable site was removed. Plan 03 will run the browser check in CI.
