# Pitfalls Research

GigPress 2.9.0 · December 27, 2026

## Critical pitfalls and regression checks

| Phase | Failure | Prevention and evidence |
| --- | --- | --- |
| 25 | An upgrade assigns a venue or named site zone to every old performance. | Compare dates, clocks, settings and calendar payloads before and after install. Change the site timezone afterwards. Old site-time shows must retain their former behavior. Test a manual `+05:45` site too. |
| 25 | The site reports schema readiness after creating just one new column. | Verify both definitions and settings. Interrupt before and after schema change and before marking success. Retry twice. Preserve older journals and rows. Test fresh, supported historical and recovery paths through the [bootstrap](../../../admin/db.php). |
| 25 | The editor loses a timezone on Copy, a failed save, a venue change or a request from an older form. | Treat an omitted field, an explicit reset and a named choice separately. Reopen the editor. Check inline venue creation, saved values, keyboard access and no-script validation. Reject unknown input before creating related records. |
| 25 | PHP normalizes a missing time or selects one of two possible instants. | Round-trip both inclusive endpoints and test neighboring offsets using [getTransitions](https://www.php.net/manual/en/datetimezone.gettransitions.php). Include Vienna, Lord Howe's 30-minute change, a fixed-offset site and a date past 2038. Keep historical values readable. |
| 25 | Unknown time turns into a midnight performance. | Keep `00:00:01` as the precise stored marker. Test `00:00:00` and `19:30:01` separately. Verify date-only calendar ends and supported year boundaries. |
| 26 | The reviewed clock changes before confirmation. | Recompute zone-dependent proposals on locked records. Change a show, venue default or site timezone after preview. Show which rows need review. Avoid overwriting changes with Undo or retries. |
| 26 | Moving by a fixed number of seconds changes the advertised hour. | Move both local dates and recalculate offsets separately. Check a two-day span of 47 or 49 hours, plus the weekends when North America and Europe follow different rules. |
| 26 | CSV loses zone choices or duplicates an existing slot. | Keep the 23 fields and existing mappings intact. Exercise a lossless option, an explicit site choice, old files, a bad identifier, matching slots with different zones, skipped rows, retries and a spreadsheet save. No silent replacement. |
| 27 | Adjusting the displayed time leaves filters and counts inconsistent. | Use the same date policy before count, page, history cap and cursor queries. Compare ongoing shows and both sides of the date line in the [listing query](../../../lib/listing-selection.php) and [calendar routes](../../../output/ical.php). Preserve the historical cutoff for legacy rows. |
| 27 | A timezone edit creates a duplicate subscription event or a revision on every read. | Compare each route with its own previous [UID](https://www.rfc-editor.org/rfc/rfc5545.html#section-3.8.4.7). Check [SEQUENCE](https://www.rfc-editor.org/rfc/rfc5545.html#section-3.8.7.4), modified time, cancellation and repeated unchanged reads. Do not derive a replacement identity from a new start. |
| 27 | A correct visible time hides a wrong link or feed value. | Inspect the actual Google link, RSS, JSON-LD, iCalendar body and bundled rendering for each case. Test a theme override using existing keys. Leave all-day dates independent of the subscriber's timezone. |
| 28 | A client appears correct because the test and server make the same timezone assumption. | Compare UTC values against fixed examples and convert them with a separate implementation. Use two reader zones and an additional client. Refresh an existing subscription after each change. An imported file alone cannot prove update behavior. |

## Recovery and operational safeguards

- Keep validation errors local to the relevant field or row. Retain the submitted choice and offer a way to correct it without losing a prepared schedule. An unrecognized stored identifier should be visible to the administrator. Avoid silent substitution of another zone.
- Exercise interrupted upgrades against disposable copies and compare original row IDs, unknown settings and calendar state after repair. If a journal cannot establish ownership, preserve it and explain what must be recovered. Avoid conversions that require a reverse timezone guess.
- Never alter an operator's system timezone, regular calendar or live WordPress data for tests. Use fresh profiles and controlled synthetic feeds. Document the client version, refresh method and observation limits. [Apple Calendar](https://support.apple.com/guide/calendar/icl1024/mac) and [Thunderbird](https://support.mozilla.org/en-US/kb/creating-new-calendars) provide independent paths to evaluate.
- Recheck [release evidence](../../../docs/releasing.md) for the exact candidate after runtime changes. A baseline result, a matrix listing or a successful dry run does not publish an update.

## Sources

The [2.8.0 code](https://github.com/DavidZenz/gigpress/tree/0046ae91d50aed507dfff30acc2c12a68a2d319d), [clock tests](../../../tests/compat/hardening-time-calendar.php), [calendar identities](../../../tests/compat/hardening-calendar-identities.php) and [upgrade checks](../../../tests/compat/upgrade-preservation-migrations.php) provide executable starting points. See [architecture](ARCHITECTURE.md) for the affected readers and writers.
