---
gsd_state_version: "1.0"
milestone: v2.10.0
milestone_name: Show Drafts and Scheduled Announcements
current_phase: 30
current_phase_name: Draft Management and Previews
status: Ready to discuss Phase 30
stopped_at: Phase 29 complete, ready to discuss Phase 30
last_updated: "2026-12-29T16:36:04Z"
last_activity: 2026-12-29
last_activity_desc: Verified seven publication requirements, four upgrade paths and all 129 compatibility jobs.
state_head: b763ed94b45472f6a2636b7e7f2d1a34086451b7
progress:
  total_phases: 4
  completed_phases: 1
  total_plans: 6
  completed_plans: 6
  percent: 25
---

# Project State

## Project Reference

See [PROJECT.md](PROJECT.md) for validated requirements and decisions.

**Core value** — Site owners can manage show information and reliably publish it on their WordPress sites.

**Current focus** — [Phase 29 passed all five criteria](phases/29-publication-controls/29-VERIFICATION.md). The next discussion covers [Phase 30](ROADMAP.md#phase-30-draft-management-and-previews). Seven of the [23 requirements](REQUIREMENTS.md) are complete.

## Current Position

Phase: 30 — Draft Management and Previews
Total Phases: 4
Plan: Not started
Progress: [███░░░░░░░] 25%
Status: Ready to discuss Phase 30
Last activity: 2026-12-29 — Verified private show entry, public visibility, article independence, recovery and installed upgrades.

## Accumulated Context

[GigPress 2.9.0](https://github.com/DavidZenz/gigpress/releases/tag/2.9.0) is published and verified. Its ZIP and manifest are [pinned for upgrades](../tools/release/baseline.json). Preserve existing visibility, local clocks, show and calendar identities, public URLs, 23- and 24-column CSV files and theme overrides. Keep WordPress 7.0+ and PHP 8.3+ support.

The [local rehearsal](phases/29-publication-controls/29-ZIP-ACCEPTANCE.md) passed 129 jobs on `8a3ea49`, including single-site and network upgrades on both WordPress lines. PHP 8.6.1 produced two previously observed WordPress 7.0 core deprecations. No open Phase 29 blockers. The tracked plugin remains at 2.9.0.

## Session Continuity

Last Date: 2026-12-29T16:36:04Z
Stopped At: Phase 29 complete, ready to discuss Phase 30
Resume File: .planning/phases/29-publication-controls/29-HANDOFF.md

Start with `/gsd:discuss-phase 30` and the [handoff](phases/29-publication-controls/29-HANDOFF.md). Phase 30 covers private review, filtering, copying, imports and reviewed publication. Phase 31 adds scheduling, and Phase 32 qualifies the package. Keep the existing [release and approval process](../docs/releasing.md).
