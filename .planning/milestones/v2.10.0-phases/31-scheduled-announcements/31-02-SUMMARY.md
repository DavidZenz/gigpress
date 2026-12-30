---
phase: 31-scheduled-announcements
plan: "02"
subsystem: scheduled announcements
tags: [wordpress, shows, publication]
provides: ["Resolve and review zoned announcement times"]
key-files:
  modified: [admin/announcement-time.php, admin/bulk-edit.php, tests/compat/announcements.php, tests/compat/administration-list.php]
requirements-completed: [ANN-02]
completed: 2026-12-30
---

# Phase 31 plan 02 · Resolve and review zoned announcement times

The clock resolver enumerates valid offsets in the named timezone or the site's fixed offset. It requires the wall clock to round trip exactly. A repeated minute returns an explicit set of UTC choices, and gaps require a correction.

Implementation commits — `daf931b`, `6499c76`.

## Verification

All 388 list and bulk assertions passed on WordPress 7.1.5 and PHP 8.3. Checks included Vienna, London, New York, both occurrences in Vienna, half-hour changes on Lord Howe Island, a post-2038 fixed offset, malformed values and an expired deadline.

## Deviations from plan

The announcement uses minute precision with the UTC second fixed at zero. Performance seconds and the historical unspecified time sentinel remain independent.

## Self-Check: PASSED
