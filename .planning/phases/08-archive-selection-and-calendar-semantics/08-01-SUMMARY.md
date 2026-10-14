---
phase: 08-archive-selection-and-calendar-semantics
plan: "01"
subsystem: settings
tags: [wordpress, settings-api, validation, icalendar]
requires: []
provides:
  - Independent blank-default past-history cap for the all-dates feed
  - Accessible Feeds setting with fail-closed Settings API validation
affects: [08-03, CAL-02, public-feeds]
actuals:
  tokens: 3632
  tasks: 2
  commits: 4
tech-stack:
  added: []
  patterns: [blank-sentinel option defaults, Settings API validation, decimal-string integer bounds]
key-files:
  created: [.planning/phases/08-archive-selection-and-calendar-semantics/08-01-SUMMARY.md]
  modified: [admin/db.php, admin/settings.php, gigpress.php, tests/compat/administration-settings.php]
key-decisions:
  - "Keep the all-dates history cap independent from rss_limit; blank and zero both mean unlimited."
  - "Compare oversized decimal input with PHP_INT_MAX as normalized strings so float rounding cannot admit an out-of-range cap."
requirements-completed: [CAL-02]
coverage:
  - id: D1
    description: "The Feeds section exposes a blank-default all-dates past cap after the all-dates title and URL, with the locked accessible label and helper text."
    requirement: CAL-02
    verification:
      - kind: integration
        ref: "rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections"
        status: pass
    human_judgment: false
  - id: D2
    description: "Blank, zero, and bounded unsigned integers persist; malformed and oversized submissions preserve the full stored option and report one cap-specific error without changing rss_limit."
    requirement: CAL-02
    verification:
      - kind: integration
        ref: "rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections"
        status: pass
    human_judgment: false
duration: 9min
completed: 2026-10-14
status: complete
---

# Phase 08 Plan 01: Independent Past-History Cap Summary

**The all-dates calendar now has a separate blank-default past-history cap setting with strict validation that leaves the legacy `rss_limit` unchanged.**

## Performance

- **Duration:** 9 min
- **Started:** 2026-10-14T12:28:19Z
- **Completed:** 2026-10-14T12:37:33Z
- **Tasks:** 2
- **Files modified:** 4

## Accomplishments

- Added `ical_all_past_limit` as a blank-default option, which merges safely for existing installations without a migration.
- Added the accessible `Past shows to include` number control to Feeds, directly after the all-dates title and URL, with the exact unlimited-history helper text.
- Validated blank, zero, and bounded unsigned integers through the existing Settings API; malformed values preserve the complete prior option and produce one cap-specific error.
- Kept the new setting independent from `rss_limit`, including its defaults, saved value, and validation path.

## TDD Gate Compliance

- **Task 08-01-01 RED:** `fb61c3d` added the failing default, control, ordering, and valid-save coverage. The probe failed on the missing option/control and save/reload assertions.
- **Task 08-01-01 GREEN:** `372c9a8` implemented the setting and Feeds control. The focused `settings-sections` case passed 250 assertions.
- **Task 08-01-02 RED:** `85d9697` added malformed and out-of-range input coverage. The probe exposed that converting `PHP_INT_MAX + 1` through a float rounded it down to `PHP_INT_MAX`.
- **Task 08-01-02 GREEN:** `994c0d8` compares normalized decimal strings at the integer boundary and rejects oversized input. The focused case passed 270 assertions with zero warnings, fatals, or plugin errors.

## Task Commits

1. **Task 1 RED:** `fb61c3d` — add failing coverage for all-dates past-history settings.
2. **Task 1 GREEN:** `372c9a8` — add independent all-dates past-history setting.
3. **Task 2 RED:** `85d9697` — cover malformed and oversized past caps.
4. **Task 2 GREEN:** `994c0d8` — reject malformed and oversized past caps.

## Files Created/Modified

- `admin/db.php` — migration-safe blank default for the new option.
- `admin/settings.php` — accessible cap control in the Feeds section.
- `gigpress.php` — allowlisting and strict settings sanitization, including the `PHP_INT_MAX` boundary.
- `tests/compat/administration-settings.php` — default, UI, valid-save, invalid-save, preservation, and error assertions.

## Decisions Made

- The cap remains independent from `rss_limit`; blank and zero both mean unlimited past history.
- Oversized numeric text is compared as normalized decimal strings to avoid float precision loss at the platform integer limit.

## Deviations from Plan

None. The integer-boundary comparison fix was required by the planned `PHP_INT_MAX + 1` rejection case.

## Issues Encountered

- The first malformed-value test run showed that a float comparison treated `PHP_INT_MAX + 1` as the maximum integer. String-based bounds checking fixed the failure, and the full focused case then passed.
- OrbStack's Docker socket required an escalated local test invocation; both focused runs completed successfully.

## Verification

- `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections` — passed 250 assertions after Task 1.
- The same focused command — passed 270 assertions after Task 2, with zero warnings, fatals, and plugin errors.
- `git diff --check` — passed before task commits.

## User Setup Required

None - no external service configuration required.

## Next Phase Readiness

The option and administrator settings contract are ready for Plan 08-03 to consume in the all-dates feed selector. CAL-02 remains shared with Plan 08-03, so the requirement stays open until that plan is complete.

## Self-Check: PASSED

- Summary file created at the required phase path.
- All four task commits are present in the current history.
- Both focused integration runs passed.

---
*Phase: 08-archive-selection-and-calendar-semantics*
*Completed: 2026-10-14*
