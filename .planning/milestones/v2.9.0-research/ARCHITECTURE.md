# Architecture Research

GigPress 2.9.0 · December 27, 2026 · [Source at 2.8.0](https://github.com/DavidZenz/gigpress/tree/0046ae91d50aed507dfff30acc2c12a68a2d319d)

## Proposed flow

A venue supplies a suggested zone during entry. A saved show owns its local start date, inclusive last date, time or unknown marker, and a choice of site time or a named zone. One resolver supplies validated boundaries to the editor, scheduling workflows and public readers. Client display happens after serialization. The storage and editor policies below are recommendations for discussion.

### Phase 25 · Timezone Foundations

| Area | Existing contract and change to investigate |
| --- | --- |
| [Schema](../../../admin/db.php) and [version](../../../gigpress.php) | Schema 1.6 stores `show_date`, `show_expire` and `show_time` on the show. Propose additive `venue_timezone` and `show_timezone` fields with a single empty value for no default and site mode respectively. A named show value remains independent of future venue changes. Do not copy the current site zone into old rows. |
| Installation and recovery | The current-version branch skips DDL, the older paths end at `upgrade_160` and a cleanup journal is tied to a target version. A versioned step must include 1.6, every supported older source, fresh installation and verified reconstruction. Check required column definitions, original records and settings before advancing the marker. Define safe handling of in-progress older journals without discarding them. |
| [Venue screen](../../../admin/venues.php), [show editor](../../../admin/new.php) and [writes](../../../admin/handlers.php) | Cover standalone venue creation and editing, inline venue creation, Add, Edit, Copy, validation redisplay and retry. Distinguish an omitted field on an old request from an explicit reset to site time. Confirm a changed venue default before applying a stale suggestion. |
| [Date resolver](../../../lib/event-time.php) | Preserve the two-argument site-time behavior for old callers. Route show-aware reads through the effective zone. Keep strict date checks, seconds, real midnight and the exact unknown marker `00:00:01`. Resolve start and end independently. Separate reading a stored legacy value from validating a proposed change. |
| [Related post creation](../../../admin/handlers.php) | The show-date option currently passes the local string to [wp_insert_post()](https://developer.wordpress.org/reference/functions/wp_insert_post/), which can infer GMT from the site timezone. For a timed zoned performance, check both the site-local post date and corresponding GMT instant. Preserve the existing policy for untimed shows and existing posts. |

A named choice must have a valid identifier on the server. For a timed write, use strict wall-time parsing and test actual transition offsets around each boundary. Count distinct instants that round-trip to the original local date and clock. Zero signals a gap and two signal an overlap. One valid result is unambiguous. Allow a site configured with a manual offset to resolve without a transition table. Report a saved zone that becomes unreadable so it can be corrected explicitly.

### Phase 26 · International Tour Management

1. [Schedule expansion](../../../admin/schedule-dates.php) currently checks the site clock before all venue data is available. Separate date and clock syntax from timezone validation. Fetch venue records in a batch, then validate each local combination and display the result. Reuse this calculation in the [locked save](../../../admin/schedule-save.php).
2. [Bulk review](../../../admin/bulk-fields.php) already hashes full show, artist, venue and tour rows. Preserve that protection. Include effective time dependencies when confirming or undoing. A new column changes serialized rows, so check outstanding 2.8.0 reviews explicitly.
3. [Date moves](../../../admin/reschedule-dates.php) and [confirmation](../../../admin/reschedule-apply.php) retain the original show ID. Shift calendar dates and recheck both boundaries in the saved zone. Protect the current collision rules for the artist, venue, date and time. Flag a matching slot with a conflicting zone for review.
4. [CSV](../../../admin/csv.php) and [export](../../../admin/csv-export.php) have a fixed 23-column schema. Keep legacy behavior for files lacking timezone information. Scope an explicit lossless transfer option in Phase 26. Include [custom mapping](../../../admin/csv-mapping.php), saved profiles, [review state](../../../admin/csv-preview.php), selective confirmation and retry. Previewing a file must never change a venue default.

### Phase 27 · Public Listings and Calendar Accuracy

- [gigpress_prepare](../../../gigpress.php) already derives displayed times, Google dates, ISO values and RSS strings from event boundaries. Use that path consistently. Keep old template keys and add optional zone context. Audit the [listing renderer](../../../output/gigpress_shows.php), [sidebar](../../../output/gigpress_sidebar.php), [related shows](../../../output/gigpress_related.php), [RSS](../../../output/feed.php) and theme overrides. Check HTML, raw data and serialized output separately.
- [Selection](../../../lib/listing-selection.php) compares dates with `GIGPRESS_NOW`, computed as the UTC date after subtracting eleven hours. It is independent of `wp_timezone()`. Preserve this legacy rule for existing site-time shows. Choose the policy for explicitly zoned rows with examples at midnight. Apply it consistently to counts, filters, ticket links, archive caps and feeds before pagination. Keep tie-breaking deterministic.
- [Calendar output](../../../output/ical.php) uses 100-row pages for the all-dates feed. [Calendar state](../../../lib/calendar-state.php) stores regular, all-dates and stable UIDs separately. Preserve the existing keys and priming path. Compute revisions from the emitted payload, including the resolved UTC values. A read with identical output must leave the revision unchanged.
- Keep UTC timed values and date-only unknowns. Follow [RFC 5545 section 3.3.5](https://www.rfc-editor.org/rfc/rfc5545.html#section-3.3.5) and [section 3.6.1](https://www.rfc-editor.org/rfc/rfc5545.html#section-3.6.1) for the time representation and exclusive all-day end. Preserve the current unknown-duration behavior. Verify [Google Event offsets](https://developers.google.com/search/docs/appearance/structured-data/event) and [RSS date syntax](https://www.rssboard.org/rss-specification) against the actual responses.

### Phase 28 · Calendar Interoperability and Release Qualification

Start the [installed tour](../../../tests/compat/tour-calendars.cjs) from verified 2.8.0 data. Retain the same subscription URL and compare snapshots before and after the upgrade, edits, cancellation and Undo. The [client fixture](../../../tests/compat/tour-client.py) currently sets Vienna for the reader and expected dates. Use separate isolated subscriber profiles and independent expected instants. Verify UIDs, sequence changes, cancelled status, event counts and duplicate absence.

Use the [release matrix](../../../tools/release/matrix.py) for package and native upgrade coverage. Keep the [historical baseline](../../../docs/audits/2.4.5-validation.json) intact. Test both supported WordPress lines with single and network installs, user preferences, pending reviews, theme overrides and original calendar state. Record client acceptance separately from the automated matrix.

## Scaling and integration limits

Reuse bounded record reads. Avoid one venue query per show, a full archive in memory or a global PHP timezone change. Cache immutable zone objects within a request by exact identifier and keep site fallback isolated per blog. Measure repeated dates, many zones and the archive page boundary. Keep site timezone changes, state restoration and object-cache invalidation in the regression suite.
