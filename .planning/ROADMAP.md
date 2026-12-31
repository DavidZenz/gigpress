# Roadmap: GigPress

## Milestones

- [ ] **v2.11.0 Ticket Availability and Sales Scheduling** — Phases 33–36
- [x] [v2.10.0 Show Drafts and Scheduled Announcements](milestones/v2.10.0-ROADMAP.md) · Phases 29–32 · Verified and archived December 30, 2026
- [x] [v2.9.0 International Touring and Timezone Support](milestones/v2.9.0-ROADMAP.md) · Phases 25–28 · Verified and archived December 28, 2026
- [x] [v2.8.0 Show Management and Tour Scheduling](milestones/v2.8.0-ROADMAP.md) · Phases 21–24 · Verified and archived December 26, 2026
- [x] [v2.7.0 Public Show Listings and WordPress Integration](milestones/v2.7.0-ROADMAP.md) · Phases 17–20 · Verified and archived December 25, 2026
- [x] [v2.6.0 Flexible Imports and Calendar Management](milestones/v2.6.0-ROADMAP.md) · Phases 13–16 · Verified and archived December 24, 2026
- [x] [v2.5.0 Calendar Subscriptions, Updates and Releases](milestones/v2.5.0-ROADMAP.md) · Phases 09–12 · Verified and archived December 22, 2026
- [x] [v1.0 Security Follow-up](milestones/v1.0-ROADMAP.md) · Phases 06–08 · Archived December 21, 2026
- [x] [Compatibility and workflow delivery](milestones/archived-20261013-ROADMAP.md) · Phases 01–05 · Completed October 12, 2026

## v2.11.0 Ticket Availability and Sales Scheduling

