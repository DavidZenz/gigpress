---
gsd_state_version: "1.0"
milestone: v2.9.0
milestone_name: International Touring and Timezone Support
current_phase: 25
current_phase_name: Timezone Foundations
status: Discussing Phase 25
stopped_at: Phase 25 discussion opened after milestone research and baseline checks
last_updated: "2026-12-27T07:33:48Z"
last_activity: 2026-12-27
last_activity_desc: Defined the 2.9.0 roadmap and measured timezone behavior on the installed 2.8.0 ZIP.
state_head: 1d7bb566cf6f2a5035147450fc16698df453c976
progress:
  total_phases: 4
  completed_phases: 0
  total_plans: 0
  completed_plans: 0
  percent: 0
---

# Project State

## Project Reference

See [PROJECT.md](PROJECT.md) for validated requirements and decisions.

**Core value** — Site owners can manage show information and reliably publish it on their WordPress sites.

**Current focus** — Phase 25 opens the [four-phase roadmap](ROADMAP.md). The [milestone research](research/SUMMARY.md) covers Phases 25–28 and informs the [22 requirements](REQUIREMENTS.md).

## Current Position

Phase: 25 (Timezone Foundations)
Total Phases: 4
Plan: None yet
Progress: 0%
Status: Discussing Phase 25
Last activity: 2026-12-27 — Measured the [published plugin's timezone behavior](phases/25-timezone-foundations/25-BASELINE.md) on eight disposable sites.

## Accumulated Context

[GigPress 2.8.0](https://github.com/DavidZenz/gigpress/releases/tag/2.8.0) is published and verified. Its ZIP and manifest are [pinned for upgrades](../tools/release/baseline.json). Preserve existing site-time behavior, the 23-column CSV contract, show and calendar identities, public URLs and custom templates. Keep WordPress 7.0+ and PHP 8.3+ support.

The [previous audit](milestones/v2.8.0-MILESTONE-AUDIT.md) left no open gaps. No pending todos or technical blockers. All eight [baseline observations](phases/25-timezone-foundations/25-BASELINE.json) agreed. Two WordPress core deprecations occurred on 7.0.9 with PHP 8.6.1. Full verification of the new package remains in Phase 28.

## Session Continuity

Last Date: 2026-12-27
Stopped At: Phase 25 discussion opened after milestone research and baseline checks
Resume File: .planning/phases/25-timezone-foundations/25-BASELINE.md

Discuss the [four open choices](phases/25-timezone-foundations/25-BASELINE.md#four-open-decisions) before planning Phase 25. Cover venue defaults, saved show choices, timezone edits and clock changes. Phase 26 handles tour management and CSV, Phase 27 handles public output, and Phase 28 qualifies the package. Keep the existing [release and approval process](../docs/releasing.md).
