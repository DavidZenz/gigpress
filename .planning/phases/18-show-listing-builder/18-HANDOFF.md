# Phase 17 handoff to the show listing builder

The [Phase 17 verification](../17-multi-selection-show-listings/17-VERIFICATION.md) covers the public renderer, date menus, calendar links, upgrade path and Linux checks. Start the next discussion with [BUILD-01 through BUILD-05](../../REQUIREMENTS.md#show-listing-builder) and the [research summary](../../research/SUMMARY.md).

- The [listing parser](../../../lib/listing-selection.php) distinguishes no filters, an unavailable selection and a valid one. The [calendar helpers](../../../lib/calendar-selection.php) resolve names and serialize the canonical decimal lists. Omit unrestricted attributes. A blank attribute is invalid.
- The [renderer](../../../output/gigpress_shows.php) counts eligible shows before display limits. A limit of two may display three rows across two artists. A date chosen by the visitor lifts the limit. Discuss how the builder will show total matches and how many rows the page will display. Keep the preview independent of a visitor’s date query.
- [Listing tests](../../../tests/compat/public-listings.php) define the expected IDs and order on 26 shows. [Anonymous browser tests](../../../tests/compat/public-listings.cjs) follow a published shortcode, navigate by keyboard, reset the period and open its calendar. Compare the preview and copied output against the same examples, including an empty result.
- The [calendar builder](../../../admin/calendar-builder.php) and its [presets](../../../admin/calendar-presets.php) offer examples of named selections and native form use. Discuss where the listing controls live, how selection works across searches, when to disable copying after a change, and how to keep listing presets separate from other saved preferences. A previously copied shortcode must continue working independently.

No Phase 18 design decisions have been recorded. The [release baseline](../../../tools/release/baseline.json) and plugin version remain 2.6.0.
