---
phase: 29-publication-controls
reviewed: "2026-12-29"
depth: standard
files_reviewed: 89
files_reviewed_list:
  - README.md
  - admin/artists.php
  - admin/bulk-apply.php
  - admin/bulk-edit.php
  - admin/bulk-fields.php
  - admin/calendar-builder.php
  - admin/csv-export.php
  - admin/csv-preview.php
  - admin/csv-selection.php
  - admin/csv.php
  - admin/db.php
  - admin/entry-publication.php
  - admin/handlers.php
  - admin/import-export.php
  - admin/listing-builder.php
  - admin/new.php
  - admin/permanent-delete.php
  - admin/publication.php
  - admin/reschedule-apply.php
  - admin/schedule-dates.php
  - admin/schedule-save.php
  - admin/schedule-screen.php
  - admin/schedule.php
  - admin/settings.php
  - admin/show-selection.php
  - admin/shows.php
  - admin/timezones.php
  - admin/tour-conversion.php
  - admin/tours.php
  - admin/venues.php
  - css/gigpress-admin.css
  - docs/public-template-adoption.md
  - gigpress.php
  - lib/calendar-selection.php
  - lib/listing-selection.php
  - lib/publication.php
  - lib/shows-block.php
  - output/gigpress_related.php
  - output/gigpress_shows.php
  - output/gigpress_sidebar.php
  - output/ical.php
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/administration-calendar.php
  - tests/compat/administration-entry.php
  - tests/compat/administration-list.php
  - tests/compat/administration-settings.php
  - tests/compat/browser-bootstrap.php
  - tests/compat/bulk-editing.php
  - tests/compat/csv-conversion.php
  - tests/compat/csv-export.php
  - tests/compat/fixtures/public-clocks.php
  - tests/compat/fixtures/upgrade-preservation/1.0.php
  - tests/compat/fixtures/upgrade-preservation/1.1.php
  - tests/compat/fixtures/upgrade-preservation/1.2.php
  - tests/compat/fixtures/upgrade-preservation/1.3.php
  - tests/compat/fixtures/upgrade-preservation/1.4.php
  - tests/compat/fixtures/upgrade-preservation/1.5.php
  - tests/compat/fixtures/upgrade-preservation/1.6.php
  - tests/compat/hardening-admin.php
  - tests/compat/hardening-archive-bench.php
  - tests/compat/hardening-feeds.php
  - tests/compat/hardening-import-preview.php
  - tests/compat/hardening-performance.php
  - tests/compat/hardening-permanent-delete.php
  - tests/compat/hardening-public.php
  - tests/compat/hardening-uninstall.php
  - tests/compat/hardening.php
  - tests/compat/multiple-date-scheduling.cjs
  - tests/compat/multiple-date-scheduling.php
  - tests/compat/probe.php
  - tests/compat/public-days.php
  - tests/compat/public-feeds.php
  - tests/compat/public-html.php
  - tests/compat/public-layout.php
  - tests/compat/public-migrated.php
  - tests/compat/publication-bulk.php
  - tests/compat/publication-changes.php
  - tests/compat/publication-entry.php
  - tests/compat/publication-output.php
  - tests/compat/publication-permissions.php
  - tests/compat/publication.cjs
  - tests/compat/show-management.cjs
  - tests/compat/timezones.cjs
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/site.php
  - tests/compat/upgrade-preservation-crud.php
  - tests/compat/upgrade-preservation-migrations.php
  - tools/release/matrix.py
  - tools/release/test_release.py
status: clean
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
---

# Phase 29 implementation review

The scope is the code, tests, release tooling and user documentation changed between `76a4034` and `8a3ea49`. The phase plans and summaries provide intent. [Validation](29-VALIDATION.md) and [installed results](29-ZIP-ACCEPTANCE.md) provide the execution evidence.

## Read and write boundaries

- [Bootstrap](../../../../admin/db.php) adds visibility to existing shows before changing the default for future records. It verifies all four columns and retains interrupted upgrade state. The earlier schema and a current schema with an invalid default both have regression tests.
- [Public selection](../../../../lib/publication.php) excludes drafts and unknown visibility values before counting. Existing public artists can have empty calendars. A new private name becomes discoverable through its first public show. The [listing](../../../../output/gigpress_shows.php) reads the directory count with an unlimited result set so a staged artist cannot change the layout or add a query per row.
- [Entry](../../../../admin/handlers.php) checks management and publication separately. New article creation starts with a draft. Only a verified public write that requested a new article can immediately publish or schedule it. A retry that selects an existing post leaves its status alone.
- [Review snapshots](../../../../admin/bulk-fields.php) omit only legacy-equivalent values. Changing a draft to public invalidates a prior private review. Status, visibility and identity are independent through cancellation, Trash and restoration. The [bulk tests](../../../../tests/compat/publication-bulk.php) cover edits and date moves after a role change.
- CSV imports, multiple dates and conversion keep their existing public delivery model. They require a publisher. The two export formats have no visibility column, so their queries exclude private rows. The [handoff](29-HANDOFF.md) records the remaining work for explicit private imports.

## Defects corrected during review

| Reproduction | Correction and retest |
| --- | --- |
| Preview the time on a public show without submitting a save button. The editor rejected the request. | Treat the separate preview button as read-only and preserve the ticket. Tested with the [native browser flow](../../../../tests/compat/publication.cjs). |
| Open a draft for publication, then change its venue. Only the show row was checked. | Bind the [existing form](../../../../admin/entry-publication.php) to the current artist, venue and tour as well. A fresh review succeeds. |
| Change site access in a WordPress callback during new article creation. | Verify permission again before saving the show. The [callback test](../../../../tests/compat/publication-entry.php) leaves the article private and the shows unchanged. The same test file covers a failed final insert and a retry that reuses the article. |
| Delete a contributor's article linked to a draft and a live performance. | Use the [WordPress post-deletion hook](https://developer.wordpress.org/reference/hooks/deleted_post/) and check that the post is absent. Cleanup only changes rows the user can edit. Public readers ignore missing or private links. |
| Visit Artists and Venues as a contributor in a new request. Handler functions had not loaded. | Load the helpers before testing private access. The browser now visits all three directories and checks that public edit forms are unavailable. |
| Seed the manual installation from 2.4.5. Its tables have no visibility column. | Seed only fields supported by each database. Verify all 26 original rows during the manual and native transitions. |
| Run the first ZIP rehearsal. Both WordPress lines returned two labels when the Shows test asked for a performance status. | Keep `.gp-show-status` for **Cancelled** and **Sold Out**. Use `.gp-show-publication` for visibility. [The browser assertion](../../../../tests/compat/show-management.cjs) now checks the two markers independently. |
| Replay the visitor workflow. The [clock fixture](../../../../tests/compat/fixtures/public-clocks.php) inserted nine shows without requesting publication. The shortcode correctly returned zero. | Set the fixture's public intent explicitly. Test all nine in the shortcode, block, sidebar and related page. Production defaults stay private. |
| Call the artist, venue or tour helper from a theme with no arguments. All three returned names that belonged only to drafts. | [Directory helpers](../../../../gigpress.php) now default to public names and verify management access for explicit private requests. [Four tests](../../../../tests/compat/publication-output.php) compare a manager and a signed-out visitor and check the names again after publication. [Theme guidance](../../../../docs/public-template-adoption.md#keep-drafts-out-of-custom-templates) covers overrides. |

## Result

No open findings remain within the reviewed scope. The [security register](29-SECURITY.md) records the six controls. The [interface review](29-UI-REVIEW.md) documents the browser and accessibility limits.
