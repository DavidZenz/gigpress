---
phase: 08-archive-selection-and-calendar-semantics
plan: "03"
subsystem: api
tags: [wordpress, icalendar, keyset-pagination, query-evidence]
requires:
  - phase: 08-01
    provides: Independent all-dates past-history cap setting and validation
  - phase: 08-02
    provides: Stable all-dates event identity and native cancellation semantics
provides:
  - End-date-ranked all-dates membership with bounded keyset pages
  - Production-shaped query and resource evidence for unlimited and capped retrieval
affects: [CAL-02, CAL-03, public-feeds]
actuals:
  tokens: 16182
  tasks: 2
  commits: 4
tech-stack:
  added: []
  patterns: [database-ranked membership, four-column keyset pagination, bounded iterable rendering]
key-files:
  created:
    - .planning/phases/08-archive-selection-and-calendar-semantics/08-QUERY-EVIDENCE.md
    - .planning/phases/08-archive-selection-and-calendar-semantics/08-QUERY-EVIDENCE.json
  modified:
    - output/ical.php
    - tests/compat/public-feeds.php
    - tests/compat/public-publishing.php
    - tests/compat/run.sh
    - .planning/phases/08-archive-selection-and-calendar-semantics/08-03-PLAN.md
key-decisions:
  - "Rank capped past membership in the database by show end date and deterministic descending tie-breakers, then output all selected rows chronologically."
  - "Use the complete (show_date, show_expire, show_time, show_id) tuple for bounded keyset continuation; add no schema index because measured reads met the plan's resource bounds."
  - "Keep stable UID and cancellation serialization isolated to the all-dates feed; preserve the legacy iCalendar contract."
requirements-completed: [CAL-02, CAL-03]
coverage:
  - id: D1
    description: "The all-dates feed applies the independent past cap and retrieves selected, ongoing, and future shows in deterministic, bounded keyset pages without omissions or duplicates."
    requirement: CAL-02
    verification:
      - kind: integration
        ref: "rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract"
        status: pass
      - kind: integration
        ref: "rtk proxy bash tests/compat/run.sh matrix --scenario public-publishing --case all --wp-lines 7.0,7.1 --wp-patches latest --php-supported upstream --php-min 8.3 --error-reporting E_ALL"
        status: pass
    human_judgment: false
  - id: D2
    description: "The final selector's unlimited, capped, and multi-page query shapes have machine-readable EXPLAIN, timing, row-bound, and resource evidence."
    requirement: CAL-02
    verification:
      - kind: other
        ref: ".planning/phases/08-archive-selection-and-calendar-semantics/08-QUERY-EVIDENCE.json"
        status: pass
    human_judgment: false
  - id: D3
    description: "A subscribed calendar client shows a cancelled event as cancelled while retaining its original title, schedule, venue, and show-page URL."
    requirement: CAL-03
    verification: []
    human_judgment: true
    rationale: "Calendar clients determine how subscribed cancellation updates are presented; the feed contract tests cannot verify a real client's UI."
duration: 22min
completed: 2026-10-14
status: complete
---

# Phase 08 Plan 03: Bounded All-Dates Feed Summary

**Capped all-dates calendars now select recent history in the database and stream complete membership through 100-row keyset pages, with measured query evidence.**

## Performance

- **Duration:** 22 min
- **Started:** 2026-10-14T12:48:11Z
- **Completed:** 2026-10-14T13:10:18Z
- **Tasks:** 2
- **Files modified:** 8

## Accomplishments

- Implemented end-date-ranked past membership and a union with every ongoing and future show, independent of `rss_limit`.
- Added 100-row keyset pagination with the full `(show_date, show_expire, show_time, show_id)` cursor, deterministic chronology, and no OFFSET.
- Captured production-shaped MariaDB EXPLAIN and benchmark evidence across 5,783 eligible shows; all page-bound, memory, timeout, and functional checks passed, so no schema index was added.
- Extended the compatibility suite for cap sentinels, ties, multi-day boundaries, canceled/sold-out/deleted status, page boundaries, and legacy-feed isolation.

## Task Commits

1. **Task 1 RED:** `74691b8` — add failing capped all-dates membership coverage.
2. **Task 1 GREEN:** `114e0a2` — cap past history with keyset calendar pages.
3. **Task 2 coverage and evidence:** `17664fb` — complete bounded-feed coverage and query evidence.
4. **Task 2 fixture correction:** `a08bab6` — account for earlier cancelled fixture rows.

## Files Created/Modified

- `output/ical.php` — database-ranked membership, bounded page selection, and iterable calendar rendering.
- `tests/compat/public-feeds.php` — cap, ordering, exact-once, stable cancellation, and legacy-isolation assertions.
- `tests/compat/public-publishing.php` and `tests/compat/run.sh` — optional benchmark case registration and test harness integration.
- `08-QUERY-EVIDENCE.md` and `08-QUERY-EVIDENCE.json` — fixture distribution, SQL shapes, EXPLAIN records, timings, and resource bounds.
- `08-03-PLAN.md` — records all files changed by the plan.

## Decisions Made

- Rank the capped past set in SQL by `show_expire` descending with deterministic date, time, and ID tie-breakers; render final membership in ascending chronology.
- Keep each continuation bounded to 100 rows and advance by the complete ordered tuple.
- Add no index: all query scenarios and 58-page traversal stayed within the recorded time, memory, and page-size bounds.
- Keep the existing `gigpress-ical` behavior unchanged while applying these semantics only to the all-dates feed.

## Deviations from Plan

- Registered the optional benchmark case in the publishing case registry and runner so it can be invoked without adding its cost to the required full-matrix cases.
- Updated `files_modified` in this plan after execution to include the two harness files.

## Issues Encountered

- The first full matrix exposed a stateful fixture assumption: one assertion expected exactly three cancelled events even when earlier cases had already seeded another canceled event. Replaced the fixed count with the independently queried eligible count, then reran the complete matrix successfully.
- OrbStack's Docker socket required an escalated local test invocation.

## Verification

- Focused all-dates contract: passed 38 assertions on WordPress 7.1.3 / PHP 8.3.35.
- Focused legacy iCalendar contract: passed 19 assertions on WordPress 7.1.3 / PHP 8.3.35.
- Complete `public-publishing --case all` compatibility matrix: all six combinations passed (WordPress 7.0.7 and 7.1.3 with PHP 8.3.35, 8.4.26, and 8.5.11); each ran 184 assertions with zero plugin errors.
- Query benchmark: 6,100 seeded shows and 5,783 eligible joined rows; 58 pages, 57 boundaries, 100-row maximum, and zero duplicates. Peak PHP memory was 44,564,480 bytes under a 128M limit. Median query times were 16.506 ms unlimited, 14.196 ms capped, and 758.955 ms for full traversal. Verdict: `acceptable`; index decision: `no-index`.
- `git diff --check` — passed.

## User Setup Required

None.

## Next Phase Readiness

All implementation, automated compatibility checks, and query evidence are complete. The phase still needs a real calendar-client subscription check for cancellation presentation; the phase must remain pending until that UAT is recorded.

## Self-Check: PASSED

- All task commits are present in history.
- Focused all-dates, legacy, and full compatibility matrix checks passed.
- Machine-readable query evidence records the acceptable/no-index decision.

---
*Phase: 08-archive-selection-and-calendar-semantics*
*Completed: 2026-10-14*
