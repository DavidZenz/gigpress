# Ticket timing · integration map

GigPress 2.11.0 · December 30, 2026

## From entry to public output

1. Preserve submitted values and one-use edit protection in [entry-publication.php](../../admin/entry-publication.php) and [handlers.php](../../admin/handlers.php). A publisher needs the configured access level and publication permission. Existing draft and pending-group edit rules still apply. A ticket edit should never publish a show.
2. Store optional sale data against a show. Keep announcement membership, performance clocks and sale timing independent. Include sale fields in snapshots used by [bulk transactions](../../admin/bulk-apply.php), [announcement changes](../../admin/announcement-change.php), [publication review](../../admin/bulk-publish.php), copy, rescheduling and Undo. Review unchanged URLs per date alongside the new times.
3. Derive a single availability result from the row and request time. First check whether the show itself may be shown. Apply performance status and the existing upcoming rule before opening a sale. Then choose the eligible destination from the clock. Invalid scheduled data should withhold purchase actions. Keep original values available to authorized editors.
4. Apply this result before building both formatted and plain values in [gigpress.php](../../gigpress.php), including calendar details. A template can use either field. Check the [show listing and offer](../../output/gigpress_shows.php), [RSS](../../output/feed.php), [calendar payload](../../lib/calendar-state.php), [related shows](../../templates/related.php) and [sidebar](../../templates/sidebar-list.php). A hidden button provides no protection if the URL remains elsewhere in the response.
5. The [CSV selection](../../admin/csv-export.php) queries raw fields directly. It needs an explicit transfer policy. Keep both existing layouts, disclose omitted data and do not let an exported presale become an unrestricted ticket link on reimport. Test both direct and mapped import with old profiles.
6. Recompute [response validators](../../lib/feed-response.php) from the representation at each boundary. An old ETag can still produce a 304 when the representation is unchanged. For changed content require a fresh body. Keep calendar identity and revision rules consistent when a customer-facing description changes without an editor save.

## Delivery order

Introduce eligibility checks before enabling a timed URL on any write path. Phase 33 must protect the fields it enables, including direct exports. Phase 34 extends those protections to presales. Phase 35 completes visitor presentation and cross-channel behavior. Phase 36 tests the assembled package on both supported WordPress lines. A partially implemented integration must never expose an early destination.
