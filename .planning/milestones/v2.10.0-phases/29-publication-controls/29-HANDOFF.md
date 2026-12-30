# Phase 29 handoff

The [approved choices](29-CONTEXT.md) and [verification](29-VERIFICATION.md) describe the behavior at `8a3ea49`. The released plugin is still [2.9.0](https://github.com/DavidZenz/gigpress/releases/tag/2.9.0). The [installed test package](29-ZIP-ACCEPTANCE.md) was a local rehearsal.

## Contracts to carry forward

- `show_publication` defaults to `draft`. A public selection needs an exact `published` value and a performance outside Trash. Keep the central [visibility checks](../../../../lib/publication.php) ahead of pagination, counting and date limits. New private artist, venue and tour names stay staged until a visible booking uses them. Existing empty subscriptions remain valid. The three `fetch_gigpress_*` directory helpers return public choices by default, including in custom themes. Only a manager requesting `public_only: false` receives private names.
- The configured management capability controls shared preparation. Public mutations also need `publish_posts` at execution. The [editor](../../../../admin/entry-publication.php) rejects stale or repeated releases, including changes to the draft's linked artist, venue and tour.
- Keep the show ID, performance clock and calendar identity on publication. Never turn a published show back into a draft. Trash keeps the original visibility and Undo checks permission for the stored state. Treat a pre-upgrade Undo as public only.
- An [article](../../../../admin/handlers.php) created for a private show stays in draft. Publication of a show does not publish an existing post. If a contributor deletes their own article, they cannot clear a public show's stored association. Its unavailable link stays hidden. A publisher can select a replacement or None on the next edit.

## Inputs to Phase 30

| Requirement | Current behavior to preserve or extend |
| --- | --- |
| FIND-05 | [Shows](../../../../admin/shows.php) labels publication and performance status separately. [Selections](../../../../admin/show-selection.php) retain IDs across pages. Keep the two filters independent when adding publication choices. |
| DRAFT-06 | The public block, widget and [listing builder](../../../../admin/listing-builder.php) exclude drafts. Keep any private preview isolated from anonymous listings, named options, shared caches and exports. |
| DRAFT-07 | The existing Copy link opens a new form. Make independent private copying explicit and check the new show, article and calendar IDs. |
| BULK-08 | [Editing](../../../../admin/bulk-apply.php) and moving dates preserve visibility today. An explicit publication review will need exact IDs, changed-row protection and a safe retry. |
| CSV-15, CSV-16 | [Imports](../../../../admin/csv-preview.php) currently create public shows and require a publisher. [Exports](../../../../admin/csv-export.php) omit drafts. Preserve the existing 23 and 24 fields, saved mappings and correction flow. Test private intent across retries before exposing a draft import choice. |

## Later verification

Phase 31 owns timed announcements. Phase 32 owns release qualification. Keep [the existing inventory](../../../../tools/release/matrix.py) and extend its evidence as new cases arrive. For conditional reads, test the origin validator with identity encoding and compare the ordinary compressed body independently. On the local Apache fixture the compressed RSS response had a suffixed tag and returned 200 on an unchanged read. The [server behavior](https://httpd.apache.org/docs/2.4/mod/mod_deflate.html#deflatealteretag) is distinct from a change in public show data.

The [pinned 2.9.0 pair](../../../../tools/release/baseline.json) remains the source for native installation checks. Rehearsals supply no approval artifacts. Release dispatch and deployment approval remain separate.
