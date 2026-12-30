---
phase: 32-publication-integrity-and-release-qualification
verified: "2026-12-30T11:15:48Z"
status: passed
score: 5/5 must-haves verified
covered_files:
  - .github/workflows/compatibility.yml
  - .github/workflows/release.yml
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-01-PLAN.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-01-SUMMARY.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-02-PLAN.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-02-SUMMARY.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-03-PLAN.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-03-SUMMARY.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-04-PLAN.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-04-SUMMARY.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-05-PLAN.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-05-SUMMARY.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-06-PLAN.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-06-SUMMARY.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-CLIENTS.json
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-CLIENTS.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-CONTEXT.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-DISCUSSION-LOG.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-HANDOFF.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-MANIFEST.json
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-MEASUREMENTS.json
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-PATTERNS.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-PUBLICATION-CLIENTS.json
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-REFERENCE.json
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-RESEARCH.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-RESULTS.json
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-REVIEW.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-SECURITY.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-VALIDATION.md
  - .planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification/32-ZIP-ACCEPTANCE.md
  - README.md
  - admin/announcement-screen.php
  - admin/announcement-store.php
  - admin/announcement-time.php
  - admin/announcements.php
  - admin/csv-export.php
  - admin/db.php
  - admin/draft-preview.php
  - admin/import-export.php
  - admin/publication.php
  - changelog.txt
  - docs/releasing.md
  - gigpress.php
  - lib/feed-response.php
  - lib/publication.php
  - output/ical.php
  - readme.txt
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/PUBLIC-BROWSER.md
  - tests/compat/README-calendar-acceptance.md
  - tests/compat/README-publication-tour.md
  - tests/compat/announcement-browser.cjs
  - tests/compat/announcements.cjs
  - tests/compat/announcements.php
  - tests/compat/browser-bootstrap.php
  - tests/compat/calendar/Dockerfile
  - tests/compat/calendar/clients.cjs
  - tests/compat/calendar/reader.py
  - tests/compat/calendar/thunderbird.py
  - tests/compat/calendar/verify.py
  - tests/compat/calendar/verify_publication.py
  - tests/compat/calendar/verify_reference.py
  - tests/compat/fixtures/announcements.php
  - tests/compat/fixtures/publication-tour.php
  - tests/compat/public-timezones.cjs
  - tests/compat/publication-origin.cjs
  - tests/compat/publication-tour.cjs
  - tests/compat/publication.cjs
  - tests/compat/rescheduling.cjs
  - tests/compat/run.sh
  - tests/compat/tour-calendars.cjs
  - tests/compat/tour-client.py
  - tests/compat/tour-reference.cjs
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/contracts.php
  - tests/compat/updates/journey.cjs
  - tests/compat/updates/pending.php
  - tests/compat/updates/preferences.php
  - tests/compat/updates/run.sh
  - tests/compat/updates/site.php
  - tests/compat/updates/subscriptions.cjs
  - tests/compat/updates/tour-data.cjs
  - tests/compat/updates/transfer.cjs
  - tools/package-release.py
  - tools/release/baseline.json
  - tools/release/candidate.py
  - tools/release/matrix.py
  - tools/release/publish.py
  - tools/release/release.py
  - tools/release/spreadsheet.py
  - tools/release/test_calendar_proof.py
  - tools/release/test_inputs.py
  - tools/release/test_publication_proof.py
  - tools/release/test_release.py
covered_digest: "v2:sha256:7e49d4aed18f0182ee7473ad0ceae336f1f4ca9c0243aed83d88c10d861fda4e"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 4
  total: 4
  not_honored: []
human_verification: []
---

# Phase 32 verification · Publication Integrity and Release Qualification

