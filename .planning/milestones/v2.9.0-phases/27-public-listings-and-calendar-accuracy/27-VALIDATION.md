---
phase: 27
slug: public-listings-and-calendar-accuracy
status: validated
nyquist_compliant: true
wave_0_complete: true
created: "2026-12-27"
---

# Phase 27 validation

All ten tasks support the six [public requirements](../../v2.9.0-REQUIREMENTS.md#public-listings-and-calendar-accuracy). The [reproduction guide](../../../../tests/compat/README-public-timezones.md) covers the fixture, exact command lines, script modes and optional screenshots.

## Test infrastructure

- The [WordPress runner](../../../../tests/compat/run.sh) exercises public SQL against MariaDB, rendered markup, structured data and actual RSS and calendar URLs. The [matrix](../../../../tools/release/matrix.py) requires 66 date and output checks plus 17 identity and paging checks in each full hardening job.
- Playwright runs the [installed tour](../../../../tests/compat/international-tours.cjs) and [anonymous visitor](../../../../tests/compat/public-timezones.cjs) tests with JavaScript disabled and enabled. The [UI review](27-UI-REVIEW.md) covers keyboard, layout and accessibility. An [independent HTTP comparison](27-HTTP.md) checked nine events on each WordPress line with Python’s timezone rules.
- Use `bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 --scenario hardening --case time-calendar` for the first three plans. Use `--case calendar-identities` for revisions, `--case archive-bench` for the large archive and `--scenario public-publishing --case ical-query-evidence` for cursor traversal. Each focused check ran before the [full rehearsal](27-ZIP-ACCEPTANCE.md).

## Per-task verification

| Task | Requirement | Observed behavior | Evidence | Result |
| --- | --- | --- | --- | --- |
| 01-01 | PUB-09 | Simultaneous local days, New Year, New York midnight and both sides of 11:00 UTC agree with the database calculation. | [Dates](../../../../tests/compat/public-days.php), [all zones](27-TRANSITIONS.md) | Passed |
| 01-02 | PUB-09 | Rows, counts, menu period, visitor selection, group limits, ongoing dates and ticket eligibility agree before truncation. | [Date-line fixture](../../../../tests/compat/public-days.php) | Passed |
| 02-01 | PUB-08 | Readable names and offsets include explicit UTC, fractional offsets and both ends of a DST span. Clock-only, site and unknown fields retain their original semantics. | [Clock checks](../../../../tests/compat/public-times.php) | Passed |
| 02-02 | PUB-08 | Shortcode, dynamic block, sidebar and related shows display the saved clock. The original owner template priority still applies. | [Visitor pages](../../../../tests/compat/public-timezones.cjs), [layout](../../../../tests/compat/public-layout.php) | Passed |
| 03-01 | PUB-09, FEED-10, FEED-12 | Scope and order precede feed limits. Calendar counts and samples agree with actual feed rows. The capped history test excludes a neighboring artist. | [HTTP membership](../../../../tests/compat/public-calendar-times.php), [pages](../../../../tests/compat/public-zone-revisions.php) | Passed |
| 03-02 | FEED-10, FEED-12, PUB-10 | Parsed Google links, iCalendar fields, RSS stamps and JSON-LD agree with fixed July and March examples. Cancelled and expired shows lose their offers. | [Output comparisons](../../../../tests/compat/public-calendar-times.php) | Passed |
| 04-01 | FEED-11 | Four URLs kept their own original IDs. Content changes advanced revisions once. Equivalent offsets and venue defaults had no effect. | [Revisions](../../../../tests/compat/public-zone-revisions.php), [reviewed writes](../../../../tests/compat/international-tours.cjs) | Passed |
| 04-02 | PUB-09, FEED-11 | Three pages of 209 expected shows, including 205 ties and 16 cancellations, had no omissions or duplicates. The larger traversal crossed 57 page boundaries. | [Capped pages](../../../../tests/compat/public-zone-revisions.php), [query measurement](27-ZIP-ACCEPTANCE.md#public-shows-and-calendars) | Passed |
| 05-01 | All six | Anonymous readers see the same saved times from two viewer zones. Tab and Enter activate a one-event cancellation file on every page with calendar actions. | [Interface review](27-UI-REVIEW.md) | Passed |
| 05-02 | All six | Both installed visitor jobs and all 129 jobs passed. The release checks reject missing, false, malformed or duplicate evidence. | [Release tests](../../../../tools/release/test_release.py), [full results](27-RESULTS.json) | Passed |

## Failures and corrections

1. The original day rule admitted an expired show, displaced a limited result and left an expired offer in structured data. The [first plan](27-01-SUMMARY.md) corrected the query and the offer.
2. Missing labels and conflicting actions failed the [rendered checks](27-02-SUMMARY.md). Nine more checks exposed the independent feed and preview rules in [plan 03](27-03-SUMMARY.md).
3. The first browser fixture needed to load its schedule from the mounted test directory. Screenshot review caught split end dates. A stricter Google flag check caught six malformed query values. The package now carries a self-contained migration guide. [Review resolutions](27-REVIEW.md) include all follow-up checks.

## Validation audit

On December 27, 2026 all five plans passed structure, file and link checks. All ten tasks have executable evidence. The final [compatibility report](27-RESULTS.json) covers the pinned public, admin, upgrade, archive and spreadsheet jobs. The [Phase 28 handoff](27-HANDOFF.md) distinguishes site output from additional external client and release checks.
