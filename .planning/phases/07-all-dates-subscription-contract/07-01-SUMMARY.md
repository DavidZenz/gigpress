---
phase: 07-all-dates-subscription-contract
plan: "01"
subsystem: api
tags: [wordpress, icalendar, rfc5545, public-feed, compatibility]
requires: []
provides:
  - Anonymous all-dates iCalendar feed at the stable query-form route
  - Shared renderer for selected event rows while retaining the legacy upcoming feed contract
  - Fail-closed public-publishing case for all-dates membership and selector independence
affects: [07-02, 07-03, public-feeds]
actuals:
  tokens: 8645
  tasks: 2
  commits: 3
commits: 3
plan_head_before: 552ca6cb7181016b5909d5ade2746430da0fe03d
plan_head_after: 5adaff10c4b44fce36d339ad5e10afa59c844f7a
tech-stack:
  added: []
  patterns: [separate WordPress feed selector, shared RFC 5545 renderer, fail-closed compatibility registry]
key-files:
  created: [.planning/phases/07-all-dates-subscription-contract/07-01-SUMMARY.md]
  modified: [gigpress.php, output/ical.php, tests/compat/public-feeds.php, tests/compat/public-publishing.php, tests/compat/run.sh]
key-decisions:
  - "Keep gigpress-ical-all as a distinct public route so legacy upcoming selectors and rss_limit remain unchanged."
  - "Derive the all-dates URL and default title at read time; do not persist either value."
requirements-completed: [CAL-01]
coverage:
  - id: D1
    description: "Anonymous all-dates feed returns every non-deleted show in deterministic chronological order and ignores legacy selectors and rss_limit."
    requirement: CAL-01
    verification:
      - kind: integration
        ref: "tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract"
        status: pass
    human_judgment: false
  - id: D2
    description: "The established upcoming feed retains its filters, rss_limit, title, filename, and event serialization."
    requirement: CAL-01
    verification:
      - kind: integration
        ref: "tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-contract"
        status: pass
    human_judgment: false
metrics:
  duration: 13min
  completed: 2026-10-14
status: complete
---

# Phase 07 Plan 01: All-Dates Subscription Contract Summary

**A separate anonymous all-dates calendar route now shares the existing RFC 5545 renderer while preserving legacy upcoming-feed behavior.**

## Accomplishments

- Registered `gigpress-ical-all` beside the existing RSS and iCalendar feeds, with derived URL and dynamic default title helpers.
- Extracted the common calendar response and event serialization into `gigpress_ical_render()`; the legacy controller still owns its existing filters, upcoming predicate, limit, title, and filename rules.
- Added a fail-closed compatibility case proving historical, ongoing, future, non-deleted membership, deleted exclusion, deterministic ordering, selector/limit independence, hostile Unicode handling, and read-only snapshots.
- Locked the legacy route’s filters, configured limit, event fields, title, and filename in a parallel regression contract.
- Updated all public-publishing case registries, allowlists, aggregate validation, and ten-case diagnostics.

## TDD Gate Compliance

- **RED:** Commit `0f0aabb` added the named failing `ical-all-contract`. The Docker-backed compatibility probe showed the target membership assertion false and returned no all-dates events. A small `node:test` adapter exposed that structured assertion as TAP; `gsd_run check tdd-red-evidence` returned `RED_EVIDENCE_OK` for the named test.
- **GREEN:** Commit `7295e9d` added the route, selector, URL/title helpers, and shared renderer. The focused all-dates and legacy cases passed.
- **Regression lock:** Commit `5adaff1` added selector independence, limit, title, filename, and canonical URL checks. No separate refactor was needed.

## Task Commits

1. **Task 1 RED:** `0f0aabb` — add failing all-dates feed contract.
2. **Task 1 GREEN:** `7295e9d` — publish separate all-dates iCalendar feed.
3. **Task 2:** `5adaff1` — lock selector and limit invariants.

## Verification

- `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract` — passed.
- `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-contract` — passed.
- `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case all` — passed all ten registered cases with zero warnings, fatals, and plugin errors.

## Deviations from Plan

None. The fixture expectation includes the compatibility environment’s existing non-deleted baseline show, and computes the complete expected order from the fixture database so it validates site-wide membership rather than only seeded rows.

## Issues Encountered

- The initial test attempt could not access the local OrbStack Docker socket in the sandbox. The authorized focused runs completed after requesting the local Docker API access.
- The `.git` directory is read-only in the sandbox, so the per-plan commit-base ledger was kept in `/private/tmp`; commit count and hashes were measured from that persisted base.

## Deferred Issues

Phase 8 remains responsible for bounded historical retrieval and performance measurement. This plan intentionally adds no history cap, pagination, UID migration, or cancellation semantics.

## Next Phase Readiness

The public all-dates URL and serializer are available for the settings and publishing work in Plans 07-02 and 07-03. No packages or schema changes were introduced.

## Self-Check: PASSED

- Summary file exists at the required phase path.
- All three task commits are present in the current history.

---
*Phase: 07-all-dates-subscription-contract*
*Completed: 2026-10-14*
