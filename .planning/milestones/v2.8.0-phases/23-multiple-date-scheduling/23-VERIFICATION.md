---
phase: 23-multiple-date-scheduling
verified: "2026-12-26T21:02:21Z"
status: passed
score: 5/5 must-haves verified
covered_files:
  - .github/workflows/compatibility.yml
  - .github/workflows/release.yml
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-01-PLAN.md
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-01-SUMMARY.md
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-02-PLAN.md
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-02-SUMMARY.md
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-03-PLAN.md
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-03-SUMMARY.md
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-04-PLAN.md
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-04-SUMMARY.md
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-CONTEXT.md
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-DISCUSSION-LOG.md
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-HANDOFF.md
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-PATTERNS.md
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-RESEARCH.md
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-RESULTS.json
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-REVIEW.md
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-SECURITY.md
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-UI-REVIEW.md
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-UI-SPEC.md
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-VALIDATION.md
  - .planning/milestones/v2.8.0-phases/23-multiple-date-scheduling/23-ZIP-ACCEPTANCE.md
  - README.md
  - admin/bulk-apply.php
  - admin/bulk-edit.php
  - admin/bulk-fields.php
  - admin/bulk-screen.php
  - admin/bulk-store.php
  - admin/csv-preview.php
  - admin/csv.php
  - admin/db.php
  - admin/handlers.php
  - admin/listing-builder.php
  - admin/new.php
  - admin/permanent-delete.php
  - admin/schedule-dates.php
  - admin/schedule-save.php
  - admin/schedule-screen.php
  - admin/schedule.php
  - admin/show-list.php
  - admin/show-selection.php
  - admin/shows.php
  - css/gigpress-admin.css
  - docs/releasing.md
  - gigpress.php
  - lib/calendar-selection.php
  - lib/calendar-state.php
  - lib/event-time.php
  - lib/mutation-lock.php
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/administration-entry.php
  - tests/compat/administration-list.php
  - tests/compat/browser-bootstrap.php
  - tests/compat/bulk-editing.cjs
  - tests/compat/bulk-editing.php
  - tests/compat/csv-import.php
  - tests/compat/hardening-archive-bench.php
  - tests/compat/hardening-permanent-delete.php
  - tests/compat/hardening-uninstall.php
  - tests/compat/hardening.php
  - tests/compat/multiple-date-scheduling.cjs
  - tests/compat/multiple-date-scheduling.php
  - tests/compat/probe.php
  - tests/compat/run.sh
  - tests/compat/show-management.cjs
  - tests/compat/show-management.php
  - tests/compat/shows-block.cjs
  - tests/compat/updates/browser.cjs
  - tests/compat/visitor-filters.cjs
  - tools/package-release.py
  - tools/release/baseline.json
  - tools/release/candidate.py
  - tools/release/matrix.py
  - tools/release/release.py
  - tools/release/spreadsheet.py
  - tools/release/test_release.py
covered_digest: "v2:sha256:d08b0d1ecabbc2e98d9d5357e152b1a693eea6a228f1c0740a23e7d0cb0d1b9b"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 23 verification

**Passed** · 5/5 [roadmap criteria](../../v2.8.0-ROADMAP.md#phase-23-multiple-date-scheduling) · 5/5 [requirements](../../v2.8.0-REQUIREMENTS.md#multiple-date-scheduling) · 4/4 [decisions](23-CONTEXT.md)

| Criterion | Requirements and decisions | Evidence |
| --- | --- | --- |
| Enter individual dates or generate a finite weekly schedule with exclusions | DATE-01, DATE-02 · D-01, D-02 | The [entry case](../../../../tests/compat/multiple-date-scheduling.php) checks individual order, multiple weekdays, the inclusive end, exclusions, leap day, empty results and the 100-date limit. The [date builder](../../../../admin/schedule-dates.php) preserves the local clock and inclusive length. |
| Review the exact list, correct input and cancel safely | DATE-03 · D-01, D-02, D-03 | [Native controls](../../../../admin/schedule-screen.php) preserve entered values. Snapshot comparisons verify no show, relationship or post changes during preview and cancellation. The [installed checks](23-ZIP-ACCEPTANCE.md) corrected a spring gap and an autumn fold independently. |
| Identify repeat dates, existing shows and new conflicts | DATE-04 · D-03 | The [comparison](../../../../admin/schedule-dates.php) uses the artist, venue, date and local second, including sold-out and cancelled shows while ignoring Trash. [Two tabs](../../../../tests/compat/multiple-date-scheduling.cjs) introduced a new match and left the existing show untouched. A different time permits a second performance. |
| Create independent shows with verified results and safe retries | DATE-05 · D-04 | [Confirmation](../../../../admin/schedule-save.php) claims the review and persists verified outcomes in one transaction. [Failure exercises](23-VALIDATION.md#failure-and-recovery) isolate failed rows and check replay, interrupted claims, history rollback, expiry and recovery. Each 100-date batch produced 100 distinct IDs. |
| Edit one result and retain Add, Copy and CSV behavior | DATE-01, DATE-05 · D-01, D-04 | The [installed workflow](../../../../tests/compat/multiple-date-scheduling.cjs) edited the fourth performance and reloaded the unchanged fifth. The [administration case](../../../../tests/compat/administration-entry.php), CSV jobs and [spreadsheet comparison](../../../../tools/release/spreadsheet.py) passed. |

## Integration and limits

All four plans and eight tasks passed. See the [implementation review](23-REVIEW.md), [control verification](23-SECURITY.md), [interface review](23-UI-REVIEW.md), [validation record](23-VALIDATION.md) and [129-job compatibility report](23-RESULTS.json). Both builds from `3769115` matched. The prior [show management](../21-advanced-show-management/21-VERIFICATION.md#rechecked-with-phase-23) and [bulk editing](../22-bulk-editing/22-VERIFICATION.md#rechecked-with-phase-23) checks passed again on that revision.

The shared transaction requires InnoDB. Each preview accepts up to 100 proposed performances. Nonexistent or repeated clock times require an explicit correction. Reviews last 15 minutes and private results last 24 hours. Physical cleanup depends on WordPress scheduled work. Browser evidence covers Chromium with scripts on and off.

The plugin version stays at 2.7.1. [Phase 24](../24-rescheduling-and-calendar-continuity/24-HANDOFF.md) covers moving existing shows, public continuity, upgrades and final package qualification.

## Rechecked with Phase 24

The [Phase 24 installed rehearsal](../24-rescheduling-and-calendar-continuity/24-ZIP-ACCEPTANCE.md) at `7f57a6d` passed all [129 jobs](../24-rescheduling-and-calendar-continuity/24-RESULTS.json). WordPress 7.0.9 and 7.1.5 ran the administration workflows with scripts off and on. The earlier evidence above remains a record of the original builds.

All nine administration jobs reported 81 required scheduling checks and the 16 full hardening jobs reported three scheduling lifecycle checks each. The [installed date workflow](../../../../tests/compat/multiple-date-scheduling.cjs) repeated entry, exclusions, individual overrides, a competing submission, private history and independent editing. The optional layout and axe-core checks ran again with the installed package.

The [rescheduling workflow](../../../../tests/compat/rescheduling.cjs) consumed those same twelve-show sets directly. The individual venue, untimed occurrence, revised price and two-day spans survived the move and Undo. The [upgrade check](../../../../tests/compat/updates/browser.cjs) and spreadsheet round trip passed alongside the original Add, Copy and CSV cases.