Announce a show before its tickets become available, then offer the correct external destination through presale, general admission and closing. Keep existing ticket behavior for shows without timing. Start with [GigPress 2.10.0](https://github.com/DavidZenz/gigpress/releases/tag/2.10.0) and preserve performance clocks, calendar identities, public URLs and theme overrides.

[23 requirements](REQUIREMENTS.md) · [Research](research/SUMMARY.md) · [Phase 33 verification](phases/33-ticket-availability-foundations/33-VERIFICATION.md) · [Phase 34 verification](phases/34-presales-and-tour-wide-management/34-VERIFICATION.md) · [Phase 35 verification](phases/35-public-ticket-experience/35-VERIFICATION.md) · [Phase 36 verification](phases/36-ticket-integrity-and-release-qualification/36-VERIFICATION.md) · [Milestone history](MILESTONES.md) · [Release guide](../docs/releasing.md)

## Phases

- [x] **Phase 33: Ticket Availability Foundations** - An organizer can give a show an optional sales window without changing its announcement, performance time or existing ticket behavior. (completed 2026-12-30)
- [x] **Phase 34: Presales and Tour-wide Management** - A publisher can prepare separate presale and general-sale links across selected dates and safely reverse reviewed changes. (completed 2026-12-31)
- [x] **Phase 35: Public Ticket Experience** - Visitors can tell when tickets are available and reach the correct provider from every supported public view. (completed 2026-12-31)
- [x] **Phase 36: Ticket Integrity and Release Qualification** - Maintainers can demonstrate correct sales transitions on the installed candidate and safe upgrades from 2.10.0. (completed 2026-12-31)

## Phase Details

### Phase 33: Ticket Availability Foundations

**Goal**: An organizer can give a show an optional sales window without changing its announcement, performance time or existing ticket behavior.
**Depends on**: None
**Requirements**: SALE-01, ZONE-07, SALE-02, SALE-03, SALE-04, UPD-12
**Success Criteria** (what must be TRUE):
  1. On a fresh site and an upgraded 2.10.0 site, reopen a show before and after adding or clearing timing. Verify unchanged shows and a resumed migration against the released baseline.
  2. Review valid times in two zones. Correct a skipped time, select either occurrence of a repeated hour and reject a reversed interval without shifting the submitted date or losing input.
  3. With no background job, request the show immediately before, at and after opening and closing. A draft, pending announcement, cancelled show or sold-out performance cannot open an early purchase path. Check raw output and export selection as well as visible actions.
  4. Repeat a stale edit and revoke publishing permission between load and save. Check the original ticket settings and linked post remain intact.
  5. Move, copy and postpone a timed show. Surface conflicts before saving and verify the resulting instants, destinations, announcement and local performance time independently.

**Plans**: 6/6 plans complete

- [x] 33-01 — Add resumable storage and clock rules
- [x] 33-02 — Protect ticket data on read
- [x] 33-03 — Edit one show safely
- [x] 33-04 — Preserve timing through changes
- [x] 33-05 — Exercise the installed behavior
- [x] 33-06 — Rehearse and verify

### Phase 34: Presales and Tour-wide Management

**Goal**: A publisher can prepare separate presale and general-sale links across selected dates and safely reverse reviewed changes.
**Depends on**: Phase 33
**Requirements**: SALE-05, SALE-06, BULK-09, BULK-10, BULK-11, BULK-12
**Success Criteria** (what must be TRUE):
  1. Give two dates distinct presale and general destinations. Inspect the authorized preview on both sides of each transition and confirm it is unavailable to anonymous and unrelated sessions.
  2. Select dates across pages and timezones, change their timing and verify their individual links survive. An explicit replacement is distinguishable from keeping a link.
  3. Change one reviewed row and add a new date before confirmation. Verify protected rows, clear results and safe retries with scripts enabled and disabled.
  4. Undo a confirmed change after another edit. Verify eligibility, clocks and destination for each row, including a date awaiting announcement. Replaying a used review cannot apply it twice.

**Plans**: 6/6 plans complete

- [x] 34-01 — Presale storage and public eligibility
- [x] 34-02 — Single-show presale and private timeline
- [x] 34-03 — Per-show review of tour sales
- [x] 34-04 — Confirmation, retry and Undo
- [x] 34-05 — Installed regression coverage
- [x] 34-06 — Compatibility and phase verification

### Phase 35: Public Ticket Experience

**Goal**: Visitors can tell when tickets are available and reach the correct provider from every supported public view.
**Depends on**: Phase 34
**Requirements**: VISIT-04, VISIT-05, PUB-13, PUB-14, FEED-14, CSV-17
**Success Criteria** (what must be TRUE):
  1. Check each public state on the same dates in the block, shortcode, sidebar, related listing and a theme override. Compare the rendered actions and underlying markup with distinct presale and general URL markers.
  2. Read the next relevant time and operate links on mobile and desktop with and without scripts. Confirm focus, meaningful action names and accessible dynamic feedback.
  3. At each boundary compare RSS, structured offers, calendars and individual downloads. Revalidate using the prior ETag. A changed representation returns the new body and existing calendar IDs stay stable.
  4. Round-trip both CSV layouts and a saved mapping. Verify visible omission feedback, unchanged legacy transfer behavior and no early link at the destination.

**Plans**: 6/6 plans complete

- [x] 35-01 — Public sale labels and destinations
- [x] 35-02 — Local time and live availability
- [x] 35-03 — Feed and calendar transitions
- [x] 35-04 — Restricted transfer feedback
- [x] 35-05 — Installed visitor and transfer checks
- [x] 35-06 — Compatibility and handoff

### Phase 36: Ticket Integrity and Release Qualification

**Goal**: Maintainers can demonstrate correct sales transitions on the installed candidate and safe upgrades from 2.10.0.
**Depends on**: Phase 35
**Requirements**: TOUR-03, PUB-15, FEED-15, UPD-13, REL-15
**Success Criteria** (what must be TRUE):
  1. Run the installed tour on both WordPress lines with WP-Cron disabled. Verify exact membership, destination and local performance clocks at announcement, presale, general sale and close.
  2. Exercise an earlier or postponed deadline, a moved date, cancellation, sold-out status and an unchanged control. Compare fresh and conditional responses and search for each withheld marker.
  3. Refresh existing subscriptions across the changes. Check event identity, effective revisions and subscriber-visible local times without recreating the subscriptions.
  4. Recover from a rejected ZIP and retry on all four upgrade paths. Preserve existing ticket URLs, published shows, drafts, scheduled announcements, review safeguards, theme overrides and subscriptions.
  5. Build twice from the same commit, match both asset digests and pass the previous 131 jobs plus ticket checks. Reject incomplete evidence. Record any limits separately from release approval.

**Plans**: 6/6 plans complete

- [x] 36-01 — Prepare thirty independently identifiable sales
- [x] 36-02 — Observe changing ticket availability
- [x] 36-03 — Track subscriber continuity
- [x] 36-04 — Recover upgrades with private records
- [x] 36-05 — Require complete evidence
- [x] 36-06 — Rehearse and document the release candidate

## Progress

| Phase | Plans Complete | Status | Completed |
| --- | --- | --- | --- |
| 33. Ticket Availability Foundations | 6/6 | Complete    | 2026-12-30 |
| 34. Presales and Tour-wide Management | 6/6 | Complete    | 2026-12-31 |
| 35. Public Ticket Experience | 6/6 | Complete    | 2026-12-31 |
| 36. Ticket Integrity and Release Qualification | 6/6 | Complete    | 2026-12-31 |
