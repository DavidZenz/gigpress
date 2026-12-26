---
phase: 21-advanced-show-management
verified: "2026-12-26T21:02:20Z"
status: passed
score: 5/5 must-haves verified
covered_files:
  - .github/workflows/compatibility.yml
  - .github/workflows/release.yml
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-01-PLAN.md
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-01-SUMMARY.md
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-02-PLAN.md
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-02-SUMMARY.md
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-03-PLAN.md
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-03-SUMMARY.md
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-04-PLAN.md
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-04-SUMMARY.md
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-BASELINE.md
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-CONTEXT.md
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-DISCUSSION-LOG.md
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-PATTERNS.md
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-RESEARCH.md
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-RESULTS.json
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-REVIEW.md
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-SECURITY.md
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-UI-REVIEW.md
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-UI-SPEC.md
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-VALIDATION.md
  - .planning/milestones/v2.8.0-phases/21-advanced-show-management/21-ZIP-ACCEPTANCE.md
  - README.md
  - admin/db.php
  - admin/handlers.php
  - admin/listing-builder.php
  - admin/new.php
  - admin/permanent-delete.php
  - admin/show-list.php
  - admin/show-selection.php
  - admin/shows.php
  - css/gigpress-admin.css
  - docs/releasing.md
  - gigpress.php
  - lib/calendar-selection.php
  - lib/calendar-state.php
  - lib/feed-response.php
  - lib/listing-selection.php
  - lib/mutation-lock.php
  - lib/public-input.php
  - scripts/gigpress-admin.js
  - scripts/listing-builder.js
  - scripts/listing-filters.js
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/administration-entry.php
  - tests/compat/administration-list.php
  - tests/compat/administration-listing.php
  - tests/compat/browser-bootstrap.php
  - tests/compat/calendar-builder.cjs
  - tests/compat/hardening-admin-usability.php
  - tests/compat/hardening-archive-bench.php
  - tests/compat/hardening-uninstall.php
  - tests/compat/hardening.php
  - tests/compat/listing-builder.cjs
  - tests/compat/run.sh
  - tests/compat/show-management.cjs
  - tests/compat/show-management.php
  - tests/compat/shows-block.cjs
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/run.sh
  - tests/compat/updates/site.php
  - tests/compat/visitor-filters.cjs
  - tools/package-release.py
  - tools/release/baseline.json
  - tools/release/candidate.py
  - tools/release/matrix.py
  - tools/release/release.py
  - tools/release/spreadsheet.py
  - tools/release/test_release.py
covered_digest: "v2:sha256:de69aacd61569e1314f7d9ad6c6cca63a56a9ce12ffae076e56ae52f5fdc54f9"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 21 verification

