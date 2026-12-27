---
gsd_state_version: "1.0"
milestone: v2.9.0
milestone_name: International Touring and Timezone Support
current_phase: 27
current_phase_name: Public Listings and Calendar Accuracy
status: Ready to discuss Phase 27
stopped_at: Phase 27 context gathered
last_updated: "2026-12-27T18:11:22.232Z"
last_activity: 2026-12-27
last_activity_desc: Verified mixed-zone tour workflows, guarded Undo and CSV transfer.
state_head: 60b887eb3a979dc358e3dc6c998094896fcf472e
progress:
  total_phases: 4
  completed_phases: 2
  total_plans: 9
  completed_plans: 9
  percent: 50
---

# Project State

## Project Reference

See [PROJECT.md](PROJECT.md) for validated requirements and decisions.

**Core value** — Site owners can manage show information and reliably publish it on their WordPress sites.

**Current focus** — [Phase 26 passed all five criteria](phases/26-international-tour-management/26-VERIFICATION.md). Twelve of the [22 requirements](REQUIREMENTS.md) are complete. [Phase 27](ROADMAP.md#phase-27-public-listings-and-calendar-accuracy) covers the visitor experience.

## Current Position

Phase: 27 — Public Listings and Calendar Accuracy
Total Phases: 4
Plan: Not yet planned
Progress: [█████░░░░░] 50%
Status: Ready to discuss Phase 27
Last activity: 2026-12-27 — Verified mixed-zone scheduling, bulk edits, date moves, Undo and CSV.

## Accumulated Context

[GigPress 2.8.0](https://github.com/DavidZenz/gigpress/releases/tag/2.8.0) is published and verified. Its ZIP and manifest are [pinned for upgrades](../tools/release/baseline.json). Keep the existing site-time behavior, 23-column CSV, show and calendar identities, public URLs and custom templates. Support WordPress 7.0+ and PHP 8.3+.

The [local rehearsal](phases/26-international-tour-management/26-ZIP-ACCEPTANCE.md) passed 129 jobs on `03944da`. Four single-site and network upgrades retained data. The two spreadsheet formats preserved their values. PHP 8.6.1 reported the same two known WordPress 7.0 core deprecations. No open Phase 26 blockers. The tracked plugin version remains 2.8.0.

## Session Continuity

Last Date: 2026-12-27T18:11:22.168Z
Stopped At: Phase 27 context gathered
Resume File: .planning/phases/27-public-listings-and-calendar-accuracy/27-CONTEXT.md

Start with `/gsd:discuss-phase 27` and the [handoff](phases/26-international-tour-management/26-HANDOFF.md). Phase 27 covers public output and calendar accuracy. Phase 28 qualifies the full tour, calendar clients and release package. Keep the existing [release and approval process](../docs/releasing.md).
