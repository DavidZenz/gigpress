---
phase: 32-publication-integrity-and-release-qualification
plan: "01"
subsystem: publication qualification
tags: [wordpress, compatibility, calendars]
provides: ["Follow the imported dates into a reviewed announcement"]
key-files:
  modified: [tests/compat/announcement-browser.cjs, tests/compat/announcements.cjs, tests/compat/fixtures/announcements.php, tests/compat/fixtures/publication-tour.php, tests/compat/publication-tour.cjs, tests/compat/tour-reference.cjs]
requirements-completed: []
completed: 2026-12-30
---

# Phase 32 plan 01 · Follow the imported dates into a reviewed announcement

The new browser journey uses the actual contributor upload, verifies 30 distinct venues and performances, previews the three-page selection and edits one price. A different publisher sees the same IDs in review, schedules all thirty, changes one venue and postpones the announcement. A separate cancellation leaves an active draft.

Implementation commits — `445d9b5`, `1a0a92e`.

## Verification

On WordPress 7.1.5 and PHP 8.3 the focused Chromium run passed on an owned site. All 30 private rows retained their two-day intervals, local times, performance states and named zones. Preview headers disallowed storage and indexing, a separate session was denied and the visitor retained no cookies. Both JavaScript entry points parsed and the new PHP fixture passed lint.

## Deviations from plan

Shared account, request and fixture helpers moved into announcement-browser.cjs. A trial followed the anonymous redirect to the login page, where WordPress sets a test cookie. The final check verifies the 302 destination without following the redirect.

## Self-check

PASSED · TOUR-02, PUB-12 · [Plan](32-01-PLAN.md)
