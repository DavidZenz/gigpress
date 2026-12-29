---
gsd_state_version: "1.0"
milestone: v2.10.0
milestone_name: Show Drafts and Scheduled Announcements
current_phase: 29
current_phase_name: Publication Controls
status: executing
stopped_at: Completed 29-02
last_updated: "2026-12-29T14:11:58.390Z"
last_activity: 2026-12-29
last_activity_desc: Enforce one public selection rule before counting and limiting.
state_head: e3956c75172c509a71acc9eca7ba875961b120df
progress:
  total_phases: 4
  completed_phases: 0
  total_plans: 6
  completed_plans: 2
  percent: 33
---

# Project State

## Project Reference

See [PROJECT.md](PROJECT.md) for validated requirements and decisions.

**Core value** — Site owners can manage show information and reliably publish it on their WordPress sites.

**Current focus** — Phase 29 opens the [four-phase roadmap](ROADMAP.md). The [milestone research](research/SUMMARY.md) covers Phases 29–32 and informs the [23 requirements](REQUIREMENTS.md).

## Current Position

Phase: 29 (Publication Controls) — EXECUTING
Total Phases: 4
Plan: 2 of 6 complete
Progress: 33%
Status: Executing Phase 29
Last activity: 2026-12-29 — Enforce one public selection rule before counting and limiting.

## Accumulated Context

[GigPress 2.9.0](https://github.com/DavidZenz/gigpress/releases/tag/2.9.0) is published and verified. Its ZIP and manifest are [pinned for upgrades](../tools/release/baseline.json). Preserve existing visibility, local clocks, show and calendar identities, public URLs, 23- and 24-column CSV files and theme overrides. Keep WordPress 7.0+ and PHP 8.3+ support.

The [previous audit](milestones/v2.9.0-MILESTONE-AUDIT.md) left no open gaps. No matching pending todos. Two [baseline scenarios](phases/29-publication-controls/29-BASELINE.json) agreed across all eight WordPress and PHP combinations. A linked draft or future article leaves the show public today. Full qualification of the new package remains in Phase 32.

## Session Continuity

Last Date: 2026-12-29T14:07:52.086Z
Stopped At: Completed 29-02
Resume File: .planning/phases/29-publication-controls/29-02-SUMMARY.md

The organizer approved the [four choices](phases/29-publication-controls/29-BASELINE.md#decisions-after-the-baseline) before planning Phase 29. Cover save defaults, authority, changes after publication and linked posts. Phase 30 handles private review and imports, Phase 31 adds scheduling, and Phase 32 qualifies the package. Keep the existing [release and approval process](../docs/releasing.md).