**Passed** · 5/5 [roadmap criteria](../../v2.8.0-ROADMAP.md#phase-21-advanced-show-management) · 6/6 [requirements](../../v2.8.0-REQUIREMENTS.md#advanced-show-management) · 4/4 [decisions](21-CONTEXT.md)

| Criterion | Requirements and decisions | Evidence |
| --- | --- | --- |
| 1. Find performances by text, number, dates and status | FIND-01, FIND-02 · D-01, D-02 | The [list tests](../../../../tests/compat/show-management.php) cover all four text fields, literal wildcard characters, exact show numbers, excluded notes and Trash, inclusive overlap and single date bounds. The [browser](../../../../tests/compat/show-management.cjs) checks the correction path and counts. |
| 2. Combine multiple names | FIND-03 · D-03 | The [baseline](21-BASELINE.md) reproduced the unrelated result. The corrected query returns the exact 24 visible IDs when the first two artists are checked. Artists, venues and tours intersect. Removed, invalid and oversized groups show a correction path with no unrelated results. |
| 3. Preserve the list while navigating or acting | FIND-04 · D-04 | [Administration cases](../../../../tests/compat/administration-list.php) cover tied order, page bounds and status-preserving Undo. Installed browsers exercise Edit, Copy, direct lookup and return. The [HTTP test](../../../../tests/compat/browser-bootstrap.php) verifies row Trash with another show checked, cancel, replay and exact bulk changes. |
| 4. Review exactly the checked shows | SEL-01, SEL-02 · D-04 | The [selection tests](../../../../tests/compat/show-management.php) check user and site isolation, changing pages, current-page selection, expiry and a stale second tab. The review shows names and dates. The browser checks the exact IDs and count, preserves checks on cancel and clears them on request. The 301-show test restores the original statuses and leaves unchecked neighbors alone. |
| 5. Work across supported sites and archive sizes | FIND-01–04, SEL-01–02 · D-01–04 | The [interface review](21-UI-REVIEW.md) covers keyboard and native submissions on WordPress 7.0.9 and 7.1.5, including a 320-pixel viewport. [Archive measurements](21-VALIDATION.md) show a fixed number of queries per operation across 1,000 to 50,000 rows. |

## Integration and limits

The [query](../../../../admin/show-list.php), [selection store](../../../../admin/show-selection.php) and [Shows form](../../../../admin/shows.php) use the same parsed filters. The form signs the displayed rows and selection revision. The separate [Trash review](../../../../admin/handlers.php) checks its own intent before changing statuses. Selections expire two hours after their last change and may disappear earlier if the cache evicts them. Search and selection introduce no schema change.

The [implementation review](21-REVIEW.md), [control checks](21-SECURITY.md) and [validation](21-VALIDATION.md) found no remaining blocker. At `d8622aa`, all 33 release tool tests and [129 compatibility jobs](21-RESULTS.json) passed. The [ZIP rehearsal](21-ZIP-ACCEPTANCE.md) exercised the verified 2.7.1 baseline, four upgrade paths and the unchanged spreadsheet workflow. The WordPress 7.0 PHP 8.6 notices match the archived evidence. Browser evidence covers Chromium. No screen-reader speech or production timing claim is made.

All four plans and eight tasks are complete. The four planned artifacts and their integration points passed the independent file and link checks. Bulk field changes and their Undo belong to [Phase 22](../../v2.8.0-ROADMAP.md#phase-22-bulk-editing). The published plugin stays at 2.7.1.

## Rechecked with Phase 22

On December 26 the shared Shows code, administration cases, styles and package checks changed. The [Phase 22 run](../22-bulk-editing/22-RESULTS.json) verified the same five Phase 21 criteria on `0b55b27`. The original [Phase 21 report](21-RESULTS.json) and [package exercise](21-ZIP-ACCEPTANCE.md) remain available for comparison.

- All four original plans, their integration checks and the four recorded decisions were rechecked. The nine administration jobs retained all 358 navigation and 34 single-show checks per job, including the two-artist example, exact page membership, date boundaries and mixed-status recovery.
- Both installed sites passed the existing keyboard, no-script, 320-pixel, filter, selection, return and Trash checks. The [bulk workflow](../../../../tests/compat/bulk-editing.cjs) also verified the new action on results and review, including a return to the same selection after cancel.
- The [archive rerun](../22-bulk-editing/22-VALIDATION.md#archive-and-selection) passed 31 checks. At 50,000 shows, text search, combined filters and selected review used two, four and five queries respectively. The exact-ID regression edited and restored 301 selected shows without changing two unchecked neighbors.

## Rechecked with Phase 23

On December 26 the shared files were rechecked against `3769115` in the [Phase 23 rehearsal](../23-multiple-date-scheduling/23-ZIP-ACCEPTANCE.md). The [129-job report](../23-multiple-date-scheduling/23-RESULTS.json) passed on both installed WordPress lines. The original findings and evidence above describe the earlier build.

- The [search and selection test](../../../../tests/compat/show-management.cjs) ran first on each installed visitor site. It covered search, date and status filters, exact cross-page selection, row return and reviewed Trash with and without scripts. The [bulk check](../../../../tests/compat/bulk-editing.cjs) returned to the selection after cancellation. The [visitor check](../../../../tests/compat/visitor-filters.cjs) still verified mixed-status Trash and restoration before scheduling added any new shows.
- The [archive benchmark](../../../../tests/compat/hardening-archive-bench.php) passed. The [administration rerun](../23-multiple-date-scheduling/23-VALIDATION.md#results) included 34 single-action checks, 360 list-navigation checks and 257 bulk checks. Existing edit links, Copy and saved selections remained available alongside Multiple dates.

## Rechecked with Phase 24

The [Phase 24 installed rehearsal](../24-rescheduling-and-calendar-continuity/24-ZIP-ACCEPTANCE.md) at `7f57a6d` passed all [129 jobs](../24-rescheduling-and-calendar-continuity/24-RESULTS.json). WordPress 7.0.9 and 7.1.5 ran the administration workflows with scripts off and on. The earlier evidence above remains a record of the original builds.

The [installed Shows workflow](../../../../tests/compat/show-management.cjs) again verified search, intersecting filters, navigation, exact cross-page selection, row actions and reviewed Trash. The [archive benchmark](../../../../tests/compat/hardening-archive-bench.php) passed. The focused PHP 8.6 administration rerun passed 34 single-action checks, 360 navigation checks and 304 bulk and rescheduling checks.

The [new workflow](../../../../tests/compat/rescheduling.cjs) opened the command from a selection spanning two pages, cancelled and compared the exact selected IDs. The update tests reopened the previously saved scope and page size. Public checks retained the existing mixed-status Trash and restoration exercise.
