---
phase: 15-import-profiles-and-conflict-management
verified: 2026-12-24T10:47:14Z
pre_phase_16_verification: 2026-12-23T23:04:23Z
status: passed
score: 5/5 must-haves verified
covered_files:
  - .planning/milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-01-PLAN.md
  - .planning/milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-01-SUMMARY.md
  - .planning/milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-02-PLAN.md
  - .planning/milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-02-SUMMARY.md
  - .planning/milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-03-PLAN.md
  - .planning/milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-03-SUMMARY.md
  - .planning/milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-CONTEXT.md
  - .planning/milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-DISCUSSION-LOG.md
  - .planning/milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-HANDOFF.md
  - .planning/milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-RESEARCH.md
  - .planning/milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-RESULTS.json
  - .planning/milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-REVIEW.md
  - .planning/milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-SECURITY.md
  - .planning/milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-UI-REVIEW.md
  - .planning/milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-UI-SPEC.md
  - .planning/milestones/v2.6.0-phases/15-import-profiles-and-conflict-management/15-VALIDATION.md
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
  - admin/handlers.php
  - admin/import-export.php
  - css/gigpress-admin.css
  - gigpress.php
  - lib/mutation-lock.php
  - scripts/gigpress-admin.js
  - tests/compat/CSV-BROWSER.md
  - tests/compat/browser-bootstrap.php
  - tests/compat/csv-mapping.php
  - tests/compat/custom-csv.cjs
  - tests/compat/fixtures/csv/release.csv
  - tests/compat/hardening-import-preview.php
  - tests/compat/release-csv.cjs
  - tests/compat/selection-csv.cjs
  - tests/compat/updates/site.php
  - tools/package-release.py
  - tools/release/candidate.py
  - tools/release/matrix.py
  - tools/release/spreadsheet.py
covered_digest: "v2:sha256:024396fd125e0c141c8e928e85c391474943db9f6aa33f9c8459a5c9627647e4"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 15 verification

**Passed** · 5/5 criteria · 5/5 requirements · 4/4 [decisions](15-CONTEXT.md)

| Requirement | Evidence |
| --- | --- |
| CSV-08 | The [profile checks](../../../../tests/compat/hardening-import-preview.php) verified saved preferences and absence of show values. The user saved a profile, reused it with different records, updated it, renamed it and deleted it without changing shows. A second account could not see the profile. |
| CSV-09 | A reordered header in WordPress and a changed label in Chromium both caused a warning and a fresh mapping review. The date format had to be selected again. The server required acknowledgment before using the repaired layout. |
| CSV-10 | The preview distinguished Ready, Already exists, Duplicate in file, Conflict and Invalid. Existing shows had links and within-file duplicates named the earlier row. The browser displayed saved postal code 00100 alongside incoming 00200. |
| CSV-11 | The [no-script capacity check](../../../../tests/compat/selection-csv.cjs) selected none, two rows on separate pages and all 5,000 on a new upload. The show counts were 26, 28 and 5,028. Native review readback separately verified source rows 3 and 27. Ineligible selections, partial forms, stale pages, expired reviews and newly conflicting records were refused. Older pending reviews remained usable. |
| CSV-12 | [Browser downloads](../../../../tests/compat/custom-csv.cjs) before and after confirmation matched and listed only rows 4, 5 and 6. The retry added one corrected show alongside a previously imported show. WordPress checks verified a late conflict, owner and site boundaries, expiration and cleanup. The native and custom exports matched the original reference digest. |

## Evidence and limits

The [results](15-RESULTS.json) cover 25 targeted jobs at `12cf665`. The first run passed 24 jobs. One WordPress extraction failed due to temporary Docker space pressure. The same job passed on a separate retry with the same revision and pinned runtime. The report retains the original failure. Each of eight preview cells passed 47 assertions. Both single and network installs on both WordPress lines preserved pending reviews and all 52 calendar identifiers.

The [validation record](15-VALIDATION.md) includes the offline release suite, updater checks and the three-site Calc comparison. See the [code review](15-REVIEW.md), [UI acceptance](15-UI-REVIEW.md) and [control checks](15-SECURITY.md). Verification of shared dependencies was refreshed for [Phase 13](../13-release-workflow-improvements/13-VERIFICATION.md) and [Phase 14](../14-flexible-csv-imports/14-VERIFICATION.md).

Upgrade tests used temporary 2.6.0 builds. Production stays at 2.5.0. Run the entire 125-job inventory on the integrated candidate in Phase 16.

## Integrated verification after Phase 16 · 2026-12-24

The [complete rehearsal](../16-advanced-calendar-subscriptions/16-RESULTS.json) passed 125 jobs at `d2f56d8`. Only planning documents changed through `1684d33`. The integrated run exercised profile reuse and correction reports through the custom transfer. The separate no-script test imported sparse choices across pages and all 5,000 rows. The runner now requires both outcomes. The opt-in uninstall path still purges CSV previews before clearing current-site calendar presets. No selection, profile or report code changed.
