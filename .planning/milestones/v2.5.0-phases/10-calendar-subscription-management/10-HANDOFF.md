# Phase 09 handoff to calendar subscription management

Phase 09 is [verified](../09-filtered-all-dates-subscriptions/09-VERIFICATION.md). Phase 10 still needs discussion and planning. The approved requirements are [FEED-01 through FEED-03](../../v2.5.0-REQUIREMENTS.md#calendar-subscription-management).

- For a filtered all-dates selection, pass the chosen dimensions to `gigpress_ical_filters()`. It returns normalized positive IDs in artist, tour, venue order or `null` for invalid input. Keep the deliberate site-wide choice separate.
- Resolve names with `gigpress_ical_filter_label()`. Missing records return `null`. A valid selection can have zero shows. `gigpress_ical_filtered_url()` takes normalized IDs. The [shortcode](../../../../gigpress.php) demonstrates the integration.
- Compare the preview count to the downloaded event count. The [all-dates query](../../../../output/ical.php) ranks past shows within the selection. Upcoming calendars use a separate limit. Previewing a selection should leave saved settings unchanged.
- See [the fixture](../../../../tests/compat/public-filtered-calendar.php) for exact expected IDs and [the settings case](../../../../tests/compat/administration-settings.php) for existing copy controls and discovery behavior.
