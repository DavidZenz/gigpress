# Roadmap: GigPress

## Milestones

- [ ] **v2.8.0 Show Management and Tour Scheduling** — Phases 21–24
- [x] [v2.7.0 Public Show Listings and WordPress Integration](milestones/v2.7.0-ROADMAP.md) · Phases 17–20 · Verified and archived December 25, 2026
- [x] [v2.6.0 Flexible Imports and Calendar Management](milestones/v2.6.0-ROADMAP.md) · Phases 13–16 · Verified and archived December 24, 2026
- [x] [v2.5.0 Calendar Subscriptions, Updates and Releases](milestones/v2.5.0-ROADMAP.md) · Phases 09–12 · Verified and archived December 22, 2026
- [x] [v1.0 Security Follow-up](milestones/v1.0-ROADMAP.md) · Phases 06–08 · Archived December 21, 2026
- [x] [Compatibility and workflow delivery](milestones/archived-20261013-ROADMAP.md) · Phases 01–05 · Completed October 12, 2026

## v2.8.0 Show Management and Tour Scheduling

Help administrators manage a tour from the Shows screen. Build on the published [2.7.1 release](https://github.com/DavidZenz/gigpress/releases/tag/2.7.1) and preserve its status-aware Trash Undo, public listings and calendar identities.

All four phases passed verification. The [integrated rehearsal](phases/24-rescheduling-and-calendar-continuity/24-ZIP-ACCEPTANCE.md) passed 129 jobs. The milestone audit and release decision are pending.

[Requirements](REQUIREMENTS.md) · [Research](research/SUMMARY.md) · [Phase 21 baseline](phases/21-advanced-show-management/21-BASELINE.md) · [Milestone history](MILESTONES.md) · [Release guide](../docs/releasing.md)

## Phases

- [x] **Phase 21: Advanced Show Management** - Administrators can find the right shows and review an exact selection across pages. (completed 2026-12-26)
- [x] **Phase 22: Bulk Editing** - Administrators can review, apply and safely undo changes to selected shows. (completed 2026-12-26)
- [x] **Phase 23: Multiple-date Scheduling** - Administrators can create independent performances from one form and spot duplicate dates before saving. (completed 2026-12-26)
- [x] **Phase 24: Rescheduling and Calendar Continuity** - Administrators can move selected shows together while visitors and subscribers continue to see the correct dates. (completed 2026-12-26)

## Phase Details

### Phase 21: Advanced Show Management

**Goal**: Administrators can find the right shows and review an exact selection across pages.
**Depends on**: None
**Requirements**: FIND-01, FIND-02, FIND-03, FIND-04, SEL-01, SEL-02
**Success Criteria** (what must be TRUE):
  1. An administrator can search and combine dates and statuses, identify ongoing shows and correct a bad date range. The page reports accurate results for empty and populated searches.
  2. Given 26 shows across three artists with one in Trash, choosing the first two returns exactly their 24 visible IDs. Combining artist, venue and tour groups narrows the results. A missing or malformed member never widens the list.
  3. The list retains valid filters across sorting and page navigation. Tied dates, an out-of-range page, a direct show link, Edit, Copy, Trash and status-preserving Undo all behave predictably.
  4. An administrator can check and uncheck shows on different pages, inspect the exact selected names, dates and count, and clear the set. Unchecked matches, another user's selection and another site's shows never enter the set.
  5. On both supported WordPress lines the list works by keyboard, without scripts and at a narrow width. Existing administration regressions pass and a large archive can be filtered with bounded page reads.

**Canonical refs**: `admin/shows.php`, `admin/handlers.php`, `admin/listing-builder.php`, `lib/calendar-selection.php`, `admin/csv-selection.php`, `scripts/gigpress-admin.js`, `css/gigpress-admin.css`, `tests/compat/administration-list.php`, `tests/compat/hardening-archive-bench.php`
**UI hint**: yes
**Plans**: 4/4 plans complete

**Wave 1**
- [x] 21-01-PLAN.md — Search and filter live shows

**Wave 2**
- [x] 21-02-PLAN.md — Keep an exact selection across pages

**Wave 3**
- [x] 21-03-PLAN.md — Make the Shows screen usable with or without scripts

**Wave 4**
- [x] 21-04-PLAN.md — Verify the installed workflow and archive behavior

[Verification](phases/21-advanced-show-management/21-VERIFICATION.md) · [Compatibility report](phases/21-advanced-show-management/21-RESULTS.json) · [Bulk editing handoff](phases/22-bulk-editing/22-HANDOFF.md)

### Phase 22: Bulk Editing

**Goal**: Administrators can review, apply and safely undo changes to selected shows.
**Depends on**: Phase 21
**Requirements**: BULK-01, BULK-02, BULK-03, BULK-04, BULK-05
**Success Criteria** (what must be TRUE):
  1. Using the Phase 21 selection, an administrator can choose changes to statuses, tours, venues and ticket fields. Untouched values remain distinct across shows.
  2. The review names each show and shows old and new values. Cancelling, abandoning or correcting a preview leaves shows, related records and defaults intact.
  3. Confirmation uses only the reviewed IDs. Changed rows, unavailable destinations, lost permissions, another user's preview and repeat submissions cannot overwrite newer work.
  4. The results distinguish verified changes, unchanged rows, conflicts and failures. A retry leaves previous successes and unselected shows untouched.
  5. Undo restores each original value once, preserves subsequent edits and remains separate from Trash Undo. Verify mixed statuses, recovery after failure and cleanup.

**Canonical refs**: `admin/handlers.php`, `admin/shows.php`, `admin/permanent-delete.php`, `admin/db.php`, `lib/mutation-lock.php`, `lib/calendar-state.php`, `tests/compat/administration-list.php`, `tests/compat/hardening-uninstall.php`
**UI hint**: yes
**Plans**: 4/4 plans complete

**Wave 1**
- [x] 22-01-PLAN.md — Review changes from the checked shows

**Wave 2**
- [x] 22-02-PLAN.md — Apply reviewed changes and isolate failures

**Wave 3**
- [x] 22-03-PLAN.md — Restore verified changes from private history

**Wave 4**
- [x] 22-04-PLAN.md — Verify the installed workflow and compatibility

[Verification](phases/22-bulk-editing/22-VERIFICATION.md) · [Compatibility report](phases/22-bulk-editing/22-RESULTS.json) · [Scheduling handoff](phases/23-multiple-date-scheduling/23-HANDOFF.md)

### Phase 23: Multiple-date Scheduling

**Goal**: Administrators can create independent performances from one form and spot duplicate dates before saving.
**Depends on**: Phase 22
**Requirements**: DATE-01, DATE-02, DATE-03, DATE-04, DATE-05
**Success Criteria** (what must be TRUE):
  1. An administrator can enter shared details with several dates or generate a weekly schedule through a finite end. Excluded dates disappear from the proposed list.
  2. An ordered review shows the exact resulting dates and count. Invalid, excessive or empty schedules have a correction path. Preview and cancellation create no records.
  3. Repeated proposals, existing matches and a matching show created after preview are identified without duplicating or overwriting a performance. A valid second time on the same day remains possible.
  4. Confirmed dates receive individual show IDs. A failure identifies the affected dates, and a retry or repeated submission cannot recreate successful dates or related records.
  5. Editing a generated show leaves its siblings independent. Existing Add, Copy and CSV import workflows retain their original behavior.

**Canonical refs**: `admin/new.php`, `admin/handlers.php`, `admin/csv.php`, `admin/csv-preview.php`, `lib/event-time.php`, `tests/compat/administration-entry.php`, `tests/compat/csv-import.php`
**UI hint**: yes
**Plans**: 4/4 plans complete

**Wave 1**
- [x] 23-01-PLAN.md — Review individual and weekly dates

**Wave 2**
- [x] 23-02-PLAN.md — Correct individual performances and identify duplicates

**Wave 3**
- [x] 23-03-PLAN.md — Confirm independent shows and recover failures

**Wave 4**
- [x] 23-04-PLAN.md — Verify installed scheduling and release evidence

[Verification](phases/23-multiple-date-scheduling/23-VERIFICATION.md) · [Compatibility report](phases/23-multiple-date-scheduling/23-RESULTS.json) · [Rescheduling handoff](phases/24-rescheduling-and-calendar-continuity/24-HANDOFF.md)

### Phase 24: Rescheduling and Calendar Continuity

**Goal**: Administrators can move selected shows together while visitors and subscribers continue to see the correct dates.
**Depends on**: Phase 23
**Requirements**: MOVE-01, MOVE-02, PUB-07, FEED-09, UPD-08, REL-12
**Success Criteria** (what must be TRUE):
  1. An administrator can preview a move, resolve collisions, cancel or confirm and undo it. Existing IDs, local times, untimed dates and multi-day spans survive both clock changes. Missing or ambiguous local times have an explicit outcome.
  2. Create twelve dates, move three, cancel one other and mark two others sold out. Six intended rows change, six stay intact and unrelated rows remain unchanged. The existing block and shortcode show the result without editing the post.
  3. Refresh the same subscription URLs. Eligible events retain their UIDs, changed calendar content advances its revision, cancellations remain visible and an unchanged refresh introduces no duplicates or extra revisions.
  4. Single-site and network upgrades from a verified 2.7.1 installation pass on both supported WordPress lines, including a failed installation and retry. Existing records, CSV review, mappings, presets, published listings, overrides and calendar identities survive.
  5. Two clean rehearsal builds match. The full compatibility suite covers the prior 129 jobs and new show-management cases with installed ZIP evidence. Keep versioning, release dispatch and deployment approval separate.

**Canonical refs**: `lib/event-time.php`, `lib/calendar-state.php`, `output/ical.php`, `output/gigpress_shows.php`, `tests/compat/hardening-time-calendar.php`, `tests/compat/hardening-calendar-identities.php`, `tests/compat/visitor-filters.cjs`, `tests/compat/updates/browser.cjs`, `tools/release/baseline.json`, `tools/release/matrix.py`, `docs/releasing.md`
**UI hint**: yes
**Plans**: 4/4 plans complete

**Wave 1**
- [x] 24-01-PLAN.md — Review a calendar-day shift from Shows

**Wave 2**
- [x] 24-02-PLAN.md — Confirm linked moves together and protect Undo

**Wave 3**
- [x] 24-03-PLAN.md — Verify six tour changes and existing subscriptions

**Wave 4**
- [x] 24-04-PLAN.md — Qualify the installed ZIP and upgrade paths

[Verification](phases/24-rescheduling-and-calendar-continuity/24-VERIFICATION.md) · [Installed acceptance](phases/24-rescheduling-and-calendar-continuity/24-ZIP-ACCEPTANCE.md) · [Compatibility report](phases/24-rescheduling-and-calendar-continuity/24-RESULTS.json)

## Progress

| Phase | Plans Complete | Status | Completed |
| --- | --- | --- | --- |
| 21. Advanced Show Management | 4/4 | Complete | 2026-12-26 |
| 22. Bulk Editing | 4/4 | Complete | 2026-12-26 |
| 23. Multiple-date Scheduling | 4/4 | Complete | 2026-12-26 |
| 24. Rescheduling and Calendar Continuity | 4/4 | Complete | 2026-12-26 |
