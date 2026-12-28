# Stack Research

**GigPress 2.9.0 · International Touring and Timezone Support**

Researched December 27, 2026 against [GigPress 2.8.0](https://github.com/DavidZenz/gigpress/releases/tag/2.8.0). Confidence is high for the runtime choices. Editor behavior and storage policy await discussion.

## Recommended stack

Keep WordPress 7.0+, PHP 8.3+ and the current database, packaging and test infrastructure. No new runtime library, timezone download, hosted conversion service or browser clock is necessary.

| Need | Use | Constraint |
| --- | --- | --- |
| Follow the site setting | [wp_timezone()](https://developer.wordpress.org/reference/functions/wp_timezone/) and [wp_timezone_string()](https://developer.wordpress.org/reference/functions/wp_timezone_string/) | WordPress can return a city identifier or a manual offset such as `+05:45`. Resolve it for the current site on each request. Preserve both cases when a show uses site time. |
| Choose a venue or show zone | [DateTimeZone::listIdentifiers](https://www.php.net/manual/en/datetimezone.listidentifiers.php) | Offer current named identifiers and UTC. Verify exact membership on the server. Handle already saved, still readable older identifiers separately. [wp_timezone_choice()](https://developer.wordpress.org/reference/functions/wp_timezone_choice/) also offers offsets, so review its options before reuse. |
| Resolve wall time | [DateTimeImmutable::createFromFormat](https://www.php.net/manual/en/datetimeimmutable.createfromformat.php), [getTransitions](https://www.php.net/manual/en/datetimezone.gettransitions.php) | Parse with an explicit zone and round-trip the input. Check actual neighboring offsets for repeated times. Offset-only zones have no transition table. Pass both bounds, including for dates after 2038. |
| Move a performance | [Calendar arithmetic](https://www.php.net/manual/en/datetime.examples-arithmetic.php) and the existing [date helpers](../../../lib/event-time.php) | Move each inclusive date by calendar days. Then resolve its clock in the selected zone. A two-day move can span 47 or 49 hours. |
| Format output | Existing GigPress formatter plus [wp_date()](https://developer.wordpress.org/reference/functions/wp_date/) where localization is required | Supply a real Unix timestamp and an explicit zone. Preserve configured formats and seconds. A date without a time remains a calendar date. |
| Update stored records | Existing [schema and upgrade coordinator](../../../admin/db.php) and [WordPress database upgrade guidance](https://developer.wordpress.org/plugins/creating-tables-with-plugins/) | Verify the actual new fields before marking the schema ready. Exercise an update without reactivation and retain the existing failure journal. |
| Check host differences | [timezone_version_get()](https://www.php.net/manual/en/function.timezone-version-get.php) and the [IANA database](https://www.iana.org/time-zones) | Capture the rules version in test evidence. Rules can change after a tour is entered. Keep the local date, time and zone sufficient to recompute the instant. |

## Storage alternatives

| Choice | Consequence |
| --- | --- |
| Recommended for discussion — optional named fields on existing shows and venues | One small value travels with each record. Existing joins already fetch whole rows in many readers. No timezone guess or update to historical dates is needed. Verify schema evolution, recovery and export projections. |
| Resolve every show through its venue on every read | A later venue edit could move already published events. Any live inheritance would require an impact review and protection against stale approvals. |
| Store only UTC or only an offset | A future date change loses the original rules and local intent. An offset alone cannot tell whether the next date observes daylight saving. |
| Per-show WordPress options or an auxiliary table | Adds lookup, cleanup and bulk-read work to existing show paths. A separate table also changes the four-table ownership model. |

## Development and qualification

- Start from the [pinned 2.8.0 pair](../../../tools/release/baseline.json). Use the [fixture runner](../../../tests/compat/run.sh) and [time checks](../../../tests/compat/hardening-time-calendar.php) for precise assertions, then test the editors and feeds from an installed ZIP. Continue testing PHP 8.2 only as a diagnostic.
- Compare calendar data with independent expected UTC constants. Use [Python zoneinfo](https://docs.python.org/3/library/zoneinfo.html) in the existing [tour client](../../../tests/compat/tour-client.py) for a second implementation. Record the timezone rules used when outputs differ.
- Use isolated [vdirsyncer](https://vdirsyncer.pimutils.org/en/stable/config.html) and [khal](https://khal.readthedocs.io/en/latest/configure.html) profiles for repeatable refreshes. An independent calendar application can test subscription behavior beyond parsing. Capture only applications actually exercised.
- [Release qualification](../../../docs/releasing.md) still requires the complete matrix for the candidate. A run against the published baseline establishes current behavior only.

## Sources

The links above describe the upstream contracts and their uses. The [release source](https://github.com/DavidZenz/gigpress/tree/0046ae91d50aed507dfff30acc2c12a68a2d319d) is the compatibility reference. The [architecture notes](ARCHITECTURE.md) trace the changes through GigPress.
