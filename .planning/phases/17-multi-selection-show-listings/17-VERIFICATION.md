---
phase: 17-multi-selection-show-listings
verified: "2026-12-25T15:24:29Z"
original_verification: "2026-12-24T16:42:49Z"
status: passed
score: 5/5 must-haves verified
covered_files:
  - .github/workflows/compatibility.yml
  - .planning/phases/17-multi-selection-show-listings/17-01-PLAN.md
  - .planning/phases/17-multi-selection-show-listings/17-01-SUMMARY.md
  - .planning/phases/17-multi-selection-show-listings/17-02-PLAN.md
  - .planning/phases/17-multi-selection-show-listings/17-02-SUMMARY.md
  - .planning/phases/17-multi-selection-show-listings/17-03-PLAN.md
  - .planning/phases/17-multi-selection-show-listings/17-03-SUMMARY.md
  - .planning/phases/17-multi-selection-show-listings/17-BASELINE.md
  - .planning/phases/17-multi-selection-show-listings/17-CONTEXT.md
  - .planning/phases/17-multi-selection-show-listings/17-DISCUSSION-LOG.md
  - .planning/phases/17-multi-selection-show-listings/17-RESEARCH.md
  - .planning/phases/17-multi-selection-show-listings/17-RESULTS.json
  - .planning/phases/17-multi-selection-show-listings/17-REVIEW.md
  - .planning/phases/17-multi-selection-show-listings/17-SECURITY.md
  - .planning/phases/17-multi-selection-show-listings/17-UI-REVIEW.md
  - .planning/phases/17-multi-selection-show-listings/17-UI-SPEC.md
  - .planning/phases/17-multi-selection-show-listings/17-VALIDATION.md
  - .planning/phases/18-show-listing-builder/18-RESULTS.json
  - README.md
  - docs/public-template-adoption.md
  - docs/releasing.md
  - lib/calendar-selection.php
  - lib/listing-selection.php
  - output/gigpress_shows.php
  - output/ical.php
  - readme.txt
  - templates/shows-artist-heading.php
  - templates/shows-list-empty.php
  - templates/shows-list-footer.php
  - tests/compat/PUBLIC-BROWSER.md
  - tests/compat/browser-bootstrap.php
  - tests/compat/calendar-builder.cjs
  - tests/compat/custom-csv.cjs
  - tests/compat/listing-preview.php
  - tests/compat/public-layout.php
  - tests/compat/public-listings.cjs
  - tests/compat/public-listings.php
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/preferences.php
  - tests/compat/updates/site.php
  - tools/release/baseline.json
  - tools/release/candidate.py
  - tools/release/matrix.py
  - tools/release/test_release.py
covered_digest: "v2:sha256:fbf0d36135fb731804f3b5e7805694d27d2ef86913f8172f0591065a78138583"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 17 verification

