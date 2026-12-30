# Roadmap: GigPress

## Milestones

- [ ] **v2.10.0 Show Drafts and Scheduled Announcements** — Phases 29–32
- [x] [v2.9.0 International Touring and Timezone Support](milestones/v2.9.0-ROADMAP.md) · Phases 25–28 · Verified and archived December 28, 2026
- [x] [v2.8.0 Show Management and Tour Scheduling](milestones/v2.8.0-ROADMAP.md) · Phases 21–24 · Verified and archived December 26, 2026
- [x] [v2.7.0 Public Show Listings and WordPress Integration](milestones/v2.7.0-ROADMAP.md) · Phases 17–20 · Verified and archived December 25, 2026
- [x] [v2.6.0 Flexible Imports and Calendar Management](milestones/v2.6.0-ROADMAP.md) · Phases 13–16 · Verified and archived December 24, 2026
- [x] [v2.5.0 Calendar Subscriptions, Updates and Releases](milestones/v2.5.0-ROADMAP.md) · Phases 09–12 · Verified and archived December 22, 2026
- [x] [v1.0 Security Follow-up](milestones/v1.0-ROADMAP.md) · Phases 06–08 · Archived December 21, 2026
- [x] [Compatibility and workflow delivery](milestones/archived-20261013-ROADMAP.md) · Phases 01–05 · Completed October 12, 2026

## v2.10.0 Show Drafts and Scheduled Announcements

