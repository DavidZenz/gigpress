# Phase 27 publishing research

December 27, 2026 · [Context](27-CONTEXT.md) · [Earlier findings](../../v2.9.0-research/ARCHITECTURE.md#phase-27--public-listings-and-calendar-accuracy)

## Observed behavior at `60b887e`

- In a read-only PHP 8.3.38 and 8.6.1 check at 23:30 UTC on July 15, 2027, the [listing query](../../../../lib/listing-selection.php) used July 15 for both Vienna and New York. Their local clocks were 01:30 on July 16 and 19:30 on July 15 respectively. This is a day-selection bug. The [event helper](../../../../lib/event-time.php) already returned 18:00, 19:00 and 00:00 UTC next day for Vienna, London and New York at 20:00. It distinguished midnight from `00:00:01` and resolved both ends of a March show in New York.
- A synthetic render using the existing preparation function and PHP templates showed no zone on the [main list](../../../../templates/shows-list.php) or [related shows](../../../../templates/related.php). The [sidebar](../../../../templates/sidebar-list.php) lacked the clock. A cancellation still offered Google on the related view and both tickets and Google in [RSS](../../../../output/feed.php). JSON-LD still constructs a sales offer if a cancelled show retains ticket details.
- [Builder counts](../../../../admin/calendar-builder.php), [sidebar](../../../../output/gigpress_sidebar.php), [related shows](../../../../output/gigpress_related.php), [ticket links](../../../../gigpress.php), RSS and [iCalendar](../../../../output/ical.php) use independent date predicates. The [listing sample](../../../../lib/listing-preview.php) currently omits the saved zone. The codebase map predates these paths. Use the live files as the reference.

## Approach

Freeze one request instant. Use PHP’s supported zone list and transition data. At one instant, zones share a small set of calendar dates. Group names by date once, express the exceptions to the most common date with a prepared SQL CASE, and include the historical empty choice. This avoids a per-row query, an extra full scan of shows and a dependency on server timezone tables. Apply before counting, history caps, grouping, limiting and cursor traversal. Keep chronological start date, last date, clock and show ID ordering, and the existing inverse latest-ended ranking for history. Preserve explicit month and year bounds on the advertised start date.

Keep clock-only template values and add optional timezone context. Never read a live venue default when preparing a saved show. Preserve the existing [event identity migration](../../../../lib/calendar-state.php), compare emitted content and check each URL against its own original ID. No new runtime dependency, schema change, published version bump or subscriber action is needed.

## Validation Architecture

Use the [time and calendar](../../../../tests/compat/hardening-time-calendar.php) and [identity](../../../../tests/compat/hardening-calendar-identities.php) cases on fresh sites. Compare actual SQL membership with independently calculated dates, actual rendered links and dates, and parsed HTTP output with fixed expected values. Check real pages without scripts and the installed package on both WordPress lines. Keep the 6,100-row feed traversal, 50,000-show archive benchmark and the full release rehearsal.
