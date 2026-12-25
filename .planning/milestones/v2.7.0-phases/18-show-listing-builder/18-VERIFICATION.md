---
phase: 18-show-listing-builder
verified: "2026-12-25T20:00:18Z"
original_verification: "2026-12-25T15:24:28Z"
status: passed
score: 5/5 must-haves verified
covered_files:
  - .github/workflows/compatibility.yml
  - .planning/milestones/v2.7.0-phases/18-show-listing-builder/18-01-PLAN.md
  - .planning/milestones/v2.7.0-phases/18-show-listing-builder/18-01-SUMMARY.md
  - .planning/milestones/v2.7.0-phases/18-show-listing-builder/18-02-PLAN.md
  - .planning/milestones/v2.7.0-phases/18-show-listing-builder/18-02-SUMMARY.md
  - .planning/milestones/v2.7.0-phases/18-show-listing-builder/18-03-PLAN.md
  - .planning/milestones/v2.7.0-phases/18-show-listing-builder/18-03-SUMMARY.md
  - .planning/milestones/v2.7.0-phases/18-show-listing-builder/18-CONTEXT.md
  - .planning/milestones/v2.7.0-phases/18-show-listing-builder/18-DISCUSSION-LOG.md
  - .planning/milestones/v2.7.0-phases/18-show-listing-builder/18-HANDOFF.md
  - .planning/milestones/v2.7.0-phases/18-show-listing-builder/18-PATTERNS.md
  - .planning/milestones/v2.7.0-phases/18-show-listing-builder/18-RESEARCH.md
  - .planning/milestones/v2.7.0-phases/18-show-listing-builder/18-RESULTS.json
  - .planning/milestones/v2.7.0-phases/18-show-listing-builder/18-REVIEW.md
  - .planning/milestones/v2.7.0-phases/18-show-listing-builder/18-SECURITY.md
  - .planning/milestones/v2.7.0-phases/18-show-listing-builder/18-UI-REVIEW.md
  - .planning/milestones/v2.7.0-phases/18-show-listing-builder/18-UI-SPEC.md
  - .planning/milestones/v2.7.0-phases/18-show-listing-builder/18-VALIDATION.md
  - .planning/milestones/v2.7.0-phases/18-show-listing-builder/18-ZIP-ACCEPTANCE.md
  - .planning/milestones/v2.7.0-phases/19-native-wordpress-block/19-RESULTS.json
  - README.md
  - admin/calendar-builder.php
  - admin/db.php
  - admin/listing-builder.php
  - admin/listing-presets.php
  - css/gigpress-admin.css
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
  - scripts/listing-builder.js
  - templates/shows-artist-heading.php
  - templates/shows-list-empty.php
  - templates/shows-list-footer.php
  - templates/shows-tour-heading.php
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/administration-listing.php
  - tests/compat/administration-settings.php
  - tests/compat/browser-bootstrap.php
  - tests/compat/calendar-builder.cjs
  - tests/compat/hardening-uninstall.php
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
  - tools/release/test_release.py
covered_digest: "v2:sha256:55c8ed4205cb08ed864af34890d93fa7f4d520389af527e634d0163705c5e71b"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 18 verification

