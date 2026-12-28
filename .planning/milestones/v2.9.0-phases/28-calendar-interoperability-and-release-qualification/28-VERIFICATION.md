---
phase: 28-calendar-interoperability-and-release-qualification
verified: "2026-12-28T09:24:06Z"
status: passed
score: 4/4 must-haves verified
covered_files:
  - .github/workflows/compatibility.yml
  - .github/workflows/release.yml
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-TRANSITIONS.md
  - .planning/milestones/v2.9.0-phases/26-international-tour-management/26-TRANSITIONS.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-TRANSITIONS.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-01-PLAN.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-01-SUMMARY.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-02-PLAN.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-02-SUMMARY.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-03-PLAN.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-03-SUMMARY.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-04-PLAN.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-04-SUMMARY.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-05-PLAN.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-05-SUMMARY.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-CLIENTS.json
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-CLIENTS.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-CONTEXT.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-DISCUSSION-LOG.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-HANDOFF.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-MANIFEST.json
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-MEASUREMENTS.json
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-PATTERNS.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-RESEARCH.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-RESULTS.json
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-REVIEW.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-SECURITY.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-TRANSITIONS.json
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-VALIDATION.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-ZIP-ACCEPTANCE.md
  - README.md
  - admin/bulk-apply.php
  - admin/bulk-fields.php
  - admin/bulk-store.php
  - admin/calendar-builder.php
  - admin/calendar-presets.php
  - admin/csv-export.php
  - admin/csv-profiles.php
  - admin/csv-report.php
  - admin/db.php
  - admin/handlers.php
  - admin/listing-builder.php
  - admin/listing-presets.php
  - admin/new.php
  - admin/reschedule.php
  - admin/schedule-dates.php
  - admin/schedule-screen.php
  - admin/timezones.php
  - admin/tour-time.php
  - changelog.txt
  - css/gigpress.css
  - docs/audits/2.4.5-package-manifest.json
  - docs/audits/2.4.5-validation.json
  - docs/calendar-identity-migration.md
  - docs/public-template-adoption.md
  - docs/releasing.md
  - gigpress.php
  - lib/calendar-selection.php
  - lib/calendar-state.php
  - lib/event-time.php
  - lib/feed-response.php
  - lib/listing-preview.php
  - lib/listing-selection.php
  - lib/mutation-lock.php
  - lib/public-day.php
  - lib/public-input.php
  - lib/shows-block.php
  - lib/visitor-filters.php
  - output/feed.php
  - output/gigpress_related.php
  - output/gigpress_shows.php
  - output/gigpress_sidebar.php
  - output/ical.php
  - readme.txt
  - templates/related.php
  - templates/shows-list-end.php
  - templates/shows-list-start.php
  - templates/shows-list.php
  - templates/sidebar-list-start.php
  - templates/sidebar-list.php
  - tests/compat/PUBLIC-BROWSER.md
  - tests/compat/README-calendar-acceptance.md
  - tests/compat/README-international-tours.md
  - tests/compat/README-public-timezones.md
  - tests/compat/administration-timezones.php
  - tests/compat/browser-bootstrap.php
  - tests/compat/calendar-builder.cjs
  - tests/compat/calendar/Dockerfile
  - tests/compat/calendar/clients.cjs
  - tests/compat/calendar/reader.py
  - tests/compat/calendar/thunderbird.py
  - tests/compat/calendar/verify.py
  - tests/compat/custom-csv.cjs
  - tests/compat/fixtures/public-clocks.php
  - tests/compat/hardening-archive-bench.php
  - tests/compat/hardening-calendar-identities.php
  - tests/compat/hardening-import-preview.php
  - tests/compat/hardening-public.php
  - tests/compat/hardening-time-calendar.php
  - tests/compat/international-tours.cjs
  - tests/compat/international-tours.php
  - tests/compat/public-calendar-times.php
  - tests/compat/public-days.php
  - tests/compat/public-feeds.php
  - tests/compat/public-filtered-calendar.php
  - tests/compat/public-html.php
  - tests/compat/public-layout.php
  - tests/compat/public-listings.cjs
  - tests/compat/public-listings.php
  - tests/compat/public-migrated.php
  - tests/compat/public-publishing.php
  - tests/compat/public-times.php
  - tests/compat/public-timezones.cjs
  - tests/compat/public-zone-revisions.php
  - tests/compat/release-csv.cjs
  - tests/compat/rescheduling.cjs
  - tests/compat/run.sh
  - tests/compat/selection-csv.cjs
  - tests/compat/shows-block.cjs
  - tests/compat/shows-block.php
  - tests/compat/timezones.cjs
  - tests/compat/timezones.php
  - tests/compat/tour-calendars.cjs
  - tests/compat/tour-client.py
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/compose.yaml
  - tests/compat/updates/contracts.php
  - tests/compat/updates/fixtures.py
  - tests/compat/updates/journey.cjs
  - tests/compat/updates/journey.php
  - tests/compat/updates/preferences.php
  - tests/compat/updates/run.sh
  - tests/compat/updates/site.php
  - tests/compat/updates/subscriptions.cjs
  - tests/compat/updates/tour-data.cjs
  - tests/compat/updates/transfer.cjs
  - tests/compat/updates/transport.php
  - tests/compat/visitor-filters.cjs
  - tests/compat/visitor-filters.php
  - tools/package-release.py
  - tools/release/baseline.json
  - tools/release/candidate.py
  - tools/release/diagnostics.py
  - tools/release/matrix.py
  - tools/release/publish.py
  - tools/release/release.py
  - tools/release/spreadsheet.py
  - tools/release/test_calendar_proof.py
  - tools/release/test_inputs.py
  - tools/release/test_release.py
