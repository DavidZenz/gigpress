# Phase 27 · Public Listings and Calendar Accuracy

Approved December 27, 2026.

<domain>
Publish the advertised show time and the corresponding calendar event consistently for visitors and subscribers. Cover PUB-08, PUB-09, FEED-10, FEED-11, FEED-12 and PUB-10. Preserve the [Phase 26 tour](../26-international-tour-management/26-HANDOFF.md).
</domain>

<decisions>
## Implementation Decisions

- **D-01:** Show the advertised local time with a readable timezone name and its date-specific UTC offset for explicitly zoned performances. Include the shortcode, Shows block, sidebar and related shows. Keep site-time formatting, untimed dates and existing theme overrides intact.
- **D-02:** Use each explicitly saved timezone’s local date through the inclusive final day. Keep the historical 11:00 UTC rollover for site-time shows. Use the same rule for rows, counts, filters, ticket links, pages, feeds and bounded history. Retain the advertised date ordering with show ID breaking ties.
- **D-03:** Use the same event boundaries for Google Calendar, iCalendar, RSS and structured data. Resolve each end independently across clock changes. Keep unknown times date-only, existing RSS date behavior and exclusive calendar ends.
- **D-04:** Preserve subscription URLs and each route’s saved event IDs through timezone edits, moves, cancellation and Undo. Only a change to the published event advances its revision. Show cancellation downloads consistently and suppress Google and ticket actions for cancelled shows, including related shows and RSS.
</decisions>

<canonical_refs>
## Canonical References

- [Requirements](../../v2.9.0-REQUIREMENTS.md#public-listings-and-calendar-accuracy), [roadmap](../../v2.9.0-ROADMAP.md#phase-27-public-listings-and-calendar-accuracy), [research](../../v2.9.0-research/ARCHITECTURE.md#phase-27--public-listings-and-calendar-accuracy), [time rules](../25-timezone-foundations/25-CONTEXT.md).
- [Preparation](../../../../gigpress.php), [event boundaries](../../../../lib/event-time.php), [listing selection](../../../../lib/listing-selection.php), [visitor filters](../../../../lib/visitor-filters.php), [shows](../../../../output/gigpress_shows.php), [sidebar](../../../../output/gigpress_sidebar.php), [related shows](../../../../output/gigpress_related.php), [theme compatibility](../../../../docs/public-template-adoption.md).
- [Calendar state](../../../../lib/calendar-state.php), [iCalendar](../../../../output/ical.php), [RSS](../../../../output/feed.php), [identity tests](../../../../tests/compat/hardening-calendar-identities.php), [visitor tests](../../../../tests/compat/visitor-filters.cjs).
</canonical_refs>

<code_context>
## Existing Code Insights

A saved show owns its timezone. An empty value follows WordPress for clock conversion and keeps the historic day rule. A venue default is only an editing convenience. Publishing must work on narrow screens with JavaScript off. Month and year menus use advertised start dates. Subscriptions follow their entity selection across periods.
</code_context>

<specifics>
## Specific Ideas

At 23:30 UTC on July 15, 2027 the local day is July 16 in Vienna and July 15 in New York. The current listing query returns one day. Check the three 20:00 shows, both sides of the date line, a multi-day DST change, true midnight, date-only shows, custom partials and tied dates across a 100-row page. At `60b887e` a synthetic cancellation still offered Google in related shows and RSS and offered tickets in RSS.
</specifics>

<deferred>
## Deferred Ideas

Phase 28 owns the full tour rehearsal, additional calendar client and final release qualification. No visitor tracking, automatic device conversion, template replacement or subscription migration.
</deferred>
