---
phase: 20-visitor-experience-and-accessibility
plan: "02"
subsystem: publishing
tags: [wordpress, listings, accessibility, calendar]
provides: ["Authoring and block identity"]
key-files:
  modified: [lib/listing-preview.php, admin/listing-builder.php, scripts/listing-builder.js, css/gigpress-admin.css, blocks/shows/editor.js, tests/compat/shows-block.cjs, tests/compat/visitor-filters.cjs, tests/compat/visitor-filters.php, tests/compat/listing-builder.cjs, tests/compat/listing-preview.php, tests/compat/administration-listing.php]
requirements-completed: []
completed: 2026-12-25
---

# Phase 20 plan 02 · Authoring and block identity

Commits 17c2ee1 and 67bbd8a connect D-01 and D-02 to the builder, presets and inspector. The builder gives each new configuration a suggested key and the authored shortcode only includes it when controls are enabled. A block stores a generated key as part of its existing listing attribute. A newly mounted duplicate receives its own key. The earlier post and occurrence menu continues to work for listings without visitor filters.

WordPress 7.1.5 on PHP 8.3 passed all eight administration cases and 92 public layout assertions. In Chromium, the native and enhanced Listing Builder tests covered generating, validating, saving, reopening and publishing a keyed shortcode. The author used the native inserter and all four toggles. WordPress duplicated the block, saved two distinct keys and reopened the same pair. After moving the second block above the first and saving, a previously copied URL still selected artist 3 on the original. The Phase 19 editor browser exercise also passed. Both local sites reported successful cleanup. Installed packages and the full navigation exercise follow in plan 04.
