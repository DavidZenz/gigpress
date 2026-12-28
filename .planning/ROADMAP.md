# Roadmap: GigPress

## Milestones

- [ ] **v2.9.0 International Touring and Timezone Support** — Phases 25–28
- [x] [v2.8.0 Show Management and Tour Scheduling](milestones/v2.8.0-ROADMAP.md) · Phases 21–24 · Verified and archived December 26, 2026
- [x] [v2.7.0 Public Show Listings and WordPress Integration](milestones/v2.7.0-ROADMAP.md) · Phases 17–20 · Verified and archived December 25, 2026
- [x] [v2.6.0 Flexible Imports and Calendar Management](milestones/v2.6.0-ROADMAP.md) · Phases 13–16 · Verified and archived December 24, 2026
- [x] [v2.5.0 Calendar Subscriptions, Updates and Releases](milestones/v2.5.0-ROADMAP.md) · Phases 09–12 · Verified and archived December 22, 2026
- [x] [v1.0 Security Follow-up](milestones/v1.0-ROADMAP.md) · Phases 06–08 · Archived December 21, 2026
- [x] [Compatibility and workflow delivery](milestones/archived-20261013-ROADMAP.md) · Phases 01–05 · Completed October 12, 2026

## v2.9.0 International Touring and Timezone Support

