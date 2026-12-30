---
phase: 30-draft-management-and-previews
reviewed: "2026-12-29"
depth: standard
files_reviewed: 50
files_reviewed_list:
  - README.md
  - admin/bulk-apply.php
  - admin/bulk-edit.php
  - admin/bulk-publish.php
  - admin/bulk-screen.php
  - admin/bulk-store.php
  - admin/csv-custom-view.php
  - admin/csv-custom.php
  - admin/csv-export.php
  - admin/csv-preview.php
  - admin/csv-selection.php
  - admin/csv.php
  - admin/db.php
  - admin/draft-preview.php
  - admin/entry-publication.php
  - admin/import-export.php
  - admin/new.php
  - admin/publish-screen.php
  - admin/show-list.php
  - admin/show-selection.php
  - admin/shows.php
  - css/gigpress-admin.css
  - docs/releasing.md
  - output/gigpress_shows.php
  - output/listing-group.php
  - scripts/gigpress-admin.js
  - tests/compat/ADMIN-BROWSER.md
  - tests/compat/administration-list.php
  - tests/compat/browser-bootstrap.php
  - tests/compat/csv-export.php
  - tests/compat/csv-import.php
  - tests/compat/csv-migrated.php
  - tests/compat/csv-timezones.php
  - tests/compat/custom-csv.cjs
  - tests/compat/draft-publication.php
  - tests/compat/hardening-import-preview.php
  - tests/compat/international-tours.cjs
  - tests/compat/publication-entry.php
  - tests/compat/publication.cjs
  - tests/compat/release-csv.cjs
  - tests/compat/selection-csv.cjs
  - tests/compat/show-management.cjs
  - tests/compat/show-management.php
  - tests/compat/timezones.cjs
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/site.php
  - tests/compat/updates/transfer.cjs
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

# Phase 30 implementation review

Reviewed the plugin changes, tests, release checks and documentation from `a651c0e` through `3cc3537` against the [approved decisions](30-CONTEXT.md). The [installed results](30-ZIP-ACCEPTANCE.md) and [security review](30-SECURITY.md) record the supporting checks.

## Behavior across workflows

- **Filter and copy.** Publication intersects the existing performance status, name and date predicates. Membership includes visibility, while a different sort or page preserves the same checked IDs. A copy opens an unsaved entry. The separate ticket survives validation and cannot update a show, publish a date or create a linked post. The copy starts with the saved local clock and its own identity.
- **Preview.** The list resolves selected drafts on an authenticated POST. The preview has no public query mode. It calls the shared [listing templates](../../../../output/listing-group.php) with a local set of rows. The markup allowlist excludes destinations, embedded content and scripts. Public queries, block previews and syndication still enforce the public condition.
- **Publication.** The [review](../../../../admin/bulk-publish.php) compares the saved show, artist, venue, tour and local clock inside the write transaction. A successful row changes only publication. A stale row retains the reviewed description and displays an exclusion. The review, parent retry claim and final report commit together. Failed rows can be reviewed again. Generic edit and Undo fields cannot change visibility.
- **CSV.** Review state belongs to the site and user. Native and mapped inputs share the stored publication mode and current permission checks. Corrections can create a new draft without promoting an existing duplicate. The export count uses one aggregate. The download fetches the exact public rows again. Its timezone warning reflects only public rows with a named zone.
- **Compatibility.** Browser tests make publication explicit for public fixtures and test private defaults separately. Release validation requires named checks, real installed workflows and preserved legacy behavior. It rejects missing, stale and wrongly typed evidence.

## Issues resolved

- Public round-trip tests originally depended on implicit publication. Each now checks the private default, then explicitly requests public behavior where required. Independent tests cover missing mode, switched mode and the pre-upgrade review.
- A long tour name extended the export summary to 1,042 pixels in a 298-pixel panel. The summary and import result wrap long values. The [browser suite](../../../../tests/compat/publication.cjs) exercises long unbroken labels, invalid copy correction and a second session for the same account.
- The [upgrade fixture](../../../../tests/compat/updates/site.php) now loads its administration helpers before confirming a pending CSV review. The browser waits for WordPress to initialize the pinned 2.9.0 release before inspecting the schema from the command line.
- A separate database connection could begin the publication migration while the site lock was held. [Bootstrap](../../../../admin/db.php) now serializes existing version upgrades and recovery. It reloads the settings and journals under the lock. The [migration tests](../../../../tests/compat/upgrade-preservation-migrations.php) cover competing requests at versions 1.6 and 1.7, a stale cached marker and a successful retry.
- The [5,000-row keyboard test](../../../../tests/compat/selection-csv.cjs) timed out on a simulated pointer click during its second upload. It now selects the radio with Space and verifies the state on each upload. The independent [native](../../../../tests/compat/release-csv.cjs) and [international tour](../../../../tests/compat/international-tours.cjs) transfers still exercise pointer selection. A separate Chromium run clicked both the radio and its label on both uploads, confirmed their states and completed the same 5,000-row import.
- The next rehearsal timed out on a repeated [mapped upload](../../../../tests/compat/custom-csv.cjs) after a cancellation at 320 pixels. A focused pointer run completed all five uploads, including a direct hit on the 25-pixel radio at phone width. The keyboard workflow now selects the mode with Space and confirms the mode in the mapping screen after every upload.

## Result

No unresolved review findings. The implementation is limited to immediate publication. The [handoff](30-HANDOFF.md) identifies the separate scheduling work.
