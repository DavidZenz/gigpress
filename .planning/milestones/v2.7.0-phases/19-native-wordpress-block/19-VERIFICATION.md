---
phase: 19-native-wordpress-block
verified: "2026-12-25T20:00:18Z"
original_verification: "2026-12-25T17:59:27Z"
status: passed
score: 5/5 must-haves verified
covered_files:
  - .github/workflows/compatibility.yml
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-01-PLAN.md
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-01-SUMMARY.md
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-02-PLAN.md
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-02-SUMMARY.md
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-03-PLAN.md
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-03-SUMMARY.md
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-CONTEXT.md
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-DISCUSSION-LOG.md
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-HANDOFF.md
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-PATTERNS.md
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-RESEARCH.md
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-RESULTS.json
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-REVIEW.md
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-SECURITY.md
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-UI-REVIEW.md
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-UI-SPEC.md
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-VALIDATION.md
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-ZIP-ACCEPTANCE.md
  - README.md
  - blocks/shows/block.json
  - blocks/shows/editor.css
  - blocks/shows/editor.js
  - css/gigpress.css
  - docs/releasing.md
  - gigpress.php
  - lib/calendar-selection.php
  - lib/listing-preview.php
  - lib/listing-selection.php
  - lib/public-input.php
  - lib/shows-block.php
  - lib/visitor-filters.php
  - output/gigpress_shows.php
  - readme.txt
  - templates/shows-artist-heading.php
  - templates/shows-list-empty.php
  - templates/shows-list-footer.php
  - templates/shows-tour-heading.php
  - tests/compat/PUBLIC-BROWSER.md
  - tests/compat/browser-bootstrap.php
  - tests/compat/listing-builder.cjs
  - tests/compat/listing-preview.php
  - tests/compat/public-layout.php
  - tests/compat/public-listings.cjs
  - tests/compat/public-listings.php
  - tests/compat/run.sh
  - tests/compat/shows-block.cjs
  - tests/compat/shows-block.php
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/site.php
  - tests/compat/visitor-filters.cjs
  - tests/compat/visitor-filters.php
  - tools/package-release.py
  - tools/release/baseline.json
  - tools/release/candidate.py
  - tools/release/matrix.py
  - tools/release/release.py
  - tools/release/setup-linux.sh
  - tools/release/spreadsheet.py
  - tools/release/test_release.py
covered_digest: "v2:sha256:7e44136cb215a8dbc369804518547f2a8758a8032cfbf340175c2fba2e5d7d92"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 19 verification

