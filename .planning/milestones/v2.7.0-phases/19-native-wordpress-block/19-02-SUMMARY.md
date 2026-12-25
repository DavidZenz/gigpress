---
phase: 19-native-wordpress-block
plan: "02"
subsystem: publishing
tags: [wordpress, listings, block-editor]
provides: ["Post-scoped lookups and live editing"]
affects: [20-visitor-experience-and-accessibility]
key-files:
  modified: [gigpress.php, lib/shows-block.php, blocks/shows/block.json, blocks/shows/editor.js, blocks/shows/editor.css, tests/compat/shows-block.php, tests/compat/shows-block.cjs, tests/compat/browser-bootstrap.php, tests/compat/run.sh, tools/package-release.py, tools/release/candidate.py]
requirements-completed: []
completed: 2026-12-25
---

# Phase 19 plan 02 · Post-scoped lookups and live editing

Commits 2cce480 and fc3e0f3 implement D-01 through D-03. Post-specific REST permission callbacks guard the two read operations. The inspector uses WordPress controls and the preview shows counts and a bounded sample. Only choices are stored in the listing attribute.

All 73 focused layout checks passed on WordPress 7.1.5 with PHP 8.3. The writer lacked Shows permission, could preview their own post, and could not preview someone else's draft. Anonymous access failed. Chromium inserted the block, searched by name and city, removed a stale tour, switched grouping and order, and recovered from an out-of-order response and a failed request. The grouped limit showed three rows across two artists. The total limit showed two. Screens at 1440 and 375 pixels confirmed readable rows.

The block-specific synthetic writer uses a separate fixture case. The next plan verifies the saved post and mixed public page from both packaged installations.
