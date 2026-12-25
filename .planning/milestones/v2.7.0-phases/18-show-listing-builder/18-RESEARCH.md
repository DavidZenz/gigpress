# Phase 18 research · December 25, 2026

[Decisions](18-CONTEXT.md) · [Requirements](../../v2.7.0-REQUIREMENTS.md) · [Prior research](../../v2.7.0-research/ARCHITECTURE.md)

## Integration points

1. The Shows submenu in [gigpress.php](../../../../gigpress.php) uses the configured `user_level`. The Feeds builder requires `manage_options`. Add a separate page and check the Shows permission again on page render, authenticated AJAX and preset actions. Load the new script only on the builder. Keep the existing calendar and settings forms independent.
2. [Phase 17](../../../../lib/listing-selection.php) already supplies selection validation and the SQL source. Factor out common order and grouping rules from [the renderer](../../../../output/gigpress_shows.php). An artist with 24 shows and one with a single show give 25 matches and 3 displayed at two per artist. Count per artist in SQL, cap each count before summing and fetch at most five preview rows. Preserve the existing sort defaults for every scope. Ignore visitor query arguments in the preview.
3. Translate native choices into a validated set of named shortcode settings in PHP. Reject unknown, malformed, missing or unavailable selections as a whole. Omit unrestricted groups. Use the same result for a form submission and a live request. A valid zero count generates a shortcode. A database failure must be distinguishable from zero.
4. The [calendar preference](../../../../admin/calendar-presets.php) scopes a user meta key by site and serializes changes. Use a separate listing key and require a verified snapshot for saving. Keep update, rename and deletion explicit. Retain unavailable entities for correction. Include the key in the [opt-in cleanup](../../../../admin/db.php).
5. Existing distribution allowlists include PHP in admin and lib and JavaScript in scripts. The [matrix](../../../../tools/release/matrix.py) already runs isolated PHP public and administration cases and a disposable loopback browser fixture. Exercise a non-admin editor, clipboard denial, failed and delayed responses and a real post using the generated text. Check the installed files during the rehearsal.

## Validation architecture

Use the [26-show fixture](../../../../tests/compat/public-listings.php) for independent expectations and compare the five preview IDs to real WordPress shortcode output. Include grouped, flat, unlimited, empty, sort, date-menu and ongoing cases. Exercise permissions, storage, site boundaries and uninstall in WordPress. Extend the existing browser run and require the new evidence in report validation. Run offline contracts followed by a full synthetic rehearsal. Keep all data local and disposable.

The historic codebase map predates release tooling. These notes and the [pattern references](18-PATTERNS.md) use the current code directly.