An organizer enters the time printed on the ticket. GigPress keeps that time through tour changes and delivers the correct calendar event to subscribers. Build on the [published 2.8.0 plugin](https://github.com/DavidZenz/gigpress/releases/tag/2.8.0) and preserve site-time schedules, 23-column CSV, existing public URLs and theme overrides.

[22 requirements](REQUIREMENTS.md) · [Research](research/SUMMARY.md) · [Phase 25 baseline](phases/25-timezone-foundations/25-BASELINE.md) · [Milestone history](MILESTONES.md) · [Release guide](../docs/releasing.md)

All 19 plans across the four phases are complete. [The next step is the v2.9.0 milestone audit](phases/28-calendar-interoperability-and-release-qualification/28-HANDOFF.md).

## Phases

- [x] **Phase 25: Timezone Foundations** - Administrators can give a show the right local time without changing the meaning of existing schedules. (completed 2026-12-27)
- [x] **Phase 26: International Tour Management** - Organizers can schedule, change and transfer a tour across timezones while keeping each performance at its advertised local time. (completed 2026-12-27)
- [x] **Phase 27: Public Listings and Calendar Accuracy** - Visitors can read the performance time at the venue and add the same event to their calendars from any supported public view. (completed 2026-12-27)
- [x] **Phase 28: Calendar Interoperability and Release Qualification** - Maintainers can demonstrate that an international tour survives a real upgrade and refreshes correctly in calendar software. (completed 2026-12-28)

## Phase Details

### Phase 25: Timezone Foundations

**Goal**: Administrators can give a show the right local time without changing the meaning of existing schedules.
**Depends on**: None
**Requirements**: ZONE-01, ZONE-02, ZONE-03, ZONE-04, ZONE-05, ZONE-06
**Success Criteria** (what must be TRUE):
  1. On a fresh site and an upgraded 2.8.0 site, an administrator can save a named venue default, change it and clear it. An inline venue and a venue created on the Venues screen behave consistently.
  2. An administrator can add, edit and copy a show with a visible timezone choice. A changed venue default leaves existing performances intact. Invalid input retains the rest of the form and can be corrected by keyboard with scripts disabled.
  3. For July 15, 2027 at 20:00, shows assigned to Vienna, London and New York resolve to 18:00 UTC, 19:00 UTC and 00:00 UTC on July 16. A linked post created for the show date follows the intended instant. Existing posts remain unchanged.
  4. The editor handles missing and repeated local times at both boundaries without guessing. Test one-hour and half-hour transitions, true midnight, seconds, unspecified times and a span that crosses a clock change.
  5. Existing rows continue to follow the site setting, including a manual offset. A named show stays at its own local time after a site change. Fresh installation, historical migrations and interrupted upgrades preserve IDs, settings and calendar state.

**Canonical refs**: `admin/db.php`, `admin/venues.php`, `admin/new.php`, `admin/handlers.php`, `lib/event-time.php`, `admin/schedule-dates.php`, `lib/calendar-state.php`, `tests/compat/hardening-time-calendar.php`, `tests/compat/upgrade-preservation-migrations.php`
**UI hint**: yes
**Plans**: 4/4 plans complete

- [x] 25-01 — Resolve and validate local performance times
- [x] 25-02 — Upgrade venue and show storage without changing legacy dates
- [x] 25-03 — Save venue defaults and preview show timezones
- [x] 25-04 — Verify an installed upgrade and the organizer workflow

[Phase 25 verification](phases/25-timezone-foundations/25-VERIFICATION.md) · [Installed upgrade results](phases/25-timezone-foundations/25-ZIP-ACCEPTANCE.md) · [Phase 26 handoff](phases/25-timezone-foundations/25-HANDOFF.md)

### Phase 26: International Tour Management

**Goal**: Organizers can schedule, change and transfer a tour across timezones while keeping each performance at its advertised local time.
**Depends on**: Phase 25
**Requirements**: DATE-06, BULK-06, MOVE-03, BULK-07, CSV-13, CSV-14
**Success Criteria** (what must be TRUE):
  1. An organizer can review one mixed-zone tour, correct a problematic row and create independent performances with the expected clocks. Cover the existing 100-date limit, duplicate slots, retry and an edited venue after review.
  2. Bulk review explains the local effect of a venue or zone change for the selected shows. Confirmation protects unchecked rows, intervening edits and other users’ selections.
  3. Moving a tour across different clock-change weekends preserves seconds, inclusive spans, unknown times and relationships. Undo restores the previous dates and zones without overwriting subsequent changes.
  4. Existing 23-column files and saved mappings still work. A zone-aware transfer survives a spreadsheet round trip with explicit zones, site-time shows and rejected rows accounted for. A lossy export is apparent before download.
  5. A stale preview, duplicate record or failed write produces a row-level explanation. A corrected retry leaves the intended number of shows and no unintended venue changes.

**Canonical refs**: `admin/schedule-dates.php`, `admin/schedule-save.php`, `admin/bulk-fields.php`, `admin/bulk-apply.php`, `admin/reschedule-dates.php`, `admin/reschedule-apply.php`, `admin/csv.php`, `admin/csv-preview.php`, `admin/csv-export.php`, `admin/csv-mapping.php`, `tools/release/spreadsheet.py`
**UI hint**: yes
**Plans**: 5/5 plans complete

- [x] 26-01 — Resolve and save each scheduled performance in its own timezone
- [x] 26-02 — Review bulk timezone and venue changes and restore the original choices
- [x] 26-03 — Move and undo calendar dates using the saved show zone
- [x] 26-04 — Round-trip explicit show timezones alongside legacy CSV files
- [x] 26-05 — Verify mixed tours in installed WordPress and spreadsheet software

[Phase 26 verification](phases/26-international-tour-management/26-VERIFICATION.md) · [Installed and spreadsheet results](phases/26-international-tour-management/26-ZIP-ACCEPTANCE.md) · [Phase 27 handoff](phases/26-international-tour-management/26-HANDOFF.md)

### Phase 27: Public Listings and Calendar Accuracy

**Goal**: Visitors can read the performance time at the venue and add the same event to their calendars from any supported public view.
**Depends on**: Phase 26
**Requirements**: PUB-08, PUB-09, FEED-10, FEED-11, FEED-12, PUB-10
**Success Criteria** (what must be TRUE):
  1. An attendee can read local dates, clocks and zone context in a shortcode, the Shows block, sidebar and related-show views. Existing shortcodes, saved blocks and theme overrides continue to work on narrow screens and without JavaScript.
  2. At midnight and on both sides of the date line, the chosen day policy agrees across visible rows, counts, filters, pages and feed eligibility. The legacy cutoff, ongoing shows and bounded history remain covered.
  3. The July examples from Phase 25 match the actual Google links, iCalendar downloads, RSS timestamps and structured data. Multi-day shows use each boundary’s own offset. Untimed shows keep their dates and exclusive calendar ends.
  4. An existing upcoming, all-dates or filtered subscription can refresh after an edit, move, cancellation and Undo. Event IDs remain stable, changed payloads advance the revision and unchanged reads do not.
  5. The visitor can navigate tied dates and an archive spanning more than one 100-row calendar page without omissions or repeats. Verification covers both WordPress lines and the existing archive performance checks.

**Canonical refs**: `gigpress.php`, `lib/event-time.php`, `lib/listing-selection.php`, `lib/calendar-state.php`, `output/gigpress_shows.php`, `output/gigpress_sidebar.php`, `output/gigpress_related.php`, `output/ical.php`, `output/feed.php`, `tests/compat/hardening-calendar-identities.php`, `tests/compat/visitor-filters.cjs`
**UI hint**: yes
**Plans**: 5/5 plans complete

- [x] 27-01 — Use the correct local day before counting and limiting public shows
- [x] 27-02 — Publish readable show clocks without changing theme overrides
- [x] 27-03 — Align calendars, RSS and structured data with the published performance
- [x] 27-04 — Verify existing subscriptions across tour edits and tied calendar pages
- [x] 27-05 — Verify the installed visitor experience and compatibility suite

[Phase 27 verification](phases/27-public-listings-and-calendar-accuracy/27-VERIFICATION.md) · [Installed results](phases/27-public-listings-and-calendar-accuracy/27-ZIP-ACCEPTANCE.md) · [Phase 28 handoff](phases/27-public-listings-and-calendar-accuracy/27-HANDOFF.md)

### Phase 28: Calendar Interoperability and Release Qualification

**Goal**: Maintainers can demonstrate that an international tour survives a real upgrade and refreshes correctly in calendar software.
**Depends on**: Phase 27
**Requirements**: TOUR-01, ICAL-02, UPD-09, REL-13
**Success Criteria** (what must be TRUE):
  1. From the installed ZIP, follow one international tour through entry, CSV transfer, edits, a clock change, cancellation, rescheduling and Undo. Compare the original show IDs and the expected local and UTC times at each step.
  2. Refresh an unchanged subscription URL in the repeatable calendar setup and an additional client. Compare two subscriber timezones against independent expected instants. Record application versions, event counts, changes, duplicates and any observation limits.
  3. Upgrade the pinned 2.8.0 ZIP on single-site and network installations on both supported WordPress lines. Compare shows, relations, preferences, pending reviews, theme overrides, published listings and all existing calendar identities.
  4. Two clean builds of the candidate match. The complete compatibility suite covers the existing 129 jobs and new timezone scenarios. Retain the package manifest, results and client evidence for milestone audit. Release dispatch and deployment approval remain separate.

**Canonical refs**: `tests/compat/tour-calendars.cjs`, `tests/compat/tour-client.py`, `tests/compat/updates/browser.cjs`, `tools/release/baseline.json`, `tools/release/candidate.py`, `tools/release/matrix.py`, `docs/releasing.md`, `.github/workflows/release.yml`
**UI hint**: no
**Plans**: 5/5 plans complete

- [x] 28-01 — Check all four calendar routes through the installed upgrade
- [x] 28-02 — Exercise one international tour from entry through Undo
- [x] 28-03 — Observe subscriptions from Los Angeles and Auckland
- [x] 28-04 — Require complete evidence and document reproduction
- [x] 28-05 — Qualify the final rehearsal and preserve the audit record

[Phase 28 verification](phases/28-calendar-interoperability-and-release-qualification/28-VERIFICATION.md) · [Installed results](phases/28-calendar-interoperability-and-release-qualification/28-ZIP-ACCEPTANCE.md) · [Client checks](phases/28-calendar-interoperability-and-release-qualification/28-CLIENTS.md) · [Milestone audit handoff](phases/28-calendar-interoperability-and-release-qualification/28-HANDOFF.md)

## Progress

| Phase | Plans Complete | Status | Completed |
| --- | --- | --- | --- |
| 25. Timezone Foundations | 4/4 | Complete | 2026-12-27 |
| 26. International Tour Management | 5/5 | Complete | 2026-12-27 |
| 27. Public Listings and Calendar Accuracy | 5/5 | Complete | 2026-12-27 |
| 28. Calendar Interoperability and Release Qualification | 5/5 | Complete | 2026-12-28 |
