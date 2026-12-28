---
phase: 25-timezone-foundations
verified: "2026-12-28T09:21:28Z"
status: passed
score: 5/5 must-haves verified
covered_files:
  - .github/workflows/compatibility.yml
  - .github/workflows/release.yml
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-01-PLAN.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-01-SUMMARY.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-02-PLAN.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-02-SUMMARY.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-03-PLAN.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-03-SUMMARY.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-04-PLAN.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-04-SUMMARY.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-BASELINE.json
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-BASELINE.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-CONTEXT.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-DISCUSSION-LOG.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-HANDOFF.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-PATTERNS.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-RESEARCH.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-RESULTS.json
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-REVIEW.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-SECURITY.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-TRANSITIONS.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-UI-REVIEW.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-UI-SPEC.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-VALIDATION.md
  - .planning/milestones/v2.9.0-phases/25-timezone-foundations/25-ZIP-ACCEPTANCE.md
  - .planning/milestones/v2.9.0-phases/26-international-tour-management/26-RESULTS.json
  - .planning/milestones/v2.9.0-phases/26-international-tour-management/26-TRANSITIONS.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-RESULTS.json
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-TRANSITIONS.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-ZIP-ACCEPTANCE.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-CLIENTS.json
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-CLIENTS.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-MANIFEST.json
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-MEASUREMENTS.json
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-RESULTS.json
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-TRANSITIONS.json
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-ZIP-ACCEPTANCE.md
  - README.md
  - admin/bulk-apply.php
  - admin/bulk-fields.php
  - admin/calendar-builder.php
  - admin/csv.php
  - admin/db.php
  - admin/handlers.php
  - admin/new.php
  - admin/reschedule-dates.php
  - admin/schedule-dates.php
  - admin/schedule-save.php
  - admin/timezones.php
  - admin/tour-time.php
  - admin/venues.php
  - changelog.txt
  - css/gigpress-admin.css
  - css/gigpress.css
  - docs/audits/2.4.5-package-manifest.json
  - docs/audits/2.4.5-validation.json
  - docs/calendar-identity-migration.md
  - docs/public-template-adoption.md
  - docs/releasing.md
  - gigpress.php
  - lib/calendar-state.php
  - lib/event-time.php
  - lib/listing-preview.php
  - lib/listing-selection.php
  - lib/mutation-lock.php
  - lib/public-day.php
  - output/feed.php
  - output/gigpress_related.php
  - output/gigpress_shows.php
  - output/gigpress_sidebar.php
  - output/ical.php
  - readme.txt
  - scripts/gigpress-admin.js
  - templates/related.php
  - templates/shows-list.php
  - templates/sidebar-list.php
  - tests/compat/README-calendar-acceptance.md
  - tests/compat/README-public-timezones.md
  - tests/compat/README-timezones.md
  - tests/compat/administration-entry.php
  - tests/compat/administration-list.php
  - tests/compat/administration-timezones.php
  - tests/compat/browser-bootstrap.php
  - tests/compat/calendar/Dockerfile
  - tests/compat/calendar/clients.cjs
  - tests/compat/calendar/reader.py
  - tests/compat/calendar/thunderbird.py
  - tests/compat/calendar/verify.py
  - tests/compat/fixtures/public-clocks.php
  - tests/compat/fixtures/upgrade-preservation/1.0.php
  - tests/compat/fixtures/upgrade-preservation/1.1.php
  - tests/compat/fixtures/upgrade-preservation/1.2.php
  - tests/compat/fixtures/upgrade-preservation/1.3.php
  - tests/compat/fixtures/upgrade-preservation/1.4.php
  - tests/compat/fixtures/upgrade-preservation/1.5.php
  - tests/compat/fixtures/upgrade-preservation/1.6.php
  - tests/compat/hardening-calendar-identities.php
  - tests/compat/hardening-time-calendar.php
  - tests/compat/hardening-uninstall.php
  - tests/compat/international-tours.cjs
  - tests/compat/probe.php
  - tests/compat/public-calendar-times.php
  - tests/compat/public-days.php
  - tests/compat/public-feeds.php
  - tests/compat/public-migrated.php
  - tests/compat/public-times.php
  - tests/compat/public-timezones.cjs
  - tests/compat/public-zone-revisions.php
  - tests/compat/run.sh
  - tests/compat/timezones.cjs
  - tests/compat/timezones.php
  - tests/compat/tour-calendars.cjs
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/fixtures.py
  - tests/compat/updates/journey.cjs
  - tests/compat/updates/journey.php
  - tests/compat/updates/preferences.php
  - tests/compat/updates/run.sh
  - tests/compat/updates/site.php
  - tests/compat/updates/subscriptions.cjs
  - tests/compat/updates/tour-data.cjs
  - tests/compat/updates/transfer.cjs
  - tests/compat/upgrade-preservation-migrations.php
  - tools/package-release.py
  - tools/release/baseline.json
  - tools/release/candidate.py
  - tools/release/diagnostics.py
  - tools/release/matrix.py
  - tools/release/release.py
  - tools/release/spreadsheet.py
  - tools/release/test_calendar_proof.py
  - tools/release/test_release.py
