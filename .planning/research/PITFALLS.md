# Ticket timing · failure cases

GigPress 2.11.0 · December 30, 2026

| Risk | Test that distinguishes correct behavior |
| --- | --- |
| A presale or general URL leaks through another field | Give each destination a unique marker. Search raw HTML, attributes, embedded JSON, sidebar, related shows, RSS, all calendar variants and both CSV selections. Assert the right marker is present once eligible so an empty result cannot pass. |
| A blocked link reappears when data is missing | Test an unconfigured old row, a partial migration, invalid intervals and a clock without a usable destination. Verify only the unconfigured row receives legacy behavior. |
| Time silently moves | Test a missing hour, both occurrences of a repeated hour, a half-hour transition and a fixed site offset. Change site timezone, move a performance, postpone an announcement and reload the sale review. |
| A show appears before announcement | Put the opening before, at and after announcement. Keep drafts and scheduled shows private, including direct show IDs. Never enable a purchase for cancelled, sold-out or past performances. |
| A conditional request serves stale data | Capture before, exactly at and after each transition with WP-Cron off, then repeat with the previous ETag. Compare actual content, calendar UIDs and revisions. Isolate external caches and polling from fresh-origin claims. |
| A bulk change or retry overrides a newer decision | Change one selected show or revoke the operator's access between review and confirmation. Replay the request and Undo. Confirm the results identify protected dates and leave other dates alone. |
| Transfer loses restrictions | Round-trip a timed link through both legacy CSV layouts and a saved mapping. Prevent restricted URLs from becoming unrestricted on the destination. Show the organizer which data was left out. |
| A visual countdown is the only cue | Verify the date, time, zone and action with JavaScript off, a narrow viewport and a keyboard. For dynamic feedback, follow [W3C status message guidance](https://www.w3.org/WAI/WCAG22/Understanding/status-messages.html). Do not announce every second. |

## Offer markup

[Schema.org Offer](https://schema.org/Offer) describes availability and timing. [Google's event documentation](https://developers.google.com/search/docs/appearance/structured-data/event) distinguishes a ticket purchase page from the date tickets go on sale. Treat a URL in JSON-LD as published. Omit an unavailable destination rather than placing a future link in markup. Never promise search features, invent a provider stock state or convert descriptive prices to numeric values without a reliable currency and amount.
