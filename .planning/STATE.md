---
gsd_state_version: "1.0"
milestone: v1.0
milestone_name: Security Follow-up
current_phase: 7
current_phase_name: All-Dates Subscription Contract
status: planning
stopped_at: Phase 07 context gathered
last_updated: "2026-10-14T08:19:04.298Z"
last_activity: 2026-10-14
last_activity_desc: Phase 06 complete, transitioned to Phase 7
state_head: 757030b8170c6bb35ea3bf53e4b45a320b3023f4
progress:
  total_phases: 8
  completed_phases: 6
  total_plans: 1
  completed_plans: 1
---

# Project State

## Project Reference

See: .planning/PROJECT.md (updated 2026-10-14)

**Core value:** Site owners can manage show information and reliably publish it on their WordPress sites.
**Current focus:** Phase 7 — All-Dates Subscription Contract

## Current Position

Phase: 7 — All-Dates Subscription Contract
Plan: Not started
Status: Ready to plan
Last activity: 2026-10-14 — Phase 06 complete, transitioned to Phase 7

Progress: [████████░░] 75%

## Performance Metrics

**Velocity:**
- Total plans completed: 24 (previous delivery)
- Average duration: not tracked for the new milestone
- Total execution time: not tracked for the new milestone

**By Phase:**

| Phase | Plans | Total | Avg/Plan |
|-------|-------|-------|----------|
| 01-05 | 23 | historical | - |
| 06-08 | TBD | 0 | - |
| 06 | 1 | - | - |

**Recent Trend:**
- Last 5 plans: previous milestone only
- Trend: No v1.0 data yet

*Updated after each plan completion*
**Per-Plan Metrics:**

| Plan | Duration | Tasks | Files |
|------|----------|-------|-------|
| Phase 06-csv-import-security-revalidation P01 | 2m | 1 tasks | 1 files |

## Accumulated Context

### Decisions

- CSV artist names are escaped only at the Artists-table HTML sink; exact stored values stay unchanged.
- Optional CSV URLs are validated before persistence: blank is valid, accepted absolute HTTP(S) values are preserved, and an invalid value identifies its column.
- The all-dates feed is a new public route and link; `gigpress-ical`, its upcoming filter, and `rss_limit` remain unchanged.
- `ical_all_limit` is independent: blank or zero is unlimited past history; a positive limit selects the most recent N past shows while retaining every ongoing and future show.
- Stable event identity and explicit cancelled status are required; do not claim calendar-client refresh or history-display guarantees.
- [Phase 06-csv-import-security-revalidation]: Use imported outcome artist_id for strict hostile-name storage readback.
- [Phase 06-csv-import-security-revalidation]: Assert blank preservation only for the four locked optional URL columns.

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

Last session: 2026-10-14T08:19:04.274Z
Stopped at: Phase 07 context gathered
Resume file: .planning/phases/07-all-dates-subscription-contract/07-CONTEXT.md
