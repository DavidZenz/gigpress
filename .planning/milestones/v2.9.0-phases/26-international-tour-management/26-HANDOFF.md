# Phase 26 handoff · Public Listings and Calendar Accuracy

The [six Phase 27 requirements](../../v2.9.0-REQUIREMENTS.md#public-listings-and-calendar-accuracy) concern what visitors and calendar readers receive. This handoff records the stored behavior to preserve. The public labels and day policy remain open decisions.

## Reliable inputs

- Read a performance’s own `show_timezone`. Empty means the current WordPress site timezone, which can be a manual offset. A named zone, including `UTC`, stays attached to the show. A venue default is only copied on request. The CSV value `site` and the organizer’s copy instruction never appear in that column.
- Use [the shared event helpers](../../../../lib/event-time.php) for public dates. The [administration helper](../../../../admin/tour-time.php) validates newly proposed clocks and formats review text. An existing clock that is ambiguous under current rules still needs to render. Evaluate both timed boundaries separately. Stored end dates are inclusive. Untimed calendar events end on the next date. Only `00:00:01` is unspecified.
- The [mixed-tour workflow](../../../../tests/compat/international-tours.cjs) produces four two-day shows, changes two zones and restores them, then moves and restores all four. An edited venue never changes these shows implicitly. The [CSV fixture](../../../../tests/compat/fixtures/csv/release-timezones.csv) also transfers explicit UTC and site time without changing venue defaults.

## Examples for the next acceptance tests

| Local performance | Expected calendar value |
| --- | --- |
| New York, March 13–14, 2027 at 20:00:17 | `20270314T010017Z` to `20270315T000017Z`. The local span is one day and the elapsed span is 23 hours. |
| New York, March 27–28, 2027 at 02:30:17 | `20270327T063017Z` to `20270328T063017Z`. Vienna’s spring transition leaves this show unchanged. |
| London, July 14–15, 2027 at 20:00:17 | `20270714T190017Z` to `20270715T190017Z`. Copying the New York default changes the first instant to `20270715T000017Z`. Undo restores the London value. |
| Site time, July 19–20, 2027 without a clock | Calendar dates `20270719` to `20270721`. The latter is exclusive. No local hour or UTC offset belongs on this show. |

## Where to start

1. Check the [listing query](../../../../lib/listing-selection.php), [sidebar](../../../../output/gigpress_sidebar.php) and [related shows](../../../../output/gigpress_related.php) at midnight and the existing daily cutoff. Compare counts, navigation and visible rows when the site date and venue date differ.
2. Follow the same events through [show data](../../../../gigpress.php), the [public listing](../../../../output/gigpress_shows.php), [RSS](../../../../output/feed.php), [calendar state](../../../../lib/calendar-state.php) and [iCalendar](../../../../output/ical.php). Check individual links as well as feeds. Keep the existing identity migration separate from current start calculations.
3. Refresh the same subscription URLs before and after a venue-only change, timezone change, date move, cancellation and Undo. Keep IDs stable. Check that unchanged payloads keep their revision and material edits advance it. Retain the 100-row page, tied-date and large-archive checks.

The [Phase 26 rehearsal](26-ZIP-ACCEPTANCE.md) uses synthetic version metadata. Release qualification, the full visitor journey and additional calendar-client evidence remain in Phase 28.
