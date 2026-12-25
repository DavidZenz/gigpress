---
phase: 18-show-listing-builder
plan: "03"
subsystem: publishing
tags: [wordpress, listings, shortcodes]
provides: ["Private presets and publishing"]
affects: [19-native-wordpress-block]
key-files:
  modified: [README.md, admin/db.php, admin/listing-builder.php, admin/listing-presets.php, css/gigpress-admin.css, docs/releasing.md, lib/listing-preview.php, readme.txt, scripts/listing-builder.js, tests/compat/ADMIN-BROWSER.md, tests/compat/administration-listing.php, tests/compat/hardening-uninstall.php, tests/compat/listing-builder.cjs, tools/release/matrix.py, tools/release/test_release.py]
requirements-completed: [BUILD-01, BUILD-02, BUILD-03, BUILD-04, BUILD-05]
completed: 2026-12-25
---

# Phase 18 plan 03 · Private presets and publishing

Commits 599bc51 and f161d5d implement and exercise D-04. Presets store names and normalized settings in site-specific user metadata. A save or update rechecks the reviewed settings. Rename and confirmed deletion operate on the selected record. Cleanup respects the site's existing uninstall preference. The copied shortcode contains the entire public configuration.

Commits 45f6b14, 90c3ed2 and 9d7b62b require browser and server evidence, clarify display limits, keep labels paired with validated choices and document publication. The release checker requires all 42 named builder checks across the three relevant workflows and successful browser output. Its tests reject reports missing the new evidence.

WordPress 7.1.5 on PHP 8.3 passed 402 settings checks, 17 uninstall checks and 310 checks in the complete hardening scenario. The editor reopened, changed, renamed and deleted a listing. Anonymous visitors retained the original ordered rows. Private calendar and CSV preferences and another site's listing key survived. WordPress 7.0.9 on PHP 8.6 also passed the browser exercise. The [ZIP acceptance](18-ZIP-ACCEPTANCE.md) adds an independent comparison across 648 combinations. All 30 offline release tests passed. The [phase validation](18-VALIDATION.md) records the integrated run from the clean source commit.

## Deviations from plan

Added the builder exercise to the existing isolated browser job to retain the complete 125-job inventory. The WordPress plugin version and the published upgrade baseline remain 2.6.0.
