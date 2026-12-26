---
phase: 24-rescheduling-and-calendar-continuity
verified: "2026-12-26T21:02:33Z"
status: passed
score: 5/5 must-haves verified
covered_files:
  - .github/workflows/compatibility.yml
  - .github/workflows/release.yml
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-01-PLAN.md
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-01-SUMMARY.md
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-02-PLAN.md
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-02-SUMMARY.md
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-03-PLAN.md
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-03-SUMMARY.md
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-04-PLAN.md
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-04-SUMMARY.md
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-CONTEXT.md
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-DISCUSSION-LOG.md
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-HANDOFF.md
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-PATTERNS.md
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-RESEARCH.md
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-RESULTS.json
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-REVIEW.md
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-SECURITY.md
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-UI-REVIEW.md
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-UI-SPEC.md
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-VALIDATION.md
  - .planning/milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-ZIP-ACCEPTANCE.md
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
  - admin/reschedule-apply.php
  - admin/reschedule-dates.php
  - admin/reschedule-screen.php
  - admin/reschedule.php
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
  - lib/feed-response.php
  - lib/listing-selection.php
  - lib/mutation-lock.php
  - lib/shows-block.php
  - lib/update-package.php
  - lib/updates.php
  - output/gigpress_shows.php
  - output/ical.php
  - templates/shows-list.php
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/PUBLIC-BROWSER.md
  - tests/compat/administration-entry.php
  - tests/compat/administration-list.php
  - tests/compat/browser-bootstrap.php
  - tests/compat/bulk-editing.cjs
  - tests/compat/bulk-editing.php
  - tests/compat/csv-import.php
  - tests/compat/hardening-archive-bench.php
  - tests/compat/hardening-calendar-identities.php
  - tests/compat/hardening-permanent-delete.php
  - tests/compat/hardening-time-calendar.php
  - tests/compat/hardening-uninstall.php
  - tests/compat/hardening.php
  - tests/compat/multiple-date-scheduling.cjs
  - tests/compat/multiple-date-scheduling.php
  - tests/compat/probe.php
  - tests/compat/rescheduling.cjs
  - tests/compat/rescheduling.php
  - tests/compat/run.sh
  - tests/compat/show-management.cjs
  - tests/compat/show-management.php
  - tests/compat/shows-block.cjs
  - tests/compat/tour-calendars.cjs
  - tests/compat/tour-client.py
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/compose.yaml
  - tests/compat/updates/preferences.php
  - tests/compat/updates/run.sh
  - tests/compat/updates/site.php
  - tests/compat/updates/transport.php
  - tests/compat/visitor-filters.cjs
  - tools/package-release.py
  - tools/release/baseline.json
  - tools/release/candidate.py
  - tools/release/matrix.py
  - tools/release/release.py
  - tools/release/spreadsheet.py
  - tools/release/test_release.py
covered_digest: "v2:sha256:886d48b480e9028ceaf37300bda617762ece62ee1498e7fa94385959f2e64974"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 24 verification

**Passed** · 5/5 [roadmap criteria](../../v2.8.0-ROADMAP.md#phase-24-rescheduling-and-calendar-continuity) · 6/6 [requirements](../../v2.8.0-REQUIREMENTS.md#rescheduling-and-calendar-continuity) · 4/4 [decisions](24-CONTEXT.md)

| Criterion | Requirements and decisions | Evidence |
| --- | --- | --- |
| Preview a move, resolve conflicts, cancel, confirm and undo | MOVE-01, MOVE-02 · D-01, D-02 | The [list workflow](../../../../admin/show-selection.php) supplies an exact selection. [Date checks](../../../../tests/compat/rescheduling.php) cover earlier and later moves, original IDs, seconds, midnight, untimed shows, inclusive spans, missing and repeated local times and both clock changes. The [group operation](../../../../admin/reschedule-apply.php) rechecks each linked set and preserves later edits. The [validation record](24-VALIDATION.md) covers a 301-show chain, rollback, private expiry, deletion and recovery. |
| Change exactly six of twelve shows and retain the original pages | PUB-07, MOVE-01, MOVE-02 · D-01, D-03, D-04 | The [installed tour](24-ZIP-ACCEPTANCE.md#twelve-date-tour-on-the-installed-zip) checked every show and post before and after the move, Undo and final edits. Three moved, one other was cancelled and two others sold out. Both original listing URLs returned the correct dates, times and labels. Six controls and every unrelated row remained unchanged. |
| Preserve calendar identities and advance revisions only for changed content | FEED-09 · D-02, D-03 | The [feed checks](../../../../tests/compat/tour-calendars.cjs) compared full eligible UID sets, dates, status and revisions on the same four URLs. Cancellation remained visible. Repeating each [client refresh](24-ZIP-ACCEPTANCE.md#subscription-refresh-in-a-calendar-client) produced no duplicate or extra revision across 128 refreshes. The WordPress case also verified identity before the first subscription. |
| Keep existing installations working through failure and retry | UPD-08 · D-04 | All [four upgrade paths](24-ZIP-ACCEPTANCE.md#upgrading-existing-sites) used the [verified 2.7.1 assets](../../../../tools/release/baseline.json). Both single and network installations on both WordPress lines retained the pending import, preferences, records, relationships, block, shortcode, active theme override and 52 calendar identities per installation. |
| Qualify the integrated milestone separately from publication | REL-12 · D-04 | Two builds from `7f57a6d` produced identical ZIPs and manifests. The [report](24-RESULTS.json) contains the same 129 job names as Phase 23 with the added assertions. Every job passed. The [matrix validator](../../../../tools/release/matrix.py) accepted the exact build. The 38 release tests passed, including rejection of incomplete rescheduling and update evidence. |

## Checks across phases

- [Show management](../21-advanced-show-management/21-VERIFICATION.md#rechecked-with-phase-24) still selects the same rows across pages. [Bulk editing](../22-bulk-editing/22-VERIFICATION.md#rechecked-with-phase-24) retains its own history and restores individual statuses. [Multiple dates](../23-multiple-date-scheduling/23-VERIFICATION.md#rechecked-with-phase-24) created the independent performances used in the installed tour.
- The [implementation review](24-REVIEW.md), [control review](24-SECURITY.md), [interface review](24-UI-REVIEW.md) and [validation record](24-VALIDATION.md) have no open blockers. The interface checks include keyboard use with scripts disabled. The static codebase map predates these workflows. The review used the live source and package.

## Operating limits and release boundary

Rescheduling uses the existing InnoDB requirement. Private reviews last 15 minutes. Results and guarded Undo last 24 hours. Expiry is enforced on access even when scheduled cleanup runs later. Browser checks used Chromium. Client checks used isolated vdirsyncer and khal profiles. The [diagnostics](24-ZIP-ACCEPTANCE.md#diagnostics) match previously recorded WordPress core notices.

The tracked plugin version and pinned release remain 2.7.1. The rehearsal provides evidence for the milestone audit. It did not create an approval bundle, tag, deployment or GitHub release.