**Passed** · 5/5 [roadmap criteria](../../ROADMAP.md#phase-17-multi-selection-show-listings) · 6/6 [requirements](../../REQUIREMENTS.md#multi-selection-show-listings) · 4/4 [decisions](17-CONTEXT.md)

| Criterion | Requirements | Verified outcome |
| --- | --- | --- |
| 1. Exact membership | PUB-03, PUB-04 | [Migrated data tests](../../../tests/compat/public-listings.php) returned the expected 25 of 26 shows across two artists and 23 with tour and venue restrictions. Repeated IDs produced no duplicate rows. Missing, deleted, malformed or oversized selections stopped the whole request. An active tour without matches produced the empty view. |
| 2. Accurate menus | PUB-05 | Monthly and yearly counts agreed before display limits in all four scopes. An ongoing event appeared under its start month for today and upcoming. [Browser checks](../../../tests/compat/public-listings.cjs) selected a month, displayed all 26 matching events, then restored two on reset. Legacy date links also passed. |
| 3. Compatible output | PUB-06 | Limit two produced three grouped rows and two flat rows. Tied shows stayed in ID order. [Layout and override checks](../../../tests/compat/public-layout.php) covered legacy shortcodes, widgets, custom partials, labels, structured events and subscription destinations. Both browser modes followed the full 26-event calendar. |
| 4. Upgrade continuity | UPD-07 | The [upgrade exercise](../../../tests/compat/updates/browser.cjs) installed published 2.6.0 over 2.4.5 on single sites and networks on both WordPress lines. Each site rejected an invalid ZIP, retried successfully, reused the mapping and calendar, and retained its pending review and 52 event identifiers. |
| 5. Earlier Linux checks | REL-10 | The [Ubuntu job](../../../.github/workflows/compatibility.yml) runs for pull requests, pushes to master or main and manual dispatch. Local Linux Chromium passed the calendar and listing tests. [Offline tests](../../../tools/release/test_release.py) showed that a failed fixture fails the job and that a long stack trace preserves the browser error. Both workflows passed actionlint. |

## Decisions honored

- **D-01** — Accept up to 25 comma-separated IDs per category. Match any member of a category and require all supplied categories. Resolve every member before querying rows or counts.
- **D-02** — Keep per-artist limits and headings for groups, one total limit and the artist column for flat multi-artist output, and a deterministic order for ties.
- **D-03** — Use shared status and date eligibility, count by start period, and preserve the behavior of explicit date requests.
- **D-04** — The bundled multi-selection footer and valid empty view offer one “All dates for this selection” link when enabled. Existing single-ID links and owner templates retain their behavior. The [template guide](../../../docs/public-template-adoption.md) shows how to adapt a copied footer.

## Original integrated rehearsal

The [complete report](17-RESULTS.json) contains 125 passing jobs from one clean checkout of `ee345a667d0cf34d7a89eead1ee12ea314b1a616`. Independent validation checked the full prior inventory, all result revisions, the [2.6.0 baseline](../../../tools/release/baseline.json) and each of the 115 packaged files. Both builds and the separate upgrade sample agreed byte for byte.

| Temporary artifact | SHA-256 |
| --- | --- |
| ZIP | `5c3f9c6d6b87aa4452e9fbe5904980fb8a2ccd1f67ecad556473313b974e757b` |
| Manifest | `74443f777c880a89d604c048a3bb333b1747c50ba72e7fc56c0fc8b3d0344c02` |

See the [validation record](17-VALIDATION.md) for earlier failures and core notices, the [browser review](17-UI-REVIEW.md) for keyboard and viewport coverage, the [code review](17-REVIEW.md) for corrections, and the [control checks](17-SECURITY.md) for each plan.

The [hosted compatibility run](https://github.com/DavidZenz/gigpress/actions/runs/51697657828) passed after the Phase 17 push. The local rehearsal used synthetic 2.7.0 metadata. The plugin remains at 2.6.0. Phase 20 still requires verification of the full milestone before a release can be prepared and approved.

## Recheck with Phase 18

The December 25, 2026 recheck covers changes to the selection and ordering helpers. The two builders now share checkbox handling, and the listing preview uses the same ordering as the public renderer. The original report above remains tied to ee345a6. Its ZIP, manifest, 115 files and 125 results were revalidated in a separate checkout of that revision.

The [new rehearsal](../18-show-listing-builder/18-RESULTS.json) passed all 125 jobs on 9d7b62b. It also passed the original Phase 17 report validator, with the same inventory, archive checksums and published baseline. The new package retained every original file and added four. The [builder review](../18-show-listing-builder/18-REVIEW.md) covers the shared implementation.

- **PUB-03 through PUB-06** — Nine publishing jobs repeated the 29 membership, menu, subscription and template assertions. The public browser test exercised keyboard navigation and the complete calendar on Linux and macOS. The [independent comparison](../18-show-listing-builder/18-ZIP-ACCEPTANCE.md) also confirmed ordering and display counts on the new package.
- **UPD-07** — Both single-site and network upgrades on WordPress 7.0.9 and 7.1.5 retained preferences, records and 52 calendar identifiers per site after the failed ZIP and retry.
- **REL-10** — The workflow triggers and read-only job remain in place. Both workflows passed actionlint 1.7.9. Ubuntu Chromium passed the three browser scripts. All four standalone fixtures and the 30 offline tests passed locally.

All five criteria and four original decisions remain satisfied. The new evidence is local to this integration.
