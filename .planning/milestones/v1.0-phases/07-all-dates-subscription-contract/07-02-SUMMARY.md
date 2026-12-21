---
phase: 07-all-dates-subscription-contract
plan: "02"
subsystem: admin
tags: [wordpress, settings-api, accessibility, clipboard]

requires:
  - phase: 07-01
    provides: "Canonical all-dates URL and effective calendar-title helpers"
provides:
  - "Blank ical_all_title sentinel with a site-title-derived default and validated Settings API override"
  - "Accessible all-dates URL and Copy controls that remain available regardless of legacy link visibility"
affects: [07-03, all-dates-feed, admin-settings]

actuals:
  tokens: 6418
  tasks: 2
  commits: 4
plan_head_before: aa3ddd0593a3d1421377d2e3f059dcc08a02680e
plan_head_after: 6bd08fdee9bb7e7accad2c98dfc52d0c723dd736

tech-stack:
  added: []
  patterns: [blank-sentinel-settings, selectable-derived-url, clipboard-progressive-enhancement]

key-files:
  created: []
  modified:
    - admin/db.php
    - gigpress.php
    - admin/settings.php
    - scripts/gigpress-admin.js
    - tests/compat/administration-settings.php

key-decisions:
  - "Store only a blank all-dates title override; derive the default from the current WordPress site title at read time."
  - "Render the canonical all-dates URL as a readonly unnamed field, separate from the persisted title override."
  - "Keep the URL and Copy control visible when legacy subscription links are hidden, and retain a selectable manual-copy path."

patterns-established:
  - "New settings reuse the registered Settings API sanitizer and preserve unknown and falsey option values."
  - "Clipboard enhancement is scoped to stable DOM IDs, reports through textContent, and degrades to field selection."

requirements-completed: [CAL-01]
coverage:
  - id: D1
    description: "The all-dates calendar title follows site-title changes while blank, preserves a custom override, and rejects invalid saves without changing the legacy feed title."
    requirement: CAL-01
    verification:
      - kind: integration
        ref: "tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections"
        status: pass
    human_judgment: false
  - id: D2
    description: "Feeds settings always show the canonical selectable URL, separate title field, accessible Copy/status controls, and manual-copy guidance without persisting the derived URL or default title."
    requirement: CAL-01
    verification:
      - kind: integration
        ref: "tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections"
        status: pass
      - kind: unit
        ref: "node --check scripts/gigpress-admin.js"
        status: pass
    human_judgment: false
  - id: D3
    description: "The Copy button succeeds where clipboard access is allowed and preserves URL selection with clear text feedback when automatic copying is unavailable or rejected."
    requirement: CAL-01
    verification: []
    human_judgment: true
    rationale: "Clipboard permission, keyboard focus, and browser fallback behavior require the planned end-of-phase interactive browser check."

duration: 13m
completed: 2026-10-14
status: complete
---

# Phase 7 Plan 02: All-Dates Admin Settings Summary

**GigPress settings now provide a dynamic all-dates calendar title and an always-selectable canonical URL with clipboard fallback.**

## Performance

- **Duration:** 13 minutes
- **Started:** 2026-10-14T09:06:35Z
- **Completed:** 2026-10-14T09:19:05Z
- **Tasks:** 2
- **Files modified:** 5

## Accomplishments

- Added a blank `ical_all_title` option default so missing and blank values track the current WordPress site title followed by “All dates.”
- Routed custom all-dates titles through the existing Settings API sanitizer; invalid non-scalar and NUL-bearing submissions retain the previous value with a settings error.
- Added an always-visible, readonly canonical URL field and keyboard-operable Copy button with status feedback and a manual-selection fallback.
- Added regression checks for dynamic/custom title lifecycle, legacy `rss_title` independence, option preservation, URL persistence, hostile title escaping, and both `display_subscriptions` states.

## Task Commits

1. **Task 1 RED:** `72bf3f5` — failing title lifecycle coverage.
2. **Task 1 GREEN:** `8947683` — dynamic all-dates calendar title.
3. **Task 2 RED:** `c7d8d1f` — failing all-dates admin controls coverage.
4. **Task 2 GREEN:** `6bd08fd` — URL and Copy controls.

**Plan metadata:** Recorded separately after the summary and state updates.

## Files Created/Modified

- `admin/db.php` — adds the blank all-dates title default.
- `gigpress.php` — safely resolves the dynamic title and accepts the override through the existing sanitizer; localizes Copy feedback.
- `admin/settings.php` — adds the title control and labelled readonly URL row.
- `scripts/gigpress-admin.js` — adds guarded Clipboard API, compatibility-copy, and manual-copy feedback.
- `tests/compat/administration-settings.php` — exercises the settings lifecycle and admin control contract.

## Decisions Made

- The effective title is computed at read time. A blank setting continues to follow changes to the WordPress site title.
- The feed URL is rendered from the existing helper, has no submitted option name, and remains available independently of the visitor-facing subscription checkbox.
- Clipboard copying is an enhancement; the URL field and manual guidance remain usable without JavaScript or clipboard permission.

## TDD Gate Compliance

- Task 07-02-01 RED evidence was validated as `RED_EVIDENCE_OK` for `administration-workflows.settings-sections`; GREEN passed before implementation was committed.
- Task 07-02-02 RED evidence was validated as `RED_EVIDENCE_OK` for `administration-workflows.settings-sections`; GREEN passed before implementation was committed.
- Both RED commits preceded their corresponding GREEN commits. No TDD gate violations were found.

## Verification

- `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections` — PASS, 209 assertions, 0 warnings, 0 plugin errors.
- `rtk proxy node --check scripts/gigpress-admin.js` — PASS.
- `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract` — PASS, 10 checks, 0 plugin errors.
- The planned interactive browser check for keyboard activation, clipboard success/rejection, and retained selection remains for end-of-phase verification.

## Deviations from Plan

None. The default sandbox could not access OrbStack’s Docker socket; the authorized local test runs were completed with escalated socket access. No dependency was installed and no remote push was performed.

## Issues Encountered

- Direct writes to `.git` were unavailable in the sandbox. The plan-head ledger was kept in `/private/tmp` and all task commits were created on the authorized local feature branch.

## User Setup Required

None.

## Next Phase Readiness

Plan 07-03 can add discovery metadata and the owner-placed shortcode using the same URL/title helpers. The final browser check for the Copy interaction remains pending for end-of-phase acceptance.

---
*Phase: 07-all-dates-subscription-contract*
*Completed: 2026-10-14*

## Self-Check: PASSED

The summary file exists and all four TDD task commits are present in the repository history.
