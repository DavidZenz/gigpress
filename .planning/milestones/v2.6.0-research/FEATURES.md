# Feature research for GigPress 2.6.0

Research on 2026-12-23. Priorities reflect the agreed scope and the first hosted publication. The examples below are acceptance scenarios, not product decisions.

## Phase 13 · Release workflow improvements

The [2.5.0 run](https://github.com/DavidZenz/gigpress/actions/runs/51136376935) succeeded after CLI approval. Two earlier attempts through the UI left no recorded review. The cause is unknown. Show maintainers the exact run, commit, version, checks, two asset hashes and review state together. Keep the documented CLI route available alongside the UI.

The README's primary link still points to 2.4.5. GitHub [supports a stable latest-release page](https://docs.github.com/en/repositories/releasing-projects-on-github/linking-to-releases). Its direct latest-asset route uses a literal filename. GigPress versions the filename, so a link ending in a fixed version can fall behind. Prefer the stable page and clear guidance on choosing the installation ZIP. Preserve explicit historical upgrade instructions. Complexity is moderate for the handoff and high for proving native upgrades.

## Phase 14 · Flexible CSV imports

A booking agency sends a file with columns for band, venue, date, city, country and internal tracking. The current importer requires exactly 23 ordered headers. A mapped path lets the owner choose the delimiter, specify the date format, match each important field, ignore tracking and compare sample source values with normalized values before confirming.

[WooCommerce's CSV importer](https://woocommerce.com/document/product-csv-importer-exporter/) provides a WordPress example of adjustable header mapping and ignored columns. GigPress can reuse that interaction while keeping its own validation and duplicate policy. The required show fields today are Date, Artist, Venue, City and Country. Optional fields retain existing blank/default semantics. Mapping ambiguous dates and identifying duplicate headers are the higher-complexity parts.

## Phase 15 · Profiles and conflict management

The next file from the same agency should reuse the previous layout after a visible compatibility check. Mappings and formats belong in the profile. Uploaded show values and prior confirmations do not. If the agency renames or drops a required header, ask for a correction before applying the profile.

A realistic review contains ready rows, an existing show, conflicting venue details and a malformed date. Let the owner select a subset of ready rows, retain original row numbers, and download reasons and suggested corrections for issues. Repeat the corrected import without adding a duplicate. Selective confirmation is the most complex change because the review can become stale, expire or span many pages. Leave automatic updates to existing shows out of scope.

## Phase 16 · Advanced calendar subscriptions

A label wants two artists at any of three venues during a particular tour. Recommend matching any chosen value within a field and every populated field across the selection. Show a count, sample membership, subscription URL and all-dates shortcode that agree on exactly the same events. Continue honoring the per-selection history cap.

A saved preset can be an editor shortcut that restores filters. Embedding the selected IDs in the generated URL makes previously shared links independent of a later rename, edit or deletion of that preset. A live preset URL would give editors control over subscribers' future calendars and requires separate lifecycle decisions. Multi-value support in the legacy upcoming feed also needs an explicit compatibility decision.

## Boundaries and dependencies

Phase 15 needs Phase 14's mapping and stable row identity. Phase 16 can reuse the existing builder, storage patterns and browser tests. The release work will need end-to-end coverage from each later phase as it lands. Keep ticket sales, external sync, spreadsheet editing, automatic conflict merging and calendar-client refresh promises outside this milestone.
