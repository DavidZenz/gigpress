---
phase: 30-draft-management-and-previews
plan: "02"
subsystem: draft management
tags: [wordpress, shows, publication]
provides: ["Preview selected drafts in the private listing"]
key-files:
  modified: [admin/draft-preview.php, admin/shows.php, admin/show-selection.php, output/gigpress_shows.php, output/listing-group.php, scripts/gigpress-admin.js, tests/compat/publication.cjs, tests/compat/show-management.php, tests/compat/show-management.cjs]
requirements-completed: [DRAFT-06]
completed: 2026-12-29
---

# Phase 30 plan 02 · Preview selected drafts in the private listing

The private preview uses the existing selected IDs, login and site. A separate POST reads draft rows under the lock. The public listing and preview share a template loop. Preview output retains text and layout without including subscription links, metadata, actionable URLs or embedded resources. Its response asks caches to keep no copy.

Implementation commits — `b303b49`, `97131df`.

## Verification

The new selection checks failed before implementation. List navigation and the complete public-publishing scenario passed on WordPress 7.1.5. Chromium checked private and no-store headers, noindex, a second user, signed-out replay, GET, the selected row, the return path, public page, block and feed visibility. JavaScript and native forms both passed. Inspection at 320 and 1280 pixels and the scoped axe scan found no preview defect.

## Deviations from plan

The first integrated browser run navigated away from an editor needed for the pre-existing stale-form test. The browser now reopens that editor before another user publishes the show. No approval URL, draft cache or new table was added.

## Self-Check: PASSED
