---
gsd_state_version: "1.0"
milestone: v2.10.0
milestone_name: Show Drafts and Scheduled Announcements
current_phase: 31
current_phase_name: Scheduled Announcements
status: Ready to discuss Phase 31
stopped_at: Phase 30 complete, ready to discuss Phase 31
last_updated: "2026-12-29T21:55:03Z"
last_activity: 2026-12-29
last_activity_desc: Verified six draft management requirements, publication regressions and all 129 compatibility jobs.
state_head: 1134addca690ad89e496ee11d153d002aded45c6
progress:
  total_phases: 4
  completed_phases: 2
  total_plans: 12
  completed_plans: 12
  percent: 50
---

# Project State

## Project Reference

See [PROJECT.md](PROJECT.md) for validated requirements and decisions.

**Core value** — Site owners can manage show information and reliably publish it on their WordPress sites.

**Current focus** — [Phase 30 passed all five criteria](phases/30-draft-management-and-previews/30-VERIFICATION.md). The next discussion covers [Phase 31](ROADMAP.md#phase-31-scheduled-announcements). Thirteen of the [23 requirements](REQUIREMENTS.md) are complete.

## Current Position

Phase: 31 — Scheduled Announcements
Total Phases: 4
Plan: Not started
Progress: [█████░░░░░] 50%
Status: Ready to discuss Phase 31
Last activity: 2026-12-29 — Verified private copies, previews, reviewed publication, CSV intent and upgrade recovery.

## Accumulated Context

[GigPress 2.9.0](https://github.com/DavidZenz/gigpress/releases/tag/2.9.0) is published and verified. Its ZIP and manifest are [pinned for upgrades](../tools/release/baseline.json). Preserve existing visibility, local clocks, show and calendar identities, public URLs, 23- and 24-column CSV files and theme overrides. Keep WordPress 7.0+ and PHP 8.3+ support.

The [local rehearsal](phases/30-draft-management-and-previews/30-ZIP-ACCEPTANCE.md) passed all 129 jobs on `3cc3537`, including four upgraded sites, both WordPress lines and the two spreadsheet formats. [Phase 29 verification](phases/29-publication-controls/29-VERIFICATION.md) is current on the same implementation. PHP 8.6.1 reported two known WordPress 7.0 core deprecations. No open Phase 30 blockers. The tracked plugin remains at 2.9.0.

## Session Continuity

Last Date: 2026-12-29T21:55:03Z
Stopped At: Phase 30 complete, ready to discuss Phase 31
Resume File: .planning/phases/30-draft-management-and-previews/30-HANDOFF.md

Start with `/gsd:discuss-phase 31` and the [handoff](phases/30-draft-management-and-previews/30-HANDOFF.md). Phase 31 covers scheduled announcements, including ambiguous local times, changes and cancellation. Phase 32 qualifies the complete milestone. Keep the existing [release and approval process](../docs/releasing.md).
