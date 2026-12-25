---
phase: 20-visitor-experience-and-accessibility
plan: "01"
subsystem: publishing
tags: [wordpress, listings, accessibility, calendar]
provides: ["Scoped visitor queries and persistent links"]
key-files:
  modified: [lib/visitor-filters.php, lib/public-input.php, lib/listing-selection.php, output/gigpress_shows.php, tests/compat/visitor-filters.php, tests/compat/public-listings.php]
requirements-completed: []
completed: 2026-12-25
---

# Phase 20 plan 01 · Scoped visitor queries and persistent links

Commits f1bffa9 and b602c7a implement the public part of D-01 and D-02. The opt-in controls use the publisher’s eligible source before display limits. Invalid and disjoint selections are distinct. Legacy menus retain their original keys and can carry a sibling visitor choice. A copied shortcode with an identical key gets a distinct occurrence suffix. Separate author-provided keys give reordered listings permanent identities.

The initial test failed five new assertions against the original renderer and passed the classic isolation check. The real WordPress 7.1.5 layout fixture on PHP 8.3 then passed all 79 checks and subsequently all 89 with periods, fixed months, grouped limits, duplicates and mixed menu cases. The package builder and independent verifier already include tracked PHP under `lib/`. No inventory edit is necessary. Installed checks follow in plan 04.
