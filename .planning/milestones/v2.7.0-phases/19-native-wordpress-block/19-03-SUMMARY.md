---
phase: 19-native-wordpress-block
plan: "03"
subsystem: publishing
tags: [wordpress, listings, block-editor]
provides: ["Installed ZIP and publishing verification"]
affects: [20-visitor-experience-and-accessibility]
key-files:
  modified: [README.md, readme.txt, blocks/shows/editor.css, blocks/shows/editor.js, tests/compat/run.sh, tests/compat/browser-bootstrap.php, tests/compat/shows-block.cjs, tests/compat/PUBLIC-BROWSER.md, tools/release/matrix.py, tools/release/test_release.py, docs/releasing.md]
requirements-completed: [BLOCK-01, BLOCK-02, BLOCK-03, BLOCK-04]
completed: 2026-12-25
---

# Phase 19 plan 03 · Installed ZIP and publishing verification

Commits 850933c, dd6811e and 693f8b1 added the author guide, publishing flow and required evidence. Commits 33b5ffe and a61151f corrected keyboard behavior at 25 selections and made a missing installation manifest a startup error.

The [installed exercise](19-ZIP-ACCEPTANCE.md) passed in WordPress 7.0.9 and 7.1.5 on PHP 8.3.38. The author inserted a block, selected names, recovered from errors, published two copies alongside a shortcode and reopened the post. The anonymous view reflected a date change and cancellation without a post edit. The Linux browser checks and 1,296 independent comparisons passed.

The [complete report](19-RESULTS.json) passed all 127 jobs from a clean checkout of a61151f. Two clean builds matched the focused builds. Both spreadsheet exports matched the baseline. All 31 release-tool tests, six standalone checks, two browser startup checks and five cleanup checks passed. The [review](19-REVIEW.md) records the fixes and the [interface assessment](19-UI-REVIEW.md) records keyboard, layout and contrast results.

This plan completes D-01 through D-04 and BLOCK-01 through BLOCK-04. The version and published upgrade baseline remain 2.6.0.
