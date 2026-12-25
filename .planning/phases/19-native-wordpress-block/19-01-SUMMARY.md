---
phase: 19-native-wordpress-block
plan: "01"
subsystem: publishing
tags: [wordpress, listings, block-editor]
provides: ["Dynamic block and shared public renderer"]
affects: [20-visitor-experience-and-accessibility]
key-files:
  modified: [gigpress.php, blocks/shows/block.json, blocks/shows/editor.js, lib/shows-block.php, lib/public-input.php, output/gigpress_shows.php, templates/shows-artist-heading.php, tests/compat/shows-block.php, tests/compat/public-listings.php, tests/compat/public-layout.php, tools/package-release.py, tools/release/candidate.py]
requirements-completed: []
completed: 2026-12-25
---

# Phase 19 plan 01 · Dynamic block and shared public renderer

Commits ec9ae58 and 96843f1 implement D-01 and D-04. The editor stores a listing object and the PHP callback validates it before using the public renderer. Each instance has its own date query and heading IDs based on the post and position. Classic date links continue to work.

WordPress 7.1.5 on PHP 8.3 passed 62 layout checks after registration. Two builds from ec9ae58 produced identical 122-file archives. Chromium inserted GigPress Shows using the real inserter and showed the default Upcoming selection from a read-only ZIP extraction. The full public publishing scenario passed 292 assertions after date isolation, including classic date handling, owner templates, structured data and subscriptions. The temporary site was removed.

The editor controls and the installed browser exercise on both lines follow in the next plans.
