---
phase: 31-scheduled-announcements
plan: "03"
subsystem: scheduled announcements
tags: [wordpress, shows, publication]
provides: ["Schedule one verified selection atomically"]
key-files:
  modified: [admin/announcements.php, admin/bulk-apply.php, admin/bulk-edit.php, admin/bulk-publish.php, admin/bulk-store.php, admin/publish-screen.php, admin/show-selection.php, tests/compat/announcements.php, tests/compat/administration-list.php, admin/announcement-store.php]
requirements-completed: [ANN-01]
completed: 2026-12-30
---

# Phase 31 plan 03 · Schedule one verified selection atomically

The new announcement channel reuses server-side selections and temporary reviews. It verifies all eligible drafts and their related records under the site lock. A single transaction claims the review, saves the private group, verifies the complete show projections and records the result. It checks access and deadlines again before commit.

Implementation commits — `bd9e4e7`, `29834af`.

## Verification

The list and bulk cell passed 396 assertions for review and 403 after the save path. A partial member write and a failed report each left the full original snapshot, review and group count intact. A concurrent schedule and repeated confirmation failed. The saved group had no review expiry and autoload was disabled.

## Deviations from plan

The review reuses the publication row renderer data and capability checks. A separate command handler accepts only the fields for each signed action and refuses mixed requests.

## Self-Check: PASSED
