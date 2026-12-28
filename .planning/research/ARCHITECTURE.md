# Architecture Research

GigPress 2.10.0 · Show Drafts and Scheduled Announcements · December 28, 2026

## Publication and performance

Treat publication as a separate property of the existing show. A draft can already be sold out. A published cancellation should remain discoverable as a cancellation. A show in Trash is absent from public output regardless of its prior state. Keep [show and venue clocks](../../lib/event-time.php) independent of announcement time.

The following is a proposed design for phase planning. The Phase 29 discussion determines the initial action, authority, transitions after publication and behavior of linked posts.

| Stored situation | Public eligibility | Important check |
| --- | --- | --- |
| Existing 2.9.0 row | Same as before the upgrade | Preserve original ID, status, time, relations and calendar state, including deleted rows. |
| Draft | Never | An explicit ID, editor session or preview request must leave ordinary public queries unchanged. |
| Published | Eligible under normal scope, filter, date and limit rules | A change of venue, status or time retains the same show. |
| Scheduled | Eligible only when the verified announcement is due | Compare one instant for the entire set, including every page in a feed. |
| Deleted or invalid publication data | Never | Retain recovery information. Unknown values and broken group references must never become public by default. |

## Phase 29 · Protect reads and writes together

Extend the [bootstrap journal](../../admin/db.php) for the existing 1.7 schema, fresh installs and all supported earlier upgrade paths. Verify types and defaults before recording the new version. Make the migration resumable and idempotent. Explicitly distinguish migrated legacy rows from newly written data. Test recovery after both the schema change and the version marker. A mismatched plugin and database must stop safely. The [bootstrap branch](../../gigpress.php) runs before the public handlers register.

Use a shared, alias-aware SQL condition for eligibility. Apply it **before** choosing dates, grouping, counting, sorting, capping or paging. Keep the date classifier separate since administration also needs dates for drafts. Check all of the following.

| Reader | What needs coverage |
| --- | --- |
| [Listing source](../../lib/listing-selection.php), [shortcode renderer](../../output/gigpress_shows.php), [visitor filters](../../lib/visitor-filters.php) | Main rows, grouped artists, archive and upcoming aliases, date menus, narrowed options, empty results, `gigpress_has_upcoming`, generated links and JSON-LD. Check global artist counts for changes caused only by private records. |
| [Block](../../lib/shows-block.php), [listing preview](../../lib/listing-preview.php) | The public block shares the renderer. Editing a WordPress page grants no right to preview a private tour. Preserve ordinary builder behavior. |
| [Sidebar](../../output/gigpress_sidebar.php), [related shows](../../output/gigpress_related.php) | Cover both sidebar queries, grouping, the widget, automatic insertion, the related shortcode, linked URLs and schema. Test a shared public article containing multiple dates. |
| [RSS](../../output/feed.php), [iCalendar](../../output/ical.php) | Cover the shared upcoming selection, direct show IDs, all dates, stable and filtered routes, the inner `past_s` history cap and the outer paged selection. Inspect filenames, titles and descriptions as well as events. |
| [Selection names](../../lib/calendar-selection.php), [public preparation](../../gigpress.php) | Names can be resolved without a matching performance. Protect newly private associations while retaining independently public names and working empty subscriptions. Check links to unpublished posts. |

Centralize permission checks before any write, including the creation of a venue, artist, tour or article as a side effect. Compare the saved state to the requested next state. Cover [entry, Trash and restore](../../admin/handlers.php), [multi-date creation](../../admin/schedule-save.php), [bulk edit and Undo](../../admin/bulk-apply.php), [moves](../../admin/reschedule-apply.php), [CSV insertion](../../admin/csv.php) and edits to shared entities. Legacy writers must respect the Phase 29 rule from their first release. Phase 30 adds the richer review experience.

## Phase 30 · Deliberate private access

Keep the existing listing preview representative of the public result. Give private previews a separate authenticated read of a specific selection. Recheck access, site and object state before rendering. Prevent storage by shared caches, suppress public feed and download actions and omit discoverable structured data. Never put draft details into block attributes, public URLs, client-side filters or reusable public HTML.

Build a review from explicit [show IDs](../../admin/show-selection.php). Bind a snapshot of content and publication state to the user, site, intended action and expiry using the patterns in [bulk storage](../../admin/bulk-store.php). Recheck permissions and current rows under the [data lock](../../lib/mutation-lock.php) before applying. Report stale or failed rows and support retries without double publication. Avoid letting an older Undo remove a later publication.

For CSV, make draft intent part of the [stored review](../../admin/csv-preview.php), including selective import and retries. Preserve the existing export formats. A [legacy export](../../admin/csv-export.php) cannot represent private visibility. Prefer omitting unpublished rows from those downloads with a clear count. Decide the exact feedback in Phase 30. A copy needs its own show identity and must leave the original post, calendar identity and announcement untouched.

## Phase 31 · One announcement instant

1. Resolve the zone, date and wall time once during review. Reuse the [clock checks](../../lib/event-time.php) for skipped and repeated local times and show the offset and corresponding UTC instant. Persist the choice so an unrelated change to site time cannot move the release.
2. Stage the reviewed membership privately. Use one durable commitment for the set, such as a shared announcement record with a revision and a due instant. Keep transient review tokens separate from durable schedules. Verify the complete set before making it eligible.
3. Evaluate the due time against the request clock already captured in [gigpress.php](../../gigpress.php). Keep the effective state consistent across administration, HTML and every page of a feed. Avoid a dependency on a visitor hitting a particular page, a browser timer or a completed cron callback.
4. Serialize edits with postponement, cancellation and release. On a write, check the current time again under the lock. A stale action cannot withdraw an already revealed show. If background work exists, an old callback must be harmless. A change to show content after review must be visible to the publisher.

Test the cost of the new selection on a large archive. Check the past cap, the first and later 100-row pages, a narrow tour filter and the public day expressions. Inspect query plans on actual fixtures before selecting indexes. Avoid a per-show option query in the rendering loop.

## Phase 32 · End-to-end proof

Use a frozen request clock in tests and compare parsed HTML, JSON-LD, RSS, iCalendar and HTTP validators at the same instants. Keep public routes and identity rules intact under the [calendar migration contract](../../docs/calendar-identity-migration.md). Upgrade the [pinned package](../../tools/release/baseline.json) on single sites and networks. Retain the installed file comparison, two deterministic builds and all existing [compatibility checks](../../docs/releasing.md). Publication of the plugin itself remains a separate release decision.
