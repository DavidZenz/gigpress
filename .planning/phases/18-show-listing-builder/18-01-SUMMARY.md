---
phase: 18-show-listing-builder
plan: "01"
subsystem: publishing
tags: [wordpress, listings, shortcodes]
provides: ["Shared listing settings and preview"]
affects: [19-native-wordpress-block]
key-files:
  modified: [lib/listing-preview.php, lib/listing-selection.php, lib/calendar-selection.php, admin/calendar-builder.php, output/gigpress_shows.php, tests/compat/listing-preview.php, tests/compat/public-listings.php]
requirements-completed: []
completed: 2026-12-25
---

# Phase 18 plan 01 · Shared listing settings and preview

Commits c55767e and e3f3b09 implement D-02 and D-03. Both authoring forms accept native checkboxes or canonical scalar IDs. The listing builder serializes validated, non-default options. Counts apply per-artist limits before summation. A bounded query samples at most five shows using the public ordering. Visitor date parameters never enter the preview.

WordPress 7.1.5 on PHP 8.3 passed 44 checks in layout-main after serialization and 57 after sampling. The grouped example yielded three rows, the flat list two and an unlimited result five sample rows from 25 matches. The 378 settings-sections checks passed after extracting common selection rules. UI and publication coverage follow in plans 02 and 03.

## Deviations from plan

Extracted the existing checkbox handling into a common helper. Only the legacy calendar form accepts a blank scalar as unrestricted.
