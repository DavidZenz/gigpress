---
gsd_state_version: "1.0"
milestone: v1.0
milestone_name: Security Follow-up
current_phase: 08
current_phase_name: Archive Selection and Calendar Semantics
status: completed
stopped_at: Phase 08 complete — all phases complete
last_updated: "2026-12-21T10:02:22.578Z"
last_activity: 2026-12-21
last_activity_desc: Phase 08 complete
state_head: d4dfb202fc812c8e11034dc4cf36930c01993cc1
progress:
  total_phases: 8
  completed_phases: 8
  total_plans: 7
  completed_plans: 7
  percent: 100
---

# Project State

## Project Reference

See: .planning/PROJECT.md (updated 2026-12-21)

**Core value:** Site owners can manage show information and reliably publish it on their WordPress sites.
**Current focus:** All eight phases complete. The v1.0 follow-up is ready for milestone review.

## Current Position

Phase: 08 (Archive Selection and Calendar Semantics)
Plan: 3 of 3 complete
Status: All phases complete
Last activity: 2026-12-21 — Phase 08 complete

Progress: [██████████] 100%

## Performance Metrics

**Velocity:**
- Total plans completed: 30 (23 from the previous delivery and 7 from v1.0)
- Average duration: 11.4 minutes
- Total execution time: 80 minutes across 7 plans

**By Phase:**

| Phase | Plans | Total | Avg/Plan |
|-------|-------|-------|----------|
| 01-05 | 23 | historical | - |
| 06 | 1 | 2 min | 2 min |
| 07 | 3 | 38 min | 12.7 min |
| 08 | 3 | 40 min | 13.3 min |

**Recent Trend:**
- Last 5 plans: 13, 12, 9, 9 and 22 minutes.
- Phase 08 completed all three plans and passed all five acceptance criteria.

*Updated after each plan completion*
**Per-Plan Metrics:**

| Plan | Duration | Tasks | Files |
|------|----------|-------|-------|
| Phase 06-csv-import-security-revalidation P01 | 2m | 1 tasks | 1 files |
| Phase 07 P01 | 13m | 2 tasks | 5 files |
| Phase 07 P02 | 13m | 2 tasks | 5 files |
| Phase 07 P03 | 12m | 2 tasks | 3 files |
| Phase 08 P01 | 9 min | 2 tasks | 4 files |
| Phase 08 P02 | 9 min | 2 tasks | 2 files |
| Phase 08 P03 | 22min | 2 tasks | 8 files |

## Accumulated Context

### Decisions

- CSV artist names are escaped only at the Artists-table HTML sink; exact stored values stay unchanged.
- Optional CSV URLs are validated before persistence: blank is valid, accepted absolute HTTP(S) values are preserved, and an invalid value identifies its column.
- The all-dates feed is a new public route and link; `gigpress-ical`, its upcoming filter, and `rss_limit` remain unchanged.
- `ical_all_past_limit` is independent: blank or zero is unlimited past history; a positive limit selects the most recent N past shows while retaining every ongoing and future show.
- Stable event identity and explicit cancelled status are required; do not claim calendar-client refresh or history-display guarantees.
- [Phase 06-csv-import-security-revalidation]: Use imported outcome artist_id for strict hostile-name storage readback.
- [Phase 06-csv-import-security-revalidation]: Assert blank preservation only for the four locked optional URL columns.
- [Phase 07]: Keep gigpress-ical-all as a distinct public route so legacy upcoming selectors and rss_limit remain unchanged.
- [Phase 07]: Derive the all-dates URL and default title at read time; do not persist either value.
- [Phase 07]: Store only a blank all-dates title override; resolve its default from the current WordPress site title at read time.
- [Phase 07]: Render the canonical all-dates URL as a readonly unnamed field, separate from the persisted title override.
- [Phase 07]: Keep the all-dates URL and Copy control available regardless of legacy subscription-link visibility, with selectable manual fallback.
- [Phase 07]: All-dates metadata follows rss_head only and ignores display_subscriptions.
- [Phase 07]: Visible all-dates links require owner-placed shortcode; default footer output remains unchanged.
- [Phase 08]: Use normalized decimal-string comparison against PHP_INT_MAX when validating the all-dates history cap, avoiding float rounding at the integer boundary.
- [Phase 08]: Use an explicit all-dates renderer flag so stable UIDs and cancellation status do not alter the legacy iCalendar caller.

### Pending Todos

None for Phase 08.

### Blockers/Concerns

The [query benchmark](phases/08-archive-selection-and-calendar-semantics/08-QUERY-EVIDENCE.md) passed across 57 page boundaries with zero duplicates. No index change was needed.

[Apple Calendar 16.0](phases/08-archive-selection-and-calendar-semantics/08-UAT.md) displayed the cancellation after refresh. Other clients control their own refresh timing and history.

## Deferred Items

| Category | Item | Status | Deferred At | Milestone |
|----------|------|--------|-------------|-----------|
| Feed scope | Artist-, tour-, and venue-filtered all-dates feeds | Deferred | 2026-10-13 | v2 |
| Client behavior | Calendar-client refresh or historical-display guarantees | Deferred | 2026-10-13 | v2 |

## Session Continuity

Last session: 2026-12-21T10:02:22.578Z
Stopped at: Phase 08 complete — all phases complete
Resume file: None
