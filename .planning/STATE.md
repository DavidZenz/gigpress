---
gsd_state_version: "1.0"
milestone: v2.9.0
milestone_name: International Touring and Timezone Support
current_phase: 28
current_phase_name: Calendar Interoperability and Release Qualification
status: executing
stopped_at: Phase 28 context gathered
last_updated: "2026-12-28T08:10:36.533Z"
last_activity: 2026-12-28
last_activity_desc: Phase 28 execution started
state_head: e1faf256fed70fc5c8020ebe9602823e8915c836
progress:
  total_phases: 4
  completed_phases: 3
  total_plans: 19
  completed_plans: 14
  percent: 74
---

# Project State

## Project Reference

See [PROJECT.md](PROJECT.md) for validated requirements and decisions.

**Core value** — Site owners can manage show information and reliably publish it on their WordPress sites.

**Current focus** — [Phase 27 passed all five criteria](phases/27-public-listings-and-calendar-accuracy/27-VERIFICATION.md). Eighteen of the [22 requirements](REQUIREMENTS.md) are complete. [Phase 28](ROADMAP.md#phase-28-calendar-interoperability-and-release-qualification) qualifies the international tour, calendar clients and release package.

## Current Position

Phase: 28 (Calendar Interoperability and Release Qualification) — EXECUTING
Total Phases: 4
Plan: 1 of 5
Progress: [███████░░░] 74%
Status: Executing Phase 28
Last activity: 2026-12-28 — Phase 28 execution started

## Accumulated Context

[GigPress 2.8.0](https://github.com/DavidZenz/gigpress/releases/tag/2.8.0) is published and verified. Its ZIP and manifest are [pinned for upgrades](../tools/release/baseline.json). Keep site-time behavior, the 23-column CSV, show and calendar identities, public URLs and custom templates. Support WordPress 7.0+ and PHP 8.3+.

The [local rehearsal](phases/27-public-listings-and-calendar-accuracy/27-ZIP-ACCEPTANCE.md) passed 129 jobs on `7721422`. Four upgrades from 2.8.0 preserved published schedules and calendar identities. Both installed WordPress lines passed the visitor checks. PHP 8.6.1 reported the two known WordPress 7.0 core deprecations. No open Phase 27 blockers. The tracked plugin version remains 2.8.0.

## Session Continuity

Last Date: 2026-12-28T08:00:51.187Z
Stopped At: Phase 28 context gathered
Resume File: .planning/phases/28-calendar-interoperability-and-release-qualification/28-CONTEXT.md

Start with [plan 01](phases/28-calendar-interoperability-and-release-qualification/28-01-PLAN.md) and the [approved decisions](phases/28-calendar-interoperability-and-release-qualification/28-CONTEXT.md). Phase 28 follows the same tour through its whole lifecycle and compares two subscriber timezones in two calendar clients. Repeat upgrades and package checks on the final source. Keep the existing [release and approval process](../docs/releasing.md).