All five [roadmap criteria](../../v2.10.0-ROADMAP.md#phase-32-publication-integrity-and-release-qualification) passed at `5e010ca03e66e1e193091c6c9d925bbbcf8ad503`. The [approved decisions](32-CONTEXT.md) and [five requirements](../../v2.10.0-REQUIREMENTS.md#publication-integrity-and-release-qualification) have installed evidence. The checked plugin files are identical to the ones used for Phase 31.

## Goal achievement

| Criterion | Requirement | Evidence | Result |
| --- | --- | --- | --- |
| 1. Prepare one international tour | TOUR-02 | The [organizer](../../../../tests/compat/publication-tour.cjs) imported 30 drafts, previewed the exact selected IDs and edited one price. A publisher reviewed, corrected and postponed them. Both installed sites preserved each local clock and the separate controls. | Passed |
| 2. Compare signed-out responses | PUB-12 | [Origin acceptance](32-ZIP-ACCEPTANCE.md#one-tour-one-deadline) covered the original and revised deadlines, an in-flight paged calendar, a quiet interval, markup, metadata, filters, RSS, revalidation, private previews and downloads. With no cookies or WP-Cron, each artist feed went from one event to 31 at equality. | Passed |
| 3. Preserve subscriptions | FEED-13 | [Reader acceptance](32-CLIENTS.md) matched the 160 refreshes on the scheduled tour, 176 on the upgraded tour and 128 earlier four-feed reads. The browser also verified original IDs by route. Only the moved and cancelled performances advanced their revisions. | Passed |
| 4. Recover safely | UPD-11 | Four [native upgrades](32-ZIP-ACCEPTANCE.md#native-upgrade-and-recovery) rejected a bad ZIP and retried on both single and network sites. Original shows, pages, theme overrides, settings, review fingerprints and subscription identities survived. The [recovery guide](../../../../tests/compat/README-publication-tour.md#diagnose-a-failure) covers cache delays and failed upgrades. | Passed |
| 5. Qualify a reproducible installation | REL-14 | Both clean builds agree. The [manifest](32-MANIFEST.json) covers all 155 packaged files. [All 131 jobs](32-RESULTS.json) passed, including both Calc formats. The [review](32-REVIEW.md) checked all implementation files. | Passed |

## Negative checks

| Plan | Enforced condition |
| --- | --- |
| 01 | The contributor lacks publisher access. Import, editor actions and preview succeed without that capability. No immediate publication or scheduling action is offered. |
| 02 | Anonymous HTML, metadata, feeds and downloads exclude the tour until the deadline. The private control and withdrawn announcement never appear. The premature-visibility mutation is rejected. |
| 03 | Any duplicate, missing, stale or private reader row fails the count, display or identity comparison. The [negative tests](../../../../tools/release/test_publication_proof.py) also reject identical wrong observations on both sites. |
| 04 | Both [original and pinned reviews](../../../../tests/compat/updates/site.php) reject a changed publication decision. The owner can confirm only once. The validator rejects missing post-review evidence on any installation. |
| 05 | The [matrix](../../../../tools/release/matrix.py) requires every original job, two complete installed journeys, exact types and consistent candidate identities. Negative tests cover swapped hashes, bad clocks and missing stages. |
| 06 | The [release tests](../../../../tools/release/test_inputs.py) keep synthetic metadata in disposable snapshots. No approval fingerprint or publication bundle was generated. The report failed the separate release-purpose check as required. |

## Regression and scope

[Phase 29](../29-publication-controls/29-VERIFICATION.md), [Phase 30](../30-draft-management-and-previews/30-VERIFICATION.md) and [Phase 31](../31-scheduled-announcements/31-VERIFICATION.md) were reverified with this run. [Validation](32-VALIDATION.md) covers twelve tasks in six plans. [Security verification](32-SECURITY.md) records six closed threats. No manual gate or waiver remains in this phase.

The tested boundary is a fresh origin request and an explicit client refresh. External cache expiry and automatic polling are independent. The tracked plugin remains at 2.9.0. See the [milestone handoff](32-HANDOFF.md).
