---
phase: 08-archive-selection-and-calendar-semantics
plan: "02"
subsystem: api
tags: [wordpress, icalendar, rfc5545, public-feed]
requires:
  - phase: 07-all-dates-subscription-contract
    provides: Separate public all-dates route and shared iCalendar renderer
provides:
  - Stable all-dates event UID based on show ID and canonical public host
  - Native cancellation status for all-dates events without changing ordinary event fields
affects: [08-03, CAL-03, public-feeds]
actuals:
  tokens: 3047
  tasks: 2
  commits: 3
tech-stack:
  added: []
  patterns: [route-specific calendar renderer semantics, stable host-scoped event UID, native cancellation status]
key-files:
  created: [.planning/phases/08-archive-selection-and-calendar-semantics/08-02-SUMMARY.md]
  modified: [output/ical.php, tests/compat/public-feeds.php]
key-decisions:
  - "Use show ID plus the lowercased public host for all-dates event identity; do not include date, editable text, or administrator email."
  - "Enable stable identity and cancellation status only through an explicit all-dates renderer flag, preserving the legacy caller's defaults."
  - "Emit STATUS:CANCELLED only for exact stored status cancelled while keeping METHOD:PUBLISH and the original event fields."
requirements-completed: [CAL-03]
coverage:
  - id: D1
    description: "All-dates events use a stable public-host UID and receive native cancellation status while retaining their ordinary fields under METHOD:PUBLISH."
    requirement: CAL-03
    verification:
      - kind: integration
        ref: "rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract"
        status: pass
    human_judgment: false
  - id: D2
    description: "All-dates UIDs remain stable across show details, permalink settings, sold-out/cancelled changes, and cancellation reversal; deleted shows stay absent and legacy iCalendar semantics remain unchanged."
    requirement: CAL-03
    verification:
      - kind: integration
        ref: "rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract"
        status: pass
      - kind: integration
        ref: "rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-contract"
        status: pass
    human_judgment: false
duration: 9min
completed: 2026-10-14
status: complete
---

# Phase 08 Plan 02: Stable Calendar Identity and Cancellation Summary

**The all-dates feed now names each show by an immutable host-scoped UID and marks cancelled events with RFC 5545 status while preserving their existing details.**

## Performance

- **Duration:** 9 min
- **Started:** 2026-10-14T12:39:17Z
- **Completed:** 2026-10-14T12:47:28Z
- **Tasks:** 2
- **Files modified:** 2

## Accomplishments

- Added `gigpress_ical_all_uid()` using the immutable show ID and lowercased public host, excluding editable show data and administrator email.
- Added an explicit route-specific renderer flag. The all-dates route enables stable UID and cancellation behavior; the legacy route retains the existing serializer defaults.
- Added `STATUS:CANCELLED` only when the stored status is exactly `cancelled`, retaining `METHOD:PUBLISH`, title, description, location, URL, and schedule.
- Verified UID stability through date, time, title, notes, price, venue/location, external URL, permalink setting, sold-out, cancellation, and cancellation reversal changes.
- Locked legacy cancellation behavior: its UID format remains unchanged and it does not gain the new status property. Deleted shows remain absent.

## TDD Gate Compliance

- **Task 08-02-01 RED:** `eb4ae22` added the named all-dates identity and cancellation assertions. The case failed only the new UID and cancellation expectations; existing membership and serialization assertions passed. The persisted TAP evidence at `/private/tmp/gigpress-phase08-02-01-red.json` returned `RED_EVIDENCE_OK`.
- **Task 08-02-01 GREEN:** `821ea73` added the route-specific UID and status behavior. The focused all-dates case passed.
- **Task 08-02-02:** `9536801` added regression assertions for permalink-setting changes and the legacy cancellation boundary. This task only added coverage for the already implemented behavior; both focused feed cases passed.

## Task Commits

1. **Task 1 RED:** `eb4ae22` — add failing all-dates identity and cancellation coverage.
2. **Task 1 GREEN:** `821ea73` — add stable all-dates event identity and cancellation.
3. **Task 2 regression:** `9536801` — lock permalink and legacy cancellation boundaries.

## Files Created/Modified

- `output/ical.php` — stable all-dates UID helper and conditional native cancellation serialization.
- `tests/compat/public-feeds.php` — identity, cancellation, edit/status matrix, permalink, and legacy isolation assertions.

## Decisions Made

- The all-dates UID is `show-{id}@{lowercase public host}` and omits date, editable event details, and administrator email.
- Stable identity and `STATUS:CANCELLED` are enabled explicitly by the all-dates route; the legacy renderer's default remains unchanged.
- Cancellation changes only the native status property. It does not rewrite the event title or details and leaves the calendar envelope as METHOD:PUBLISH.

## Deviations from Plan

None. The task 2 additions are regression-only assertions for the already implemented behavior.

## Issues Encountered

- The initial status-count assertion counted all events in the feed, including an existing cancelled fixture. It was corrected to compare total serialized cancellation lines with the parsed cancelled-event count; the focused case then passed.

## Verification

- `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract` — passed 31 assertions.
- `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-contract` — passed 19 assertions, including the legacy UID and no-status regression.
- Both runs used WordPress 7.1.3 and PHP 8.3.35 with zero warnings, fatals, and plugin errors.
- `git diff --check` — passed before task commits.

## User Setup Required

None - no external service configuration required.

## Next Phase Readiness

Stable identity and cancellation semantics are available to Plan 08-03, which will add capped, bounded retrieval without changing these event properties. The phase still requires the production-shaped query evidence and end-of-phase calendar-client UAT.

## Self-Check: PASSED

- Summary file created at the required phase path.
- All three task commits are present in the current history.
- Both focused all-dates and legacy integration cases passed.

---
*Phase: 08-archive-selection-and-calendar-semantics*
*Completed: 2026-10-14*