covered_digest: "v2:sha256:983319112798c289a1adcf8dc3b5baf2bd18ffd32c2a717290ce8a4b81a0a72e"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 25 verification · Timezone Foundations

All five [roadmap criteria](../../v2.9.0-ROADMAP.md#phase-25-timezone-foundations) passed. This covers the six [timezone requirements](../../v2.9.0-REQUIREMENTS.md#timezone-foundations) and the four [approved decisions](25-CONTEXT.md). Source verification used `11b9ca6`.

| Criterion | Coverage | Observed result |
| --- | --- | --- |
| 1. Set a venue default on fresh and upgraded sites | ZONE-01 · D-01 | The [venue and inline forms](../../../../tests/compat/administration-timezones.php) accepted named zones, rejected invalid values and persisted the chosen default. The [installed updater](25-ZIP-ACCEPTANCE.md) exercised creation, a change and a reset on both WordPress lines in single-site and network mode. |
| 2. Add, edit and copy without moving existing shows | ZONE-02, ZONE-03 · D-01, D-02 | [Browser checks](25-UI-REVIEW.md) confirmed keyboard-only entry with scripts disabled, a read-only preview, draft retention and field correction. The saved choice survived a venue switch. Explicitly applying the new default or choosing site time kept the displayed date and clock. A stale named result returned to review. |
| 3. Resolve the advertised time and schedule the linked post | ZONE-02, ZONE-03, ZONE-05 · D-03 | The [three July cases](../../../../tests/compat/timezones.php) start at 20:00 locally on July 15, 2027. Vienna gave 18:00 UTC, London 19:00 UTC and New York 00:00 UTC on July 16. For New York the new [WordPress post](../../../../admin/timezones.php) stored July 16 at 02:00 in Vienna and 00:00 GMT. Reapplying a venue default left the existing post alone. |
| 4. Handle real and missing clock values at either end | ZONE-04, ZONE-05 · D-04 | [Clock checks](25-TRANSITIONS.md) covered gaps, overlaps and half-hour transitions. The editor rejected ambiguous proposals at either end while allowing a notes-only edit on a legacy overlap. Midnight, seconds, unknown clocks and inclusive dates survived saving. The spring and autumn examples lasted 47 and 49 hours. |
| 5. Preserve site time, identities and recovery | ZONE-06 · D-01, D-02, D-04 | A manual +05:45 site retained its historical starts. A named show kept its instant across site changes. [Historical and interrupted installs](../../../../tests/compat/upgrade-preservation-migrations.php) checked the schema, marker and journal. Installed upgrades retained original data, settings, review comparisons and calendar identities. |

## Integrated checks

- The [validation record](25-VALIDATION.md) traces failures and fixes across four plans covering [clocks](25-01-SUMMARY.md), [storage](25-02-SUMMARY.md), [editing](25-03-SUMMARY.md) and [installation](25-04-SUMMARY.md). All 129 jobs passed against the [same source](25-RESULTS.json). Both builds of the private test ZIP matched.
- [Code review](25-REVIEW.md), [security verification](25-SECURITY.md) and [interface review](25-UI-REVIEW.md) have no open blockers. Keyboard and browser tests used Chromium. Automated accessibility scans leave screen-reader behavior unmeasured.

## Phase 26 recheck · December 27, 2026

The original Phase 25 results above remain attached to `11b9ca6`. The [Phase 26 run](../26-international-tour-management/26-RESULTS.json) rechecked all five criteria at `03944da` after edits to 16 covered files. The verification digest now includes the shared tour helper and the new evidence.

- The 16 hardening jobs retained all 31 timezone assertions per job. All nine administration runs passed the 46 entry and six list checks for Phase 25 alongside the new cases. Both installed visitor sites repeated the editor and venue lifecycle with and without JavaScript.
- The [packaged transition sweep](../26-international-tour-management/26-TRANSITIONS.md) repeated all 568,720 original clock probes and checked preview instants, multi-day ends and date-only shows. All four PHP versions agreed with their transition tables. The event helper and database migration code were unchanged.
- The [four WordPress upgrades](../26-international-tour-management/26-ZIP-ACCEPTANCE.md) retained the original calendar IDs, start values and saved review comparisons. The full 129-job rehearsal passed. All six Phase 25 requirements remain verified.

## Phase 27 recheck · December 27, 2026

The [Phase 27 rehearsal](../27-public-listings-and-calendar-accuracy/27-RESULTS.json) repeated the five foundation checks on `7721422` after changes to 11 covered files. The original build and both sets of prior evidence remain documented above.

- The 16 full hardening jobs each retained the original 31 clock assertions. Nine administration jobs repeated the 46 entry and six list checks. Both installed WordPress lines passed the editor and venue lifecycle checks.
- With the new labels and day rule, the [packaged helpers](../27-public-listings-and-calendar-accuracy/27-TRANSITIONS.md) passed 568,720 earlier probes and the additional day, offset and date-only checks across all 419 timezone choices on each supported PHP line. This includes the original 11:00 UTC rule for site-time rows.
- [Four upgrades](../27-public-listings-and-calendar-accuracy/27-ZIP-ACCEPTANCE.md) preserved published listings, custom templates, review fingerprints and 52 calendar IDs per site. All six foundation requirements remain verified.

## Phase 28 recheck · December 28, 2026

The [complete rehearsal](../28-calendar-interoperability-and-release-qualification/28-RESULTS.json) passed all 129 jobs on `2095b8e` after changes to the shared upgrade and release checks. The [runtime measurements](../28-calendar-interoperability-and-release-qualification/28-TRANSITIONS.json) use the same ZIP and PHP image digests.

[Zone defaults and copy behavior](../../../../tests/compat/timezones.cjs) passed on both installed WordPress lines. Each of the 16 complete hardening jobs checked all 31 clock assertions. The [four native upgrade checks](../28-calendar-interoperability-and-release-qualification/28-ZIP-ACCEPTANCE.md#upgrade-and-tour) retained the original site clocks, activation, schema, relationships, review fingerprints and 78 distinct feed UIDs per installation.

The [Phase 25 sweep](25-TRANSITIONS.md#reproduce) ran against the extracted rehearsal ZIP on PHP 8.3–8.6. Across the four pinned runtimes it found no mismatches in 568,720 local clock probes at 113,744 transitions. The installed tour retained its original +05:45 clocks through upgrade and venue edits. Explicitly naming Kathmandu did not change the instant or revision. All six timezone requirements remain verified.

## Scope of the result

The tracked plugin remains at 2.8.0 with database version 1.7 in development. The test ZIP used a temporary 2.9.0 version for WordPress updates. No release, tag or deployment was created. [The handoff](25-HANDOFF.md) identifies the next work on mixed tours, public output and client verification.
