---
phase: 27-public-listings-and-calendar-accuracy
verified: "2026-12-28T09:21:28Z"
status: passed
score: 5/5 must-haves verified
covered_files:
  - .github/workflows/compatibility.yml
  - .github/workflows/release.yml
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-01-PLAN.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-01-SUMMARY.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-02-PLAN.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-02-SUMMARY.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-03-PLAN.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-03-SUMMARY.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-04-PLAN.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-04-SUMMARY.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-05-PLAN.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-05-SUMMARY.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-CONTEXT.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-DISCUSSION-LOG.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-HANDOFF.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-HTTP.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-PATTERNS.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-RESEARCH.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-RESULTS.json
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-REVIEW.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-SECURITY.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-TRANSITIONS.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-UI-REVIEW.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-UI-SPEC.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-VALIDATION.md
  - .planning/milestones/v2.9.0-phases/27-public-listings-and-calendar-accuracy/27-ZIP-ACCEPTANCE.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-CLIENTS.json
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-CLIENTS.md
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-MANIFEST.json
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-MEASUREMENTS.json
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-RESULTS.json
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-TRANSITIONS.json
  - .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-ZIP-ACCEPTANCE.md
  - README.md
  - admin/bulk-store.php
  - admin/calendar-builder.php
  - admin/calendar-presets.php
  - admin/csv-profiles.php
  - admin/csv-report.php
  - admin/db.php
  - admin/handlers.php
  - admin/listing-builder.php
  - admin/listing-presets.php
  - admin/new.php
  - admin/reschedule.php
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
  - tests/compat/README-calendar-acceptance.md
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
  - tests/compat/run.sh
  - tests/compat/selection-csv.cjs
  - tests/compat/shows-block.cjs
  - tests/compat/shows-block.php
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
  - tests/compat/visitor-filters.cjs
  - tests/compat/visitor-filters.php
  - tools/package-release.py
  - tools/release/baseline.json
  - tools/release/candidate.py
  - tools/release/diagnostics.py
  - tools/release/matrix.py
  - tools/release/release.py
  - tools/release/spreadsheet.py
  - tools/release/test_calendar_proof.py
  - tools/release/test_release.py
covered_digest: "v2:sha256:c1b0215a8efe2f325cc9f37316b3de788ce21811e7f7f4ff01c9a5bb75341fda"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 27 verification · Public Listings and Calendar Accuracy

All five [roadmap criteria](../../v2.9.0-ROADMAP.md#phase-27-public-listings-and-calendar-accuracy), six [requirements](../../v2.9.0-REQUIREMENTS.md#public-listings-and-calendar-accuracy) and four [approved decisions](27-CONTEXT.md) passed on `7721422`. The [validation map](27-VALIDATION.md) records the automated check for each of the ten planned tasks.

| Criterion | Coverage | Observed result |
| --- | --- | --- |
| 1. Read the advertised local time in each view | PUB-08 · D-01 | The installed [shortcode, block, sidebar and related shows](../../../../tests/compat/public-timezones.cjs) showed the saved clocks and event-date offsets in Los Angeles and Auckland browser contexts. Site-time and untimed shows retained their formats. [Layout and keyboard checks](27-UI-REVIEW.md) covered 320 to 1,280 px, with and without scripts. The existing [theme checks](../../../../tests/compat/public-layout.php) passed. |
| 2. Agree across local day boundaries | PUB-09 · D-02 | The [database cases](../../../../tests/compat/public-days.php) matched the advertised days before filtering, counting, grouping and applying limits. Ongoing shows remained eligible through their last day. Site-time rows kept the 11:00 UTC rollover. The [package sweep](27-TRANSITIONS.md) checked all 419 timezone choices on each supported PHP line. |
| 3. Publish the same dates and instants | FEED-10, FEED-12, PUB-10 · D-03 | The [calendar, RSS and structured output](../../../../tests/compat/public-calendar-times.php) gave 18:00Z, 19:00Z and midnight UTC the next day for the July 20:00 shows in Vienna, London and New York. An [independent HTTP comparison](27-HTTP.md) matched the published values for all nine shows on each WordPress line. The March change spanned 23 hours. Real midnight remained timed. Untimed shows kept their RSS date and inclusive last date, with an exclusive calendar end. |
| 4. Update subscriptions under the original identities | FEED-11 · D-04 | [Four subscription routes](../../../../tests/compat/public-zone-revisions.php) retained IDs across timezone edits, moves, cancellation and Undo. London to Dublin in July left the event and validator unchanged. A change to the published instant or location advanced the revision. The [installed editor](../../../../tests/compat/international-tours.cjs) exercised real reviews, saves and Undo. [Bundled cancellation actions](../../../../tests/compat/public-times.php) offer an iCalendar cancellation in place of Google and ticket links. |
| 5. Traverse large schedules and ties | PUB-09, FEED-11 · D-02, D-04 | [Three pages](../../../../tests/compat/public-zone-revisions.php) returned 209 distinct shows, including 205 ties. [Archive evidence](27-ZIP-ACCEPTANCE.md) covers 5,783 eligible rows on 58 pages without repeats and a 50,000-row archive with 45,454 eligible events delivered below the 128 MiB memory limit. Both WordPress lines passed. |

## Supporting records

- The plan summaries trace [day selection](27-01-SUMMARY.md), [public clocks](27-02-SUMMARY.md), [calendar output](27-03-SUMMARY.md), [revisions](27-04-SUMMARY.md) and [installed checks](27-05-SUMMARY.md) to their changes and tests. GSD verified each plan’s structure, files and links.
- [Code review](27-REVIEW.md), [security verification](27-SECURITY.md) and [interface review](27-UI-REVIEW.md) found no open blockers. The interface checks used English Chromium. They did not measure spoken screen-reader output.
- [All 129 jobs](27-RESULTS.json) passed against one source revision. [Package verification](27-ZIP-ACCEPTANCE.md) covers identical builds, four upgrades from 2.8.0, installed visitor checks, spreadsheets, archive performance and known WordPress core diagnostics.

## Phase 28 recheck · December 28, 2026

The [complete rehearsal](../28-calendar-interoperability-and-release-qualification/28-RESULTS.json) passed all 129 jobs on `2095b8e` after changes to the shared upgrade and release checks. The [runtime measurements](../28-calendar-interoperability-and-release-qualification/28-TRANSITIONS.json) use the same ZIP and PHP image digests.

Both installed visitor jobs repeated the [public timezone checks](../../../../tests/compat/README-public-timezones.md). Each of the 16 full hardening jobs covered all 66 public date and output assertions and 17 identity and paging assertions. The four upgrade installations retained all original subscription identities. The [calendar clients](../28-calendar-interoperability-and-release-qualification/28-CLIENTS.md) agreed on local dates, instants and cancellations through 176 repeated refreshes. The paging exercise traversed 5,783 eligible rows once each across 58 pages.

The [Phase 27 sweep](27-TRANSITIONS.md#reproduce) ran against the extracted ZIP on PHP 8.3–8.6. Its 422,322 local-day comparisons, 29,224 site cutoffs and 211,161 event checks of each kind returned no mismatches. The ZIP and manifest digests match the original Phase 27 run. All six public and feed requirements remain verified.

## Scope of the result

The tracked plugin remains at 2.8.0. Only temporary builds used 2.9.0 metadata. No deployment, tag or release was created. [Phase 28](27-HANDOFF.md) covers a single end-to-end tour, two subscribed calendar clients, upgrade comparisons and final release qualification.