Prepare a tour privately, review the dates and announce them together without changing the advertised time at each venue. Start from [GigPress 2.9.0](https://github.com/DavidZenz/gigpress/releases/tag/2.9.0) and preserve existing visibility, public URLs, calendar identities, CSV formats and theme overrides.

[23 requirements](REQUIREMENTS.md) · [Research](research/SUMMARY.md) · [Phase 29 baseline](phases/29-publication-controls/29-BASELINE.md) · [Milestone history](MILESTONES.md) · [Release guide](../docs/releasing.md)

## Phases

- [x] **Phase 29: Publication Controls** - Organizers can save a show privately and publish it intentionally while existing schedules keep their visibility. (completed 2026-12-29)
- [x] **Phase 30: Draft Management and Previews** - Organizers can find, preview, copy and import private shows, then publish the dates they reviewed. (completed 2026-12-29)
- [x] **Phase 31: Scheduled Announcements** - A publisher can schedule one announcement for selected dates in different timezones and change it while it is pending. (completed 2026-12-30)
- [x] **Phase 32: Publication Integrity and Release Qualification** - Maintainers can prove that a private tour becomes public only when intended and that existing sites can upgrade safely. (completed 2026-12-30)

## Phase Details

### Phase 29: Publication Controls

**Goal**: Organizers can save a show privately and publish it intentionally while existing schedules keep their visibility.
**Depends on**: None
**Requirements**: DRAFT-01, DRAFT-02, DRAFT-03, DRAFT-04, DRAFT-05, PUB-11, UPD-10
**Success Criteria** (what must be TRUE):
  1. A fresh site and an upgraded 2.9.0 site can save, reopen, edit and publish a single show. Its local time and performance status survive the transition. A form error or a second submission cannot publish it unintentionally.
  2. A subscriber, contributor, author and administrator receive the agreed actions and clear feedback. A stricter management setting, a custom capability or a change of access between review and save is respected on every write path, including shared records.
  3. Before publication a distinctive draft is absent from public HTML, JSON-LD, the block, sidebar, related shows, visitor choices, RSS, all calendar routes and a download by ID. It cannot change a count or displace a visible date. After publication it appears once wherever eligible.
  4. An automatic or linked WordPress post cannot make the draft public. Existing articles retain their status. Trash and Undo preserve each show's prior publication state, performance status and identity.
  5. Existing active, sold-out, cancelled and trashed rows retain their meaning through a fresh install, an upgrade, an interrupted migration and recovery. Public URLs, timezones, calendar identities and custom templates continue to work.

**Canonical refs**: `admin/db.php`, `admin/new.php`, `admin/handlers.php`, `admin/settings.php`, `lib/listing-selection.php`, `output/gigpress_shows.php`, `output/gigpress_sidebar.php`, `output/gigpress_related.php`, `output/feed.php`, `output/ical.php`, `tests/compat/administration-entry.php`, `tests/compat/public-feeds.php`
**UI hint**: yes
**Plans**: 6/6 plans complete

- [x] 29-01 — Protect upgraded records and default new rows to private
- [x] 29-02 — Enforce one public selection rule before counting and limiting
- [x] 29-03 — Save drafts and publish individual shows deliberately
- [x] 29-04 — Guard shared changes, Trash and restoration
- [x] 29-05 — Apply publication policy across existing alternate writers
- [x] 29-06 — Prove the installed workflows and document the change

[Phase 29 verification](phases/29-publication-controls/29-VERIFICATION.md) · [Installed results](phases/29-publication-controls/29-ZIP-ACCEPTANCE.md) · [Phase 30 handoff](phases/29-publication-controls/29-HANDOFF.md)

### Phase 30: Draft Management and Previews

**Goal**: Organizers can find, preview, copy and import private shows, then publish the dates they reviewed.
**Depends on**: Phase 29
**Requirements**: FIND-05, DRAFT-06, DRAFT-07, BULK-08, CSV-15, CSV-16
**Success Criteria** (what must be TRUE):
  1. An organizer can combine the Drafts filter with search, performance status and dates. Selected IDs survive pagination. Copying produces an independent private show with the intended local clock and its own identity.
  2. An authorized organizer can review specific draft dates privately. The preview is unavailable to a signed-out visitor or a different site, cannot be reused by a shared cache and leaves the public block, page and feeds unchanged.
  3. A publisher reviews the count and exact dates before confirmation. A changed row, expired review, repeated submission or interrupted write never publishes an unreviewed date. The result identifies what happened and how to retry safely.
  4. An organizer can choose draft import from native and mapped CSV, correct rows and retry without an accidental public date. Verify saved mappings and both 23- and 24-column spreadsheet round trips.
  5. Keyboard users can complete the principal workflows, correct errors and read results. Server-rendered forms retain usable paths with scripting disabled.

**Canonical refs**: `admin/show-list.php`, `admin/show-selection.php`, `admin/bulk-store.php`, `admin/bulk-apply.php`, `admin/csv-preview.php`, `admin/csv-export.php`, `lib/listing-preview.php`, `lib/shows-block.php`, `tests/compat/bulk-editing.cjs`, `tests/compat/selection-csv.cjs`
**UI hint**: yes
**Plans**: 6/6 plans complete

- [x] 30-01 — Find drafts and copy a show privately
- [x] 30-02 — Preview selected drafts in the private listing
- [x] 30-03 — Review and publish exact draft IDs once
- [x] 30-04 — Bind native and mapped CSV draft intent
- [x] 30-05 — Preserve public CSV exports and explain draft exclusions
- [x] 30-06 — Verify installed workflows and document the new controls

[Phase 30 verification](phases/30-draft-management-and-previews/30-VERIFICATION.md) · [Installed results](phases/30-draft-management-and-previews/30-ZIP-ACCEPTANCE.md) · [Phase 31 handoff](phases/30-draft-management-and-previews/30-HANDOFF.md)

### Phase 31: Scheduled Announcements

**Goal**: A publisher can schedule one announcement for selected dates in different timezones and change it while it is pending.
**Depends on**: Phase 30
**Requirements**: ANN-01, ANN-02, ANN-03, ANN-04, ANN-05
**Success Criteria** (what must be TRUE):
  1. A publisher can choose one or many drafts, review the exact selection and a zoned announcement instant, then locate the pending announcement again. A gap or repeated wall time requires an explicit correction or choice.
  2. For Friday, July 2, 2027 at 10:00 in Europe/Vienna, every selected eligible date stays private through 07:59:59 UTC and becomes public at 08:00:00 UTC. Vienna, London and New York performances keep their advertised local times after a site timezone change.
  3. With background processing delayed or disabled, the first fresh origin request after the deadline sees all eligible dates. The same cutoff applies to HTML and paged feeds. Public controls and unrelated drafts stay unchanged.
  4. Postponing leaves the original deadline harmless. Cancelling a pending announcement leaves its dates private with no calendar cancellation. Stale confirmations, racing edits and retries cannot undo the latest valid decision.

**Canonical refs**: `gigpress.php`, `lib/event-time.php`, `lib/public-day.php`, `lib/mutation-lock.php`, `admin/schedule-save.php`, `admin/reschedule-apply.php`, `lib/calendar-state.php`, `tests/compat/international-tours.php`, `tests/compat/public-days.php`
**UI hint**: yes
**Plans**: 6/6 plans complete

- [x] 31-01 — Upgrade show storage and apply the request cutoff
- [x] 31-02 — Resolve and review zoned announcement times
- [x] 31-03 — Schedule one verified selection atomically
- [x] 31-04 — Protect and revise pending announcements
- [x] 31-05 — Make scheduling and pending changes accessible in Shows
- [x] 31-06 — Prove the international reveal on an installed candidate

[Phase 31 verification](phases/31-scheduled-announcements/31-VERIFICATION.md) · [Installed results](phases/31-scheduled-announcements/31-ZIP-ACCEPTANCE.md) · [Phase 32 handoff](phases/31-scheduled-announcements/31-HANDOFF.md)

### Phase 32: Publication Integrity and Release Qualification

**Goal**: Maintainers can prove that a private tour becomes public only when intended and that existing sites can upgrade safely.
**Depends on**: Phase 31
**Requirements**: TOUR-02, PUB-12, FEED-13, UPD-11, REL-14
**Success Criteria** (what must be TRUE):
  1. Take a 30-date international tour through private preparation, preview, publication and later changes on the installed candidate. Compare exact IDs, performance times and public controls before, at and after reveal. Include postponement, cancellation and a visitor with no cookies.
  2. Compare listings, theme overrides, metadata, filters, RSS, individual downloads and each subscription. Exercise conditional GET and HEAD, an unchanged draft edit, history caps, pagination and the first request after a quiet period. Check that private previews stay out of public caches.
  3. Refresh existing subscription URLs before and after the announcement, a move and a public cancellation. Confirm one event per newly eligible show, correct times and revisions, unchanged prior identities and no duplicate or private events.
  4. Upgrade the pinned 2.9.0 ZIP on single-site and network installations on WordPress 7.0 and 7.1. Compare settings, data, pending reviews, public views, template overrides and calendar identities. Record recovery and cache guidance.
  5. Two clean builds agree on the ZIP and manifest. Run all 129 existing jobs plus publication coverage, retain installed results and document remaining limits for the audit. Release dispatch and deployment approval stay separate.

**Canonical refs**: `tests/compat/public-timezones.cjs`, `tests/compat/tour-calendars.cjs`, `tests/compat/tour-client.py`, `tests/compat/updates/browser.cjs`, `lib/feed-response.php`, `tools/release/baseline.json`, `tools/release/candidate.py`, `tools/release/matrix.py`, `docs/releasing.md`, `.github/workflows/release.yml`
**UI hint**: no
**Plans**: 6/6 plans complete

[Verification](phases/32-publication-integrity-and-release-qualification/32-VERIFICATION.md) · [Installed results](phases/32-publication-integrity-and-release-qualification/32-ZIP-ACCEPTANCE.md) · [Calendar observations](phases/32-publication-integrity-and-release-qualification/32-CLIENTS.md) · [Audit handoff](phases/32-publication-integrity-and-release-qualification/32-HANDOFF.md)

- [x] 32-01 — Follow the imported dates into a reviewed announcement
- [x] 32-02 — Prove anonymous publication at the exact second
- [x] 32-03 — Verify persistent subscribers through publication and edits
- [x] 32-04 — Verify the four native update paths
- [x] 32-05 — Require installed publication jobs and reject stale reports
- [x] 32-06 — Rehearse the candidate and retain qualification evidence

## Progress

| Phase | Plans Complete | Status | Completed |
| --- | --- | --- | --- |
| 29. Publication Controls | 6/6 | Complete | 2026-12-29 |
| 30. Draft Management and Previews | 6/6 | Complete | 2026-12-29 |
| 31. Scheduled Announcements | 6/6 | Complete | 2026-12-30 |
| 32. Publication Integrity and Release Qualification | 6/6 | Complete | 2026-12-30 |
