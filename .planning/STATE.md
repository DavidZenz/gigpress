---
gsd_state_version: "1.0"
milestone: v2.9.0
milestone_name: International Touring and Timezone Support
current_phase: 28
current_phase_name: Calendar Interoperability and Release Qualification
status: executing
stopped_at: Phase 28 qualification in progress
last_updated: "2026-12-28T08:44:51Z"
last_activity: 2026-12-28
last_activity_desc: The installed tour and reader checks passed on both WordPress lines. Full rehearsal running.
state_head: 4d45d8bfcdecdb1d233a11bdff4eb2580266df48
progress:
  total_phases: 4
  completed_phases: 3
  total_plans: 19
  completed_plans: 18
  percent: 95
---

# Project State

## Project Reference

See [PROJECT.md](PROJECT.md) for validated requirements and decisions.

**Core value** — Site owners can manage show information and reliably publish it on their WordPress sites.

**Current focus** — [Phase 27 passed all five criteria](phases/27-public-listings-and-calendar-accuracy/27-VERIFICATION.md). Eighteen of the [22 requirements](REQUIREMENTS.md) are complete. [Phase 28](ROADMAP.md#phase-28-calendar-interoperability-and-release-qualification) qualifies the international tour, calendar clients and release package.

## Current Position

Phase: 28 (Calendar Interoperability and Release Qualification) — EXECUTING
Total Phases: 4
Plan: 5 of 5
Progress: [█████████░] 95%
Status: Executing Phase 28
Last activity: 2026-12-28 — Installed upgrades and client checks passed. Both builds of the full rehearsal matched.

## Accumulated Context

[GigPress 2.8.0](https://github.com/DavidZenz/gigpress/releases/tag/2.8.0) is published and verified. Its ZIP and manifest are [pinned for upgrades](../tools/release/baseline.json). Keep site-time behavior, the 23-column CSV, show and calendar identities, public URLs and custom templates. Support WordPress 7.0+ and PHP 8.3+.

The [local rehearsal](phases/27-public-listings-and-calendar-accuracy/27-ZIP-ACCEPTANCE.md) passed 129 jobs on `7721422`. Four upgrades from 2.8.0 preserved published schedules and calendar identities. Both installed WordPress lines passed the visitor checks. PHP 8.6.1 reported the two known WordPress 7.0 core deprecations. No open Phase 27 blockers. The tracked plugin version remains 2.8.0.

## Session Continuity

Last Date: 2026-12-28T08:44:51Z
Stopped At: Phase 28 qualification in progress
Resume File: .planning/phases/28-calendar-interoperability-and-release-qualification/28-05-PLAN.md

[Plans 01–04](ROADMAP.md#phase-28-calendar-interoperability-and-release-qualification) passed their focused checks. The [full qualification](phases/28-calendar-interoperability-and-release-qualification/28-05-PLAN.md) is running from `2095b8e`. Recheck all three preceding phase records against the result before closing Phase 28. Keep the existing [release and approval process](../docs/releasing.md).
