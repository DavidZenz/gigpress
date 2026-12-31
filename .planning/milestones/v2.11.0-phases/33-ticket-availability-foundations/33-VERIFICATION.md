---
phase: 33-ticket-availability-foundations
verified: "2026-12-31T14:42:57Z"
status: passed
score: 5/5 must-haves verified
covered_files:
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-01-PLAN.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-01-SUMMARY.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-02-PLAN.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-02-SUMMARY.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-03-PLAN.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-03-SUMMARY.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-04-PLAN.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-04-SUMMARY.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-05-PLAN.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-05-SUMMARY.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-06-PLAN.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-06-SUMMARY.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-BASELINE.json
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-BASELINE.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-CONTEXT.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-DISCUSSION-LOG.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-HANDOFF.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-MANIFEST.json
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-PATTERNS.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-RESEARCH.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-RESULTS.json
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-REVIEW.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-SECURITY.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-UI-REVIEW.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-UI-SPEC.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-VALIDATION.md
  - .planning/milestones/v2.11.0-phases/33-ticket-availability-foundations/33-ZIP-ACCEPTANCE.md
  - README.md
  - admin/announcement-screen.php
  - admin/announcement-time.php
  - admin/bulk-publish.php
  - admin/csv-export.php
  - admin/db.php
  - admin/entry-publication.php
  - admin/handlers.php
  - admin/import-export.php
  - admin/new.php
  - admin/reschedule-dates.php
  - admin/reschedule-screen.php
  - admin/sale-fields.php
  - admin/sale-time.php
  - admin/timezones.php
  - css/gigpress-admin.css
  - gigpress.php
  - lib/calendar-state.php
  - lib/event-time.php
  - lib/publication.php
  - lib/sale.php
  - output/feed.php
  - output/gigpress_related.php
  - output/gigpress_shows.php
  - output/gigpress_sidebar.php
  - scripts/gigpress-admin.js
  - tests/compat/announcement-browser.cjs
  - tests/compat/announcements.cjs
  - tests/compat/fixtures/announcements.php
  - tests/compat/fixtures/sales.php
  - tests/compat/fixtures/upgrade-preservation/1.0.php
  - tests/compat/fixtures/upgrade-preservation/1.1.php
  - tests/compat/fixtures/upgrade-preservation/1.2.php
  - tests/compat/fixtures/upgrade-preservation/1.3.php
  - tests/compat/fixtures/upgrade-preservation/1.4.php
  - tests/compat/fixtures/upgrade-preservation/1.5.php
  - tests/compat/fixtures/upgrade-preservation/1.6.php
  - tests/compat/hardening-uninstall.php
  - tests/compat/probe.php
  - tests/compat/public-migrated.php
  - tests/compat/sales.cjs
  - tests/compat/updates/site.php
  - tests/compat/upgrade-preservation-migrations.php
  - tools/release/baseline.json
  - tools/release/matrix.py
  - tools/release/test_release.py
covered_digest: "v2:sha256:606f14060dea0f098302d63edcfaeb106ff77e92a2a6fe195783913da2eabf20"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 33 verification · Ticket Availability Foundations

An organizer can give one show optional opening and closing times independently of announcement and performance. All four [decisions](33-CONTEXT.md) are implemented. The [rehearsal](33-ZIP-ACCEPTANCE.md) passed 131 of 131 jobs on implementation revision `83dc611`. Both installed visitor jobs require the new sale checks.

| Criterion | Requirements | Verified behavior |
| --- | --- | --- |
| 1 · Preserve existing shows | SALE-01, UPD-12 | Added, reopened and cleared sale times on fresh and upgraded fixtures. Checked interrupted migration, all four native upgrade paths and the default for old rows. |
| 2 · Review real instants | ZONE-07 | The Vienna sale opened at 10:00 locally and 08:00 UTC for a New York performance. The browser corrected a skipped minute, chose the second occurrence of a repeated minute and rejected an inverted window. A fixed-offset input and performance default resolved to the same instant. |
| 3 · Protect the purchase path | SALE-02 | The browser checked one second before and exactly at each cutoff with the fixture clock. Timed links and phones followed the half-open interval. Publication, performance status and expiry remained independent gates. Both CSV selections withheld the contacts even while open. |
| 4 · Authorize changes | SALE-03 | A replay with a changed price failed to alter the saved price. Revoking publishing permission after preview left every show row, including its related post association, unchanged. The form ticket also rejects a changed stored window. |
| 5 · Preserve decisions | SALE-04 | Both copy choices created drafts. The date move warned before saving and preserved timing. The 30-date postponement warned about closed sales and the comparison verified unrelated rows and fixed instants. |

Evidence includes [machine results](33-RESULTS.json), [manifest](33-MANIFEST.json), [validation](33-VALIDATION.md), [implementation review](33-REVIEW.md), [security](33-SECURITY.md) and [interface review](33-UI-REVIEW.md).

The boundary applies to new responses. A cache or downloaded calendar can retain prior data. The provider controls access after a visitor receives a link. The [handoff](33-HANDOFF.md) separates Phase 34 decisions from this verification.

## Regression review after Phase 34

December 31, 2026 · Reviewed the shared clock, public projections, form tickets, copy path, transfer selection and schema changes at `d93313b`. The [Phase 34 rehearsal](../34-presales-and-tour-wide-management/34-RESULTS.json) passed all 131 jobs, including the original ticket-window and announcement workflows on both WordPress lines. Both one-sided cases, the saved general-sale clock, replay and permission guards, copy choices, date move and announcement conflict remain covered. All four native upgrade paths preserved the released baseline. Schema 1.11 adds an initially empty presale destination. The original Phase 33 report above remains the historical record of schema 1.10.

## Regression review after Phase 35

December 31, 2026 · The [Phase 35 rehearsal](../35-public-ticket-experience/35-RESULTS.json) at `dce9b14` passed 131 jobs. Both installed WordPress lines reran single-show timing, private presale previews, reviewed tour edits, retry, Undo, public eligibility and calendar transitions. Four upgrades from 2.10.0 preserved existing data. The [Phase 35 review](../35-public-ticket-experience/35-REVIEW.md) explains the revised cancellation expectation and preserved untimed calendar revisions. The earlier reports remain historical evidence.

## Phase 36 regression verification · 2026-12-31

Both installed ticket sale workflows passed again, including timezone review, saved contacts, permission and copy cases. All four updates preserved the legacy public contact and added empty timing and presale fields to existing records. Reviewed the shared fixture and matrix changes. The existing checks remain required and passed in the [131-job rehearsal](../36-ticket-integrity-and-release-qualification/36-RESULTS.json) at `6df20ca`. The original phase report remains unchanged.
