# Feature Research

**GigPress 2.9.0 · International Touring and Timezone Support**

December 27, 2026 · A promoter should be able to enter the time printed on the ticket, reuse it through a tour change and trust the calendar received by a subscriber.

## Feature landscape

| Workflow | Expected behavior | Evidence that matters |
| --- | --- | --- |
| Maintain a venue | Choose a named default or continue with WordPress site time. An address alone never decides the zone. | Reopen an existing and a newly created venue. A missing default on a manual-offset site still works. |
| Add or edit a show | See which clock is in effect, override it and recognize a skipped or repeated time before saving. Keep the editor usable by keyboard and without JavaScript. | Open Add, Edit and Copy. Reopen after a validation error. Check both dates of a multi-day performance. |
| Schedule an international tour | See each date, local time, venue and zone in review. Changes to venue, time or zone must be apparent before confirmation. | Review several venues in one batch, introduce a stale change, confirm safe rows and retry without duplicates. |
| Reschedule and undo | Move by local calendar days. Keep seconds, inclusive spans, relations and the original identity. Explain conflicts. | Move across different clock-change weekends and reverse a move. A later edit must survive Undo. |
| Transfer schedules | Keep the 23-column contract and saved mappings. Offer a lossless way to carry explicit zone choices. Make any information loss visible before export. | Import old and new fixtures, exercise selective review and a spreadsheet round trip. Compare clocks, zone semantics and counts. |
| Publish and subscribe | Show readable local times and zone context, including a date rollover on the subscriber's clock. Retain the same event on refresh. | Compare shortcode, block, related and sidebar output, Google links, RSS, structured data and subscription revisions against a common expected instant. |
| Upgrade | Existing sites remain usable without configuring new fields. | Upgrade real 2.8.0 packages on one site and a network. Compare settings, published pages, calendar identities, saved mappings and pending work. |

## What distinguishes a touring schedule

[The Events Calendar](https://docs.nexcess.com/software/the-events-calendar/calendar-timezone/) offers site-wide and event-local display choices. That distinction is useful for GigPress. The stronger need here is preserving the event's local clock from a venue through a multi-date review, moves, Undo and ongoing subscriptions. A global switch would change unrelated shows. A request to change one performance should have a visible, limited effect.

For a 20:00 performance on July 15, 2027, the event in Vienna is at 18:00 UTC, London at 19:00 UTC, and New York at 00:00 UTC on July 16. A New York subscriber can legitimately see those three shows at 14:00, 15:00 and 20:00. A subscriber's local calendar display and the venue's ticket time answer different questions.

## Priority and dependencies

1. **Phase 25** establishes a reversible compatibility boundary, explicit zone choices and date validation. Decide how changes to a default affect a saved performance.
2. **Phase 26** uses that boundary in scheduling, edit review, rescheduling, Undo and CSV. Decide how an explicit zone travels in a file without altering ordinary 23-column exchanges.
3. **Phase 27** aligns public values and calendar identities. Decide how to label times, sort shows and apply day boundaries across mixed zones before filtering or paginating.
4. **Phase 28** follows the same shows through an installed upgrade and client refresh. Decide the additional client and how to capture refresh evidence without using a personal calendar.

## Scope limits

- Keep performances independent. Linked recurrences, travel routing, bookings and two-way calendar synchronization would add different data models.
- Avoid automatic venue geocoding and visitor location detection. They require extra data and cannot recover the intention behind an old show.
- Preserve existing subscriptions, shortcode attributes, block content and custom templates. Offer any extra zone fields without requiring a theme migration.
- Keep manual time offsets working for sites that already use them. An ambiguous abbreviation such as `CST` cannot reliably identify the rules for a tour stop.

## Sources

The [2.8.0 acceptance record](../milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-ZIP-ACCEPTANCE.md), [current product guide](../../README.md), [calendar data model](https://developers.google.com/workspace/calendar/api/concepts/events-calendars) and [WordPress timezone fallback](https://developer.wordpress.org/reference/functions/wp_timezone_string/) establish the boundaries. The additional behaviors above are product recommendations, pending the relevant phase discussions.
