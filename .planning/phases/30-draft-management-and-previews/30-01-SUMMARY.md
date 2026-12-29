---
phase: 30-draft-management-and-previews
plan: "01"
subsystem: draft management
tags: [wordpress, shows, publication]
provides: ["Find drafts and copy a show privately"]
key-files:
  modified: [admin/show-list.php, admin/show-selection.php, admin/shows.php, tests/compat/show-management.php, admin/new.php, admin/entry-publication.php, tests/compat/publication-entry.php, tests/compat/show-management.cjs, tests/compat/timezones.cjs]
requirements-completed: [FIND-05, DRAFT-07]
completed: 2026-12-29
---

# Phase 30 plan 01 · Find drafts and copy a show privately

Publication now filters the same row set used for counts, review and selection. Copy as draft binds the one-use form to an independent add without post controls. It keeps local seconds, named zones, status and multi-day fields. The original show and article stay unchanged.

Implementation commits — `952ad1f`, `4a59f9b`.

## Verification

The three new list checks and four copy checks first failed against the earlier behavior. The list-navigation cell passed after the filter change. All eight administration cases then passed on WordPress 7.1.5 and PHP 8.3.38, including copy on a contributor account, ticket substitution, time preview, validation, repeated submit, distinct calendar identity, sort and cross-page membership.

## Deviations from plan

The filter uses `gp_visibility` so the list return URL cannot supply the editor’s `gp_publication` action. The existing timezones browser test already saved a draft and now checks that Copy offers no publication or article control.

## Self-Check: PASSED
