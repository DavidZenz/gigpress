# Publishing workflows for GigPress 2.7.0

December 24, 2026 · The approved scope covers public listings, a listing builder, a native block and visitor controls. The examples below are proposals for discussion.

## A schedule from an editor’s perspective

A festival lists two artists at either of two venues on one tour. The organizer wants the next ten shows in date order, a full archive on a second page and a link for subscribers. Once a show is rescheduled, the public pages should reflect the edit without anyone rewriting a post.

| Phase | Existing behavior | Proposed outcome |
| --- | --- | --- |
| 17 | The main shortcode and menu parse one ID per category. The all-dates calendar accepts lists. | The same selected groups identify the same eligible shows. A date scope, grouping or display limit can change what is visible. |
| 18 | The [calendar builder](../../README.md#share-a-calendar-or-rss-feed) offers named selections and copyable outputs. Listing authors still look up IDs. | Find names, set order, scope, grouping, limit and date menu, see a count and preview, save a named configuration and copy the shortcode. |
| 19 | The current [publishing instructions](../../README.md#publish-your-first-show) use a Shortcode block. | Insert GigPress Shows, change settings in the editor, preview, publish and reopen. A subsequent show edit reaches both block and shortcode. |
| 20 | A month or year menu can change the date window. Subscription shortcuts are built for individual entities. | Opt into visitor filters, narrow a schedule, share or clear the current view and subscribe to its artists, tours and venues. |

## Precedents and trade-offs

- The [WordPress Query Loop](https://wordpress.org/documentation/article/query-loop-block/) provides a familiar pattern for filters, order and item count. GigPress records live in their own tables. A dedicated block can reuse the existing renderer without converting shows into posts.
- The [Phase 16 decisions](../milestones/v2.6.0-phases/16-advanced-calendar-subscriptions/16-CONTEXT.md) make a saved preference private. Recommend copying explicit settings into the post so renaming or deleting a preset leaves published pages intact.
- A listing might show ten recent dates while the matching calendar covers years. State which entities a subscription follows and make the all-dates scope clear. A shareable page URL can retain the month and display settings.

## Scope boundaries

Keep classic shortcodes, widgets, the existing upcoming feed and theme overrides usable. Sharing preset records between accounts, ticket processing, event reminders, bookings and external synchronization require separate decisions. Calendar refresh timing remains under the client's control. Record actual client observations separately from automated feed comparisons.
