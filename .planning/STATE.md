---
gsd_state_version: "1.0"
milestone: v1.0
milestone_name: Security Follow-up
current_phase: 08
current_phase_name: Archive Selection and Calendar Semantics
status: verifying
stopped_at: Completed 08-02-PLAN.md
last_updated: "2026-10-14T13:19:40.101Z"
last_activity: 2026-10-14
last_activity_desc: Phase 08 execution started
state_head: ee6643784701abdfc74db0c7fa2eccecda55415d
progress:
  total_phases: 8
  completed_phases: 7
  total_plans: 7
  completed_plans: 7
---

# Project State

## Project Reference

See: .planning/PROJECT.md (updated 2026-10-14)

**Core value:** Site owners can manage show information and reliably publish it on their WordPress sites.
**Current focus:** Phase 08 — Archive Selection and Calendar Semantics

## Current Position

Phase: 08 (Archive Selection and Calendar Semantics) — EXECUTING
Plan: 3 of 3
Status: Phase complete — ready for verification
Last activity: 2026-10-14 — Phase 08 execution started

Progress: [█████████░] 88%

## Performance Metrics

**Velocity:**
- Total plans completed: 27 (previous delivery)
- Average duration: not tracked for the new milestone
- Total execution time: not tracked for the new milestone

**By Phase:**

| Phase | Plans | Total | Avg/Plan |
|-------|-------|-------|----------|
| 01-05 | 23 | historical | - |
| 06-08 | TBD | 0 | - |
| 06 | 1 | - | - |
| 07 | 3 | - | - |

**Recent Trend:**
- Last 5 plans: previous milestone only
- Trend: No v1.0 data yet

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

None yet.

### Blockers/Concerns

- [Phase 8] Benchmark the final bounded keyset query and inspect its production-shaped query plan before considering an index.
- [Phase 8] A hard-deleted event can remain in a client until that client refreshes; cancellation is the reliable user-visible withdrawal state.

## Deferred Items

| Category | Item | Status | Deferred At | Milestone |
|----------|------|--------|-------------|-----------|
| Feed scope | Artist-, tour-, and venue-filtered all-dates feeds | Deferred | 2026-10-13 | v2 |
| Client behavior | Calendar-client refresh or historical-display guarantees | Deferred | 2026-10-13 | v2 |

## Session Continuity

Last session: 2026-10-14T12:48:11.541Z
Stopped at: Completed 08-02-PLAN.md
Resume file: None
