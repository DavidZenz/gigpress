# Phase 30 handoff

The [requirements](../../v2.10.0-REQUIREMENTS.md#draft-management-and-previews) and [installed results](30-ZIP-ACCEPTANCE.md) cover finding, copying, previewing, importing and immediately publishing drafts. The release on GitHub remains 2.9.0. This phase did not change the plugin version or schema.

## Keep these guarantees

- [Selection](../../../../admin/show-selection.php) belongs to one site and user. Publication and performance status are separate criteria. Use exact checked IDs across pages. A saved selection can expire or change.
- [Copy as draft](../../../../admin/entry-publication.php) always creates a new, private show. A new copy inherits performance details only. Do not copy future announcement membership, a post ID or calendar identity.
- [Private preview](../../../../admin/draft-preview.php) requires a verified POST under the current login. It renders a requested set of draft rows in the listing layout. Public queries and feeds still use the [shared visibility rule](../../../../lib/publication.php).
- [Publish selected drafts](../../../../admin/bulk-publish.php) takes an immediate, one-use decision. Its review lasts at most 15 minutes. A private result lasts 24 hours. Neither is durable scheduling data. Use the existing checks for snapshot changes, capability loss, site locks and failed writes.
- Native and mapped [import](../../../../admin/csv-preview.php) share one per-upload mode. Profiles, copies, corrections and both [export formats](../../../../admin/csv-export.php) carry no implicit publication choice or pending deadline.

## Inputs to Phase 31

[Scheduled announcements](../../v2.10.0-ROADMAP.md#phase-31-scheduled-announcements) need a separate decision about *when* to release a set of drafts. The announcement timezone and instant must remain independent of venue and performance times. Resolve gaps and repeated local times explicitly. Use the current announcement revision when postponing, cancelling or retrying. Check the interaction with immediate publication, copying, a draft moving to Trash and a show edited while pending.

Use July 2, 2027 at 10:00 in Europe/Vienna as the first boundary test. Check fresh origin requests immediately before and at 08:00 UTC, with background processing disabled. Include HTML, paged feeds, counters, subscription validators, public controls and unrelated drafts. Pending cancellation must leave no calendar cancellation. Preserve the advertised local times after a site timezone change.

## Later verification

Run the [installed browser procedures](../../../../tests/compat/ADMIN-BROWSER.md) and retain the [release process](../../../../docs/releasing.md). Phase 32 qualifies the complete 30-date journey. Phase 30 establishes immediate publication only.
