---
phase: 20-visitor-experience-and-accessibility
verified: "2026-12-25T20:00:05Z"
status: passed
score: 5/5 must-haves verified
covered_files:
  - .github/workflows/compatibility.yml
  - .github/workflows/release.yml
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-01-PLAN.md
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-01-SUMMARY.md
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-02-PLAN.md
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-02-SUMMARY.md
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-03-PLAN.md
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-03-SUMMARY.md
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-04-PLAN.md
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-04-SUMMARY.md
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-CONTEXT.md
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-DISCUSSION-LOG.md
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-HANDOFF.md
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-PATTERNS.md
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-RESEARCH.md
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-RESULTS.json
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-REVIEW.md
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-SECURITY.md
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-UI-REVIEW.md
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-UI-SPEC.md
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-VALIDATION.md
  - .planning/milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-ZIP-ACCEPTANCE.md
  - README.md
  - admin/listing-builder.php
  - admin/listing-presets.php
  - blocks/shows/block.json
  - blocks/shows/editor.css
  - blocks/shows/editor.js
  - changelog.txt
  - css/gigpress-admin.css
  - css/gigpress.css
  - docs/public-template-adoption.md
  - docs/releasing.md
  - gigpress.php
  - lib/calendar-selection.php
  - lib/listing-preview.php
  - lib/listing-selection.php
  - lib/public-input.php
  - lib/shows-block.php
  - lib/visitor-filters.php
  - output/gigpress_shows.php
  - output/ical.php
  - readme.txt
  - scripts/listing-builder.js
  - templates/shows-artist-heading.php
  - templates/shows-list-empty.php
  - templates/shows-list-footer.php
  - templates/shows-list.php
  - templates/shows-tour-heading.php
  - tests/compat/PUBLIC-BROWSER.md
  - tests/compat/administration-listing.php
  - tests/compat/browser-bootstrap.php
  - tests/compat/calendar-builder.cjs
  - tests/compat/listing-builder.cjs
  - tests/compat/listing-preview.php
  - tests/compat/public-filtered-calendar.php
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
covered_digest: "v2:sha256:ddc3ad4031fc9ca6f37f9fed5b7a80c9095de66b0bf61092ce426e9a1652a6ba"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 20 verification

**Passed** · 5/5 [roadmap criteria](../../v2.7.0-ROADMAP.md#phase-20-visitor-experience-and-accessibility) · 5/5 [requirements](../../v2.7.0-REQUIREMENTS.md#visitor-experience-and-accessibility) · 4/4 [approved decisions](20-CONTEXT.md)

| Criterion | Requirement | Evidence |
| --- | --- | --- |
| 1. Narrow a published selection | VISIT-01 | The Listing Builder, native block and shortcode offer opt-in artist, tour, venue and date choices. The [public fixture](../../../../tests/compat/visitor-filters.php) verifies fixed scopes, limits, valid empty intersections and unavailable filters. Existing menus, template lookup and publisher settings remain effective. |
| 2. Share or reset one view | VISIT-02 | The [browser test](../../../../tests/compat/visitor-filters.cjs) duplicated and reordered a block beside a shortcode. A second signed-out reader restored the selected show. Reload, history and Reset retained neighboring choices and repeated, dotted and nested page arguments. |
| 3. Read and operate the listing | VISIT-03 | With page scripts disabled, a keyboard user changed filters, submitted them, recovered from no matches and reached calendar actions. [Interface checks](20-UI-REVIEW.md) covered eight widths, readable statuses and separate axe scans of all three surfaces. |
| 4. Subscribe across dates | FEED-08 | The [installed exercise](20-ZIP-ACCEPTANCE.md) verified 24 precise events for a 20-row month, a valid empty calendar, retained history, ongoing shows and a changed event with the same UID. A calendar client refreshed twice and showed one cancellation on the new date. |
| 5. Rehearse the full milestone | REL-11 | Four byte-identical builds of 08ddb03, including the two required rehearsal builds, matched all 124 file entries. The [129-job report](20-RESULTS.json) retains all 127 previous jobs. All eight standalone checks and 32 release-tool tests passed separately. |

## Decisions honored

- **D-01** — All visitor options start off. The public query intersects requested IDs with the eligible choices of the published listing before applying display limits.
- **D-02** — Enabled listings carry their own persistent key. Repeated links stay separate from legacy date menus. When reusing a shortcode, the [author guide](../../../../README.md#let-visitors-find-a-show) explains how to preserve identity across reordering.
- **D-03** — Native controls, Apply and Reset, full selected labels and readable statuses work without public JavaScript. Theme owners retain their [template overrides](../../../../docs/public-template-adoption.md#visitor-filters-and-calendar-links).
- **D-04** — The displayed month and display limit apply to the page. The calendar follows the effective artist, tour and venue combination across dates under the site’s history setting. The link refers to its explanation.

## Integrated result

The [rehearsal](20-RESULTS.json) used `08ddb0338d30c015fc0e3e4686883a3ef87cd8a1` with temporary 2.7.0 metadata. Every job passed and none was missing. The nine public publishing jobs each reported 29 existing listing, 18 builder, 19 block, 26 visitor and 87 all-dates calendar assertions. The four installed browser jobs matched the exact ZIP and manifest digests.

Single-site and multisite installations on WordPress 7.0.9 with PHP 8.6.1 and WordPress 7.1.5 with PHP 8.3.38 upgraded from 2.4.5 to 2.6.0 and then to the rehearsal package. Each retained 52 calendar identities and both saved preferences through the failed installation and retry. Both spreadsheet runs covered 23 fields, zero formulas and 5,000 selected rows across three sites. Both exports matched the pinned digest.

The [validation notes](20-VALIDATION.md), [implementation review](20-REVIEW.md) and [control verification](20-SECURITY.md) have no open findings. The phase is ready for the v2.7.0 milestone audit. The repository version and published upgrade baseline remain 2.6.0. No release was created.
