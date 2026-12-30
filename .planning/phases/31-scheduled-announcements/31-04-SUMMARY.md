---
phase: 31-scheduled-announcements
plan: "04"
subsystem: scheduled announcements
tags: [wordpress, shows, publication]
provides: ["Protect and revise pending announcements"]
key-files:
  modified: [admin/announcement-store.php, admin/announcements.php, admin/bulk-publish.php, tests/compat/announcements.php, tests/compat/administration-list.php, admin/announcement-change.php, admin/bulk-apply.php, admin/entry-publication.php, admin/handlers.php, admin/new.php, admin/publication.php, admin/tour-conversion.php, gigpress.php, lib/publication.php]
requirements-completed: [ANN-04, ANN-05]
completed: 2026-12-30
---

# Phase 31 plan 04 · Protect and revise pending announcements

Pending groups are site-wide for publishers. Postponement, cancellation and changes to a member require a fresh single-use review. Each confirmed action rotates the group revision. The previous deadline cannot release postponed dates. Cancellation returns dates to drafts and leaves their status, post, advertised time and calendar identity intact.

Implementation commits — `b1480a6`, `da02b05`.

## Verification

All eight administration cases, 11 hardening cases and 11 upgrade cases passed on WordPress 7.1.5 with PHP 8.3. The 429 list and bulk checks covered two publishers, contention between decisions, rollback, access loss, a changed destination venue, stale publication, removal and Undo. The scheduled performance kept its original timezone after moving venue.

## Deviations from plan

The change form uses the existing seven bulk fields for one chosen member. Other edits require cancellation, editing the drafts and scheduling again. This protects the approved group until the publisher reviews the change.

## Self-Check: PASSED