**Passed** · 5/5 [roadmap criteria](../../v2.7.0-ROADMAP.md#phase-19-native-wordpress-block) · 4/4 [requirements](../../v2.7.0-REQUIREMENTS.md#native-wordpress-block) · 4/4 [decisions](19-CONTEXT.md)

| Criterion | Requirements | Evidence |
| --- | --- | --- |
| 1. Install and insert | BLOCK-01 | Both installed versions exposed GigPress Shows in the WordPress inserter. The [package exercise](19-ZIP-ACCEPTANCE.md) verified all 123 installed paths and file digests, including block metadata, script, style and PHP callback. |
| 2. Configure in the sidebar | BLOCK-01 | A post author without Shows permission selected artists, a tour and a venue by name or city, changed the display and configured a date menu. A page editor published an empty schedule. The [browser checks](../../../../tests/compat/shows-block.cjs) cover keyboard control and the 25-name boundary. |
| 3. Follow the public order | BLOCK-02 | The [preview](../../../../lib/listing-preview.php) matched independently computed counts, first five rows and public order in 648 cases on each WordPress line. The editor distinguished loading, empty, failed and unavailable states. Retry and correction retained earlier choices. A delayed response could not replace the current result. |
| 4. Reopen and see changes | BLOCK-03 | The saved block contained only listing settings. Both copies reopened with identical choices. Rescheduling and cancelling show 26 updated the public post and menus. Adding a first matching show to a tour updated a separate page and its reopened preview. Neither change required editing the published content. |
| 5. Mix blocks and shortcodes | BLOCK-04 | Two copies and a shortcode initially showed IDs 26 and 25. An anonymous visitor changed each menu and reset only the first block with JavaScript disabled. [Public tests](../../../../tests/compat/shows-block.php) and [owner template checks](../../../../tests/compat/public-layout.php) cover shared selection, markup, calendar links, structured data and overrides. |

## Decisions honored

- **D-01** — A single [GigPress Shows block](../../../../blocks/shows/block.json) starts with upcoming dates and uses native sidebar controls. Private presets stay in the Listing Builder.
- **D-02** — The [editor endpoints](../../../../lib/shows-block.php) authorize the specific post. [Control verification](19-SECURITY.md) records the positive and negative permission cases.
- **D-03** — The [editor](../../../../blocks/shows/editor.js) shows separate matched and displayed totals, a bounded ordered sample, and actionable error states. The [interface review](19-UI-REVIEW.md) covers keyboard and layout observations.
- **D-04** — The [dynamic renderer](../../../../output/gigpress_shows.php) reads live data. The [implementation review](19-REVIEW.md) explains how menu keys use post and occurrence, and why changing block order can affect previously shared dates.

## Integrated result

The [complete report](19-RESULTS.json) contains 127 passing jobs at `a61151f0d5ec259f590f738f191e34444c45348c`. Both clean builds matched the independent [ZIP and manifest](19-ZIP-ACCEPTANCE.md). Validation checked the exact inventory, source revision, runtime identities, baseline, archive and package digests. The 125 existing jobs remain present alongside two new installed editor jobs.

- Nine publishing jobs each reported 19 block, 29 listing and 16 builder assertions. Nine administration jobs repeated 24 builder assertions each. Sixteen hardening jobs each reported two preset assertions.
- WordPress 7.0.9 and 7.1.5 each passed single-site and network upgrades from the published ZIP. All four installations retained 52 calendar identities per site and reused the saved CSV mapping and calendar preset after a failed package and successful retry.
- All six standalone checks passed. Both installed browser flows also passed separately in Ubuntu Chromium. The integrated and standalone spreadsheets each preserved 23 fields across three sites, contained zero formulas and imported 5,000 selected rows. Both exports matched the baseline SHA-256 `b57416f5b6724e963c0d8e856a6327f2020bd66889da867c9ec30f7441c56132`.

The [validation notes](19-VALIDATION.md) cover corrections and retests. This rehearsal used temporary 2.7.0 metadata. The published plugin and upgrade baseline remain 2.6.0. Visitor controls and integrated milestone verification remain in Phase 20.

## Recheck with Phase 20

The original Phase 19 validator accepted the original 127 results at a61151f. Two fresh builds reproduced the archived ZIP and manifest. The [Phase 20 rehearsal](../20-visitor-experience-and-accessibility/20-RESULTS.json) at 08ddb03 retained those jobs and all 123 earlier plugin paths, adding two installed visitor jobs and one PHP helper.

- **BLOCK-01 and BLOCK-02** — The native editor and preview still passed on both WordPress lines. Nine publishing jobs repeated the 19 block and template checks. In [1,296 existing cases](../20-visitor-experience-and-accessibility/20-ZIP-ACCEPTANCE.md) the post-author REST preview, builder and public rows matched the expected order, limits and menu choices.
- **BLOCK-03 and BLOCK-04** — Both installed editor jobs checked publication, reopening, mixed classic menus and live changes. With visitor filters enabled, the duplicated block received a distinct ID. After reordering, a shared link still selected the original block. The [visitor browser](../20-visitor-experience-and-accessibility/20-UI-REVIEW.md) retained the sibling choices while resetting one schedule. The changed date and cancellation also reached the calendar client.

All five original criteria and four decisions remain satisfied. The occurrence-based date keys described above continue to apply to blocks without visitor filters.
