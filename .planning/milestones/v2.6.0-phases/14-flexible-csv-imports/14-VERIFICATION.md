---
phase: 14-flexible-csv-imports
verified: 2026-12-24T10:47:14Z
pre_phase_16_verification: 2026-12-23T23:04:02Z
pre_phase_15_verification: 2026-12-23T18:31:58Z
status: passed
score: 5/5 must-haves verified
covered_files:
  - .github/workflows/compatibility.yml
  - .planning/milestones/v2.6.0-phases/14-flexible-csv-imports/14-01-PLAN.md
  - .planning/milestones/v2.6.0-phases/14-flexible-csv-imports/14-01-SUMMARY.md
  - .planning/milestones/v2.6.0-phases/14-flexible-csv-imports/14-02-PLAN.md
  - .planning/milestones/v2.6.0-phases/14-flexible-csv-imports/14-02-SUMMARY.md
  - .planning/milestones/v2.6.0-phases/14-flexible-csv-imports/14-03-PLAN.md
  - .planning/milestones/v2.6.0-phases/14-flexible-csv-imports/14-03-SUMMARY.md
  - .planning/milestones/v2.6.0-phases/14-flexible-csv-imports/14-CONTEXT.md
  - .planning/milestones/v2.6.0-phases/14-flexible-csv-imports/14-DISCUSSION-LOG.md
  - .planning/milestones/v2.6.0-phases/14-flexible-csv-imports/14-HANDOFF.md
  - .planning/milestones/v2.6.0-phases/14-flexible-csv-imports/14-RESEARCH.md
  - .planning/milestones/v2.6.0-phases/14-flexible-csv-imports/14-RESULTS.json
  - .planning/milestones/v2.6.0-phases/14-flexible-csv-imports/14-REVIEW.md
  - .planning/milestones/v2.6.0-phases/14-flexible-csv-imports/14-SECURITY.md
  - .planning/milestones/v2.6.0-phases/14-flexible-csv-imports/14-UI-REVIEW.md
  - .planning/milestones/v2.6.0-phases/14-flexible-csv-imports/14-UI-SPEC.md
  - .planning/milestones/v2.6.0-phases/14-flexible-csv-imports/14-VALIDATION.md
  - .planning/milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-RESULTS.json
  - .planning/milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-RESULTS.json
  - README.md
  - admin/csv-custom-view.php
  - admin/csv-custom.php
  - admin/csv-export.php
  - admin/csv-mapping.php
  - admin/csv-preview.php
  - admin/csv-profiles.php
  - admin/csv-report.php
  - admin/csv-selection.php
  - admin/csv.php
  - admin/import-export.php
  - changelog.txt
  - css/gigpress-admin.css
  - docs/audits/2.4.5-package-manifest.json
  - docs/audits/2.4.5-validation.json
  - docs/releasing.md
  - gigpress.php
  - readme.txt
  - tests/compat/CSV-BROWSER.md
  - tests/compat/csv-mapping.php
  - tests/compat/custom-csv.cjs
  - tests/compat/fixtures/csv/release.csv
  - tests/compat/hardening-import-preview.php
  - tests/compat/release-csv.cjs
  - tests/compat/selection-csv.cjs
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/compose.yaml
  - tests/compat/updates/site.php
  - tools/package-release.py
  - tools/release/baseline.json
  - tools/release/candidate.py
  - tools/release/diagnostics.py
  - tools/release/matrix.py
  - tools/release/spreadsheet.py
  - tools/release/test_release.py
covered_digest: "v2:sha256:c50de67106f4267c0606df311bc6cb8b715e2793f43ec9aac345fe51fbf534d8"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 14 verification

**Passed** · 5/5 criteria · 5/5 requirements · 4/4 [decisions](14-CONTEXT.md)

| Requirement | Evidence |
| --- | --- |
| CSV-03 | The [parser suite](../../../../tests/compat/csv-mapping.php) checked comma, semicolon and tab files, quoted newlines, UTF-8, leading zeros and invalid records. The browser displayed five sample records and let the user override an incorrect separator. The shared reader retains site, 2 MB and 5,000-row limits. |
| CSV-04 | A reordered schedule mapped Band, Show Date, Town and other aliases. Unknown columns could be ignored. Checks covered missing fields, two columns assigned to Artist and a required field in position 100. |
| CSV-05 | The [browser test](../../../../tests/compat/custom-csv.cjs) interpreted 06/05/2032 as June 5 and then May 6 after remapping. The server required an explicit acknowledgment. An impossible date was rejected. Blank times stayed unspecified and midnight was stored as 00:00:00. |
| CSV-06 | The preview preserved existing show snapshots and displayed original and interpreted values, reasons and source rows. Back invalidated the previous confirmation and retained the mapping. The [WordPress checks](../../../../tests/compat/hardening-import-preview.php) verified the related post, literal text and date directly. Confirmation imported only the two ready shows on the browser site. |
| CSV-07 | The [three-site comparison](14-RESULTS.json) matched the native template, Calc round trip and custom export byte for byte with 23 fields and zero formulas. Nine native workflow checks passed. All four single-site and network upgrade scenarios retained the previously pending native review and all 52 calendar identifiers. |

## Original Phase 14 evidence and limits

The [validation record](14-VALIDATION.md) covers the six tasks. The [review](14-REVIEW.md), [UI evidence](14-UI-REVIEW.md) and [control checks](14-SECURITY.md) have no outstanding issues. Reviews are private to the user and site for 15 minutes. Custom files support 100 source columns and display 25 review rows per page. Confirmation includes every ready row across pages. Saved profiles, row selection and issue reports belong to Phase 15.

The 23 targeted checks ran on `39ab537`. The final browser test matches `dde4d55`. Subsequent changes were confined to tests and documentation. The upgrade fixture used a temporary 2.6.0 build. Production remains at 2.5.0. The full 125-job release qualification remains due on the integrated milestone.

## Reverification after Phase 15 · 2026-12-23

Phase 15 adds optional saved mappings and selection to the [existing import workflow](../../../../admin/csv-preview.php). All ready rows are initially selected. Importers can now deselect individual rows, including across pages. Private correction reports are available for issues.

The [new targeted results](../15-import-profiles-and-conflict-management/15-RESULTS.json) cover all 23 Phase 14 scenarios and two full workflow cells. Four PHP branches passed all 61 mapping assertions. The browser exercised the three delimiters, ambiguous dates, empty review recovery, remapping, pagination and cancellation with real files. The 47 WordPress assertions on eight supported combinations include related posts, midnight, literal values and unchanged snapshots before confirmation. Prior pending reviews remain usable.

The updated transfer test matched native, spreadsheet and custom exports on three sites. Keyboard and no-script tests included an additional [5,000-row exercise](../../../../tests/compat/selection-csv.cjs). All four upgrade sites retained their native review. No original criterion was removed.

## Integrated verification after Phase 16 · 2026-12-24

The [complete rehearsal](../16-advanced-calendar-subscriptions/16-RESULTS.json) passed 125 jobs at `d2f56d8`. Only planning documents changed through `1684d33`. The shared spreadsheet runner now checks selection capacity separately. The three original sites still reproduced the same 23 fields and identical native and mapped export bytes, with zero formulas. No mapping or parser code changed. Both WordPress lines retained pending reviews on single sites and networks through native updates.
