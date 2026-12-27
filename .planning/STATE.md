---
gsd_state_version: "1.0"
milestone: v2.9.0
milestone_name: International Touring and Timezone Support
current_phase: 26
current_phase_name: International Tour Management
status: Ready to discuss Phase 26
stopped_at: Phase 25 complete, ready to discuss Phase 26
last_updated: "2026-12-27T13:04:50Z"
last_activity: 2026-12-27
last_activity_desc: Verified six timezone requirements, four upgrade paths and all 129 compatibility jobs.
state_head: b91b4af2cf6fe8e6eb1f4bf512652f263d6616e9
progress:
  total_phases: 4
  completed_phases: 1
  total_plans: 4
  completed_plans: 4
  percent: 25
---

# Project State

## Project Reference

See [PROJECT.md](PROJECT.md) for validated requirements and decisions.

**Core value** — Site owners can manage show information and reliably publish it on their WordPress sites.

**Current focus** — [Phase 25 passed all five criteria](phases/25-timezone-foundations/25-VERIFICATION.md). The next discussion covers [Phase 26](ROADMAP.md#phase-26-international-tour-management). Six of the [22 requirements](REQUIREMENTS.md) are complete.

## Current Position

Phase: 26 — International Tour Management
Total Phases: 4
Plan: Not started
Progress: [███░░░░░░░] 25%
Status: Ready to discuss Phase 26
Last activity: 2026-12-27 — Verified timezone choices, clock changes, preservation and installed upgrades.

## Accumulated Context

[GigPress 2.8.0](https://github.com/DavidZenz/gigpress/releases/tag/2.8.0) is published and verified. Its ZIP and manifest are [pinned for upgrades](../tools/release/baseline.json). Preserve existing site-time behavior, the 23-column CSV contract, show and calendar identities, public URLs and custom templates. Keep WordPress 7.0+ and PHP 8.3+ support.

The [local rehearsal](phases/25-timezone-foundations/25-ZIP-ACCEPTANCE.md) passed 129 jobs on `11b9ca6`, including single-site and network upgrades on both WordPress lines. PHP 8.6.1 produced two previously observed WordPress 7.0 core deprecations. No open Phase 25 blockers. The tracked version is still 2.8.0. The complete international tour and client checks remain in Phase 28.

## Session Continuity

Last Date: 2026-12-27
Stopped At: Phase 25 complete, ready to discuss Phase 26
Resume File: .planning/phases/25-timezone-foundations/25-HANDOFF.md

Start with `/gsd:discuss-phase 26` and the [handoff](phases/25-timezone-foundations/25-HANDOFF.md). Phase 26 covers scheduling, bulk editing, date moves, Undo and CSV. Phase 27 covers public output and Phase 28 qualifies the package. Keep the existing [release and approval process](../docs/releasing.md).
