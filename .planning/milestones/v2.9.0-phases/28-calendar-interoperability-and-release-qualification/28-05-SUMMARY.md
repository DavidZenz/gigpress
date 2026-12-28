---
phase: 28-calendar-interoperability-and-release-qualification
plan: "05"
subsystem: verification
tags: [wordpress, subscription, calendar, qualification]
provides: ["Qualify the final rehearsal and preserve the audit record"]
key-files:
  modified: [.planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-ZIP-ACCEPTANCE.md, .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-RESULTS.json, .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-MANIFEST.json, .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-CLIENTS.md, .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-HANDOFF.md, .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-CLIENTS.json, .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-MEASUREMENTS.json, .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-TRANSITIONS.json, .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-REVIEW.md, .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-SECURITY.md, .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-VALIDATION.md]
requirements-completed: [TOUR-01, ICAL-02, UPD-09, REL-13]
completed: 2026-12-28
---

# Phase 28 plan 05 · Qualify the final rehearsal and preserve the audit record

### Work completed

The detached rehearsal used `2095b8e3c867ed2a54b7d909d0e47235fbd9ecdb`. Two builds produced the same 143-file ZIP and [manifest](28-MANIFEST.json). All [129 jobs](28-RESULTS.json) passed, with no missing, duplicated or failed jobs. The four installed upgrades from the pinned 2.8.0 retained their original schedules and subscription events. The 23-column, mapped and 24-column spreadsheet exercises and the 5,000-row import passed.

- `6df38dc` records fresh measurements from the Phase 25–27 timezone scripts against the extracted ZIP on PHP 8.3–8.6.
- `62b6fe5` preserves the exact report and manifest, the checked client observations and the separate measurements. `770d40c` documents [installed acceptance](28-ZIP-ACCEPTANCE.md) and [reader behavior](28-CLIENTS.md).
- `ca86b9d` rechecked all three preceding phase verifications. `e7d0c79` maps the ten tasks to evidence and prepares the [milestone handoff](28-HANDOFF.md).

### Checks and limits

A separate package verification matched every digest, the committed source and all 129 job identities. The [replay command](../../../../tests/compat/calendar/verify.py) passed on both the generated reports and the retained [reader evidence](28-CLIENTS.json). Both clients agreed on 176 refreshes and 2,112 displayed events. The independent four-feed check passed another 128 refreshes with 16 fresh profiles.

Two known WordPress 7.0 core deprecations under PHP 8.6.1 remain visible in the results. No test threshold or exception was changed to accommodate them. The scoped worktree, synthetic profiles, rehearsal outputs and two local client image tags were removed. No GigPress test container, network or volume remained. Version, release and approval steps stay separate.

## Deviations from plan

Extra measurements include the independent earlier timezone sweeps, archive and paging counters, and the original four-feed client check. These files contain no raw UIDs, private addresses or client state.

## Self-Check: PASSED
