---
gsd_state_version: "1.0"
milestone: v2.9.0
milestone_name: International Touring and Timezone Support
current_phase: 28
current_phase_name: Calendar Interoperability and Release Qualification
status: completed
stopped_at: Phase 28 complete — all phases complete
last_updated: "2026-12-28T09:25:00Z"
last_activity: 2026-12-28
last_activity_desc: All four phases verified and ready for milestone audit
state_head: 1fdf0e2c268437b482cf64614d428968b1df5380
progress:
  total_phases: 4
  completed_phases: 4
  total_plans: 19
  completed_plans: 19
  percent: 100
---

# Project State

## Project Reference

See [PROJECT.md](PROJECT.md) for validated requirements and decisions.

**Core value** — Site owners can manage show information and reliably publish it on their WordPress sites.

**Current focus** — [Phase 28 passed all four criteria](phases/28-calendar-interoperability-and-release-qualification/28-VERIFICATION.md). All [22 requirements](REQUIREMENTS.md) and 19 plans have passed their phase checks. The milestone is ready for its separate audit.

## Current Position

Phase: 28 (Calendar Interoperability and Release Qualification) — COMPLETE
Total Phases: 4
Plan: 5 of 5 complete
Progress: [██████████] 100%
Status: All phases complete
Last activity: 2026-12-28 — Phase 28 complete

## Accumulated Context

[GigPress 2.8.0](https://github.com/DavidZenz/gigpress/releases/tag/2.8.0) is published and verified. Its ZIP and manifest are [pinned for upgrades](../tools/release/baseline.json). Keep site-time behavior, the 23-column CSV, show and calendar identities, public URLs and custom templates. Support WordPress 7.0+ and PHP 8.3+.

The [local rehearsal](phases/28-calendar-interoperability-and-release-qualification/28-ZIP-ACCEPTANCE.md) passed all 129 jobs on `2095b8e`. Four upgrades from the pinned 2.8.0 installation preserved existing schedules and calendar identities. The [two clients](phases/28-calendar-interoperability-and-release-qualification/28-CLIENTS.md) agreed on 176 refreshes without duplicates. Phases 25–27 were reverified on the same package. PHP 8.6.1 reported the two known WordPress 7.0 core deprecations. The plugin version remains 2.8.0.

## Session Continuity

Last Date: 2026-12-28T09:25:00Z
Stopped At: Phase 28 complete — all phases complete
Resume File: .planning/phases/28-calendar-interoperability-and-release-qualification/28-HANDOFF.md

Run the [v2.9.0 milestone audit](phases/28-calendar-interoperability-and-release-qualification/28-HANDOFF.md) next. The [release workflow](../docs/releasing.md) and protected deployment are separate actions.