covered_digest: "v2:sha256:470ba26f016988a2052f46fd4ddb1161d0eabfcb0b1f29e36225d23b0699793e"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 28 verification · Calendar Interoperability and Release Qualification

All four [success criteria](../../v2.9.0-ROADMAP.md#phase-28-calendar-interoperability-and-release-qualification), [requirements](../../v2.9.0-REQUIREMENTS.md#calendar-interoperability-and-release-qualification) and [approved decisions](28-CONTEXT.md) passed. The clean source was `2095b8e3c867ed2a54b7d909d0e47235fbd9ecdb`. Subsequent commits update planning evidence only.

| Criterion | Coverage | Observed result |
| --- | --- | --- |
| 1. Follow one international tour from entry through changes and transfer | TOUR-01 · D-01 | On each supported WordPress line the [same twelve performances](28-02-SUMMARY.md) retained the original IDs, relationships and expected clocks before and after the update. Each of eleven stages checked both published listings and all four feeds twice. The CSV matched all 24 fields after import and re-export on a second site. Changes, cancellation and three Undo paths revised only the intended shows. |
| 2. Compare two real clients in two display zones | ICAL-02 · D-02 | [khal 0.14.1 and Thunderbird 153.9.0esr](28-CLIENTS.md) agreed on Los Angeles and Auckland observations. All 176 refreshes matched, covering 2,112 displayed events. The [saved observations](28-CLIENTS.json) replayed against the installed jobs. There were no duplicate events. The earlier reference check passed another 128 refreshes across 16 profiles. |
| 3. Preserve installed data and subscriptions on both WordPress lines | UPD-09 · D-03 | All four [upgrades](28-ZIP-ACCEPTANCE.md#upgrade-and-tour) retained the 26 existing shows, relationships, published views, theme overrides, settings, pending reviews and 78 distinct UIDs per installation. The manual path, rejection of the bad ZIP and successful native retry passed on both single and network sites. |
| 4. Qualify reproducible package and retain audit evidence | REL-13 · D-04 | Two clean builds and the separate control pair matched. Independent validation confirmed all 143 content digests in the [manifest](28-MANIFEST.json), [129 successful jobs](28-RESULTS.json), exact runtime pins and a clean source revision. The Calc transfers and 5,000-row import passed. All twelve [timezone sweeps](28-TRANSITIONS.json) passed without a mismatch. |

## Supporting records

- [Requirements and test map](28-VALIDATION.md) covers ten tasks across five plans. All plan structures, 11 artifact checks, seven implementation links and five summaries passed. There are no missing probes, overrides or unverified behaviors.
- [Implementation review](28-REVIEW.md) and [security controls](28-SECURITY.md) have no open findings. All 45 offline release tests passed. The replay rejects incomplete reader results and inconsistent upgrades.
- [Phase 25](../25-timezone-foundations/25-VERIFICATION.md), [Phase 26](../26-international-tour-management/26-VERIFICATION.md) and [Phase 27](../27-public-listings-and-calendar-accuracy/27-VERIFICATION.md) have current verification records after the changes to shared test tooling.

## Scope of the result

This is a local rehearsal with explicit calendar refreshes and synthetic data. The two WordPress 7.0 core deprecations under PHP 8.6.1 remain documented. The tracked release is 2.8.0. No production tag, dispatch, deployment or release was created. The [handoff](28-HANDOFF.md) identifies the evidence for the separate milestone audit.