**Passed** · 5/5 [roadmap criteria](../../v2.7.0-ROADMAP.md#phase-18-show-listing-builder) · 5/5 [requirements](../../v2.7.0-REQUIREMENTS.md#show-listing-builder) · 4/4 [decisions](18-CONTEXT.md)

| Criterion | Requirements | Evidence |
| --- | --- | --- |
| 1. Select and remove by name | BUILD-01 | The [browser exercise](../../../../tests/compat/listing-builder.cjs) used two artists and two venues across searches, then removed one venue with the keyboard. Focus returned to another selection. The [access checks](../../../../tests/compat/administration-listing.php) cover the configured permission. |
| 2. Reproduce display choices | BUILD-02, BUILD-04 | [WordPress shortcode tests](../../../../tests/compat/listing-preview.php) cover scopes, directions, artist order, grouping, limits and menu attributes. An independent [installed package comparison](18-ZIP-ACCEPTANCE.md) matched the rendered IDs, counts and sample in 648 cases. |
| 3. Keep the preview current | BUILD-03 | A change immediately cleared the old code and disabled saving. A delayed response could not replace a later choice. A failed request exposed retry. A valid empty tour remained copyable. An unavailable tour required correction. |
| 4. Publish standalone output | BUILD-04 | Browser copy, clipboard refusal and native manual selection all passed. A signed-out visitor saw the previewed rows in the expected order on published Shortcode blocks, including the yearly menu in the native flow. |
| 5. Reuse private configurations | BUILD-05 | The editor left the page and reopened a saved listing. Updating, renaming and deleting the preset preserved the published listing. Another editor, site key, calendar presets and CSV profiles remained independent. |

## Decisions honored

- **D-01** — [GigPress → Listing Builder](../../../../gigpress.php) follows Shows and uses the same configured capability. The editor did not need Settings access.
- **D-02** — [Native controls](../../../../admin/listing-builder.php) preserve selections across searches. Display controls keep the public defaults and identify whether a limit applies per artist or to the whole listing.
- **D-03** — [Shared preview data](../../../../lib/listing-preview.php) separates matches, displayed rows and the first five in public order. [Live updates](../../../../scripts/listing-builder.js) guard against stale replies. The form and manual field work without scripts.
- **D-04** — [Private presets](../../../../admin/listing-presets.php) store reviewed settings per user and site. No public page depends on the saved record.

## Compatibility

The [complete report](18-RESULTS.json) contains all 125 jobs from `9d7b62b74e645db862c6eea7eb2800c3ab3721b9`. Independent validation checked the full prior inventory, 119 files, the [2.6.0 baseline](../../../../tools/release/baseline.json), both build digests and each result's source revision. The current report also passed the Phase 17 validator.

- Nine public publishing jobs each reported 29 existing listing checks and 16 new builder checks. Nine administration jobs each reported 24 builder checks. Sixteen hardening jobs each reported two preset cleanup checks.
- WordPress 7.0.9 and 7.1.5 each completed single-site and network upgrades from the published ZIP. All four sites retried after rejecting an invalid ZIP, retained 52 calendar identifiers each and reused the saved CSV mapping and calendar preset.
- The browser job checked public navigation, calendar configuration and the listing builder. The final spreadsheet job matched the successful isolated run across three sites. All 23 fields survived, Calc found zero formulas and 5,000 selected rows imported with JavaScript disabled. The native and mapped exports both matched the baseline SHA-256 `b57416f5b6724e963c0d8e856a6327f2020bd66889da867c9ec30f7441c56132`.

| Temporary artifact | SHA-256 |
| --- | --- |
| ZIP | `d149b1647003e0dd97e93e3d199e157ab454e06fddec9e07abcaeb75b84c2526` |
| Manifest | `23341c0a571bf19169cf3bff317dad14a703c57704532cf5eac515b2f74511bd` |

See the [validation notes](18-VALIDATION.md), [implementation review](18-REVIEW.md), [control checks](18-SECURITY.md) and [interface review](18-UI-REVIEW.md). This was a local rehearsal with synthetic version metadata. The published plugin and upgrade baseline remain at 2.6.0.

## Recheck with Phase 19

On December 25, 2026 the original Phase 18 checkout reproduced both archived package digests and its validator accepted all 125 original results. The [Phase 19 rehearsal](../19-native-wordpress-block/19-RESULTS.json) at a61151f retained that job inventory and added two installed block tests. All 119 original package paths are still present.

- **BUILD-01 through BUILD-04** — The listing builder browser exercise passed in local Ubuntu Chromium and on macOS, including keyboard search, the clipboard fallback and publishing. Nine publishing jobs each reported 16 builder checks. Across [1,296 independent combinations](../19-native-wordpress-block/19-ZIP-ACCEPTANCE.md) the shared preview, block and shortcode agreed on counts, order and the limited results. Month and year choices, calendar links and event markup matched.
- **BUILD-05** — Nine administration jobs each reported 24 builder assertions. Sixteen hardening jobs each reported two preset assertions. The browser exercise reopened and changed a saved selection without changing published content. An author without Shows access could preview their own block while the private Listing Builder remained unavailable.

The five original criteria and four decisions remain satisfied. The earlier acceptance records remain tied to their own builds.

## Recheck with Phase 20

The original Phase 18 validator accepted the original 125 results at 9d7b62b. Two fresh builds reproduced the archived ZIP and manifest. The [Phase 20 rehearsal](../20-visitor-experience-and-accessibility/20-RESULTS.json) at 08ddb03 retained those jobs and all 119 earlier plugin paths.

- **BUILD-01 through BUILD-04** — The builder exercised search, grouped limits, empty and stale results, editable filter IDs and copying with or without JavaScript. Nine public jobs now report 18 builder assertions each. The [installed comparison](../20-visitor-experience-and-accessibility/20-ZIP-ACCEPTANCE.md) matched both public renderers and verified that visitor choices leave author previews unchanged.
- **BUILD-05** — The [browser checks](../../../../tests/compat/listing-builder.cjs) reopened the selected filters and ID from a preset. Nine administration jobs now report 25 builder assertions each. Sixteen hardening jobs retain two preset assertions each. Existing permissions and per-user settings remain intact.

All five original criteria and four decisions remain satisfied.
