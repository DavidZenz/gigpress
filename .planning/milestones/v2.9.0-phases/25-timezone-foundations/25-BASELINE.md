# Phase 25 · Timezone Foundations

December 27, 2026 · [Four decisions approved](25-CONTEXT.md) · [ZONE-01 to ZONE-06](../../v2.9.0-REQUIREMENTS.md#timezone-foundations) · [Roadmap](../../v2.9.0-ROADMAP.md#phase-25-timezone-foundations) · [Measurements](25-BASELINE.json)

## Starting point

[GigPress 2.8.0](https://github.com/DavidZenz/gigpress/releases/tag/2.8.0) shipped at `0046ae91d50aed507dfff30acc2c12a68a2d319d`. The [approved run](https://github.com/DavidZenz/gigpress/actions/runs/52011791284) passed 129 jobs. Independent downloads matched both GitHub asset digests. The ZIP passed integrity checks and all 140 files matched the manifest and the release checkout.

| Public asset | Bytes | SHA-256 |
| --- | ---: | --- |
| [ZIP](https://github.com/DavidZenz/gigpress/releases/download/2.8.0/gigpress-2.8.0.zip) | 624691 | `83c5bfc2b0dee5cd1809ddccccf8061251387b07e9d36196d5cb9f8ea8b22263` |
| [Manifest](https://github.com/DavidZenz/gigpress/releases/download/2.8.0/gigpress-2.8.0.manifest.json) | 14166 | `46ab2dbad78955700d0cad6f06c4524b7aa17d020bdab6da40c91132fa6f67ef` |

The [upgrade baseline](../../../../tools/release/baseline.json) now uses that pair. Release metadata, the public baseline check and all 38 offline release tests passed. The checkout still declares 2.8.0. These measurements establish the starting behavior. Qualification of a new ZIP belongs to Phase 28.

## What a 20:00 ticket means

On a Vienna site, the installed plugin produced the same calendar start for all three venue cities on July 15, 2027. The last column assumes the intended clock is local to the city.

| Venue | Displayed time | Current start in UTC | Intended start in UTC |
| --- | --- | --- | --- |
| Vienna | 20:00 | July 15 at 18:00 | July 15 at 18:00 |
| London | 20:00 | July 15 at 18:00 | July 15 at 19:00 |
| New York | 20:00 | July 15 at 18:00 | July 16 at 00:00 |

Changing only the WordPress site setting to New York moved the last start to midnight UTC. Restoring Vienna moved it back. The sequence relative to the first read was `0, 0, 1, 1, 2` across two Vienna reads, two New York reads and a final Vienna read. Each of the regular, all-dates and stable UIDs remained unchanged. This measured [calendar revisions](../../../../lib/calendar-state.php) for one synthetic event. Real feed and client refreshes are still required.

## What 2.8.0 accepts

The [Add validator](../../../../admin/handlers.php) and [CSV validator](../../../../admin/csv.php) in 2.8.0 use [site-time parsing](../../../../lib/event-time.php). [Scheduling](../../../../admin/schedule-dates.php) and [moving dates](../../../../admin/reschedule-dates.php) additionally check whether a time occurs twice.

| Clock and date | Add and CSV | Schedule and move |
| --- | --- | --- |
| Vienna, March 28, 2027 at 02:30, skipped | Rejected | Rejected |
| Vienna, March 28 at 03:30, ordinary | Accepted | Accepted |
| Vienna, October 31 at 02:30, repeated | Accepted at UTC+01:00 | Rejected |
| Lord Howe, October 3 at 02:15, skipped by 30 minutes | Rejected | Rejected |
| Lord Howe, April 4 at 01:45, repeated | Accepted at UTC+10:30 | Rejected |
| Vienna, October 28, 2040 at 02:30, repeated | Accepted at UTC+01:00 | Rejected |
| Manual UTC+05:45, October 31, 2027 at 02:30 | Accepted | Accepted |

The same Vienna gap and overlap also occurred when only the last date of the performance was affected. The repeated-hour result records what the parser picked. It cannot establish the organizer's intended occurrence.

### Compatibility checks to keep

- A Vienna show at 20:00 from March 27 through March 29 spans 47 hours. October 30 through November 1 spans 49 hours. Each endpoint still reads 20:00 locally.
- Stored `00:00:00` is midnight. `19:30:01` retains its seconds. Only `00:00:01` means unknown. March 27 through 29 without a time ends on March 30 in iCalendar and Google, while the last displayed date remains March 29.
- A manual `+05:45` and `Asia/Kathmandu` agree on the July sample. Kiritimati at 00:30 crosses to the previous UTC date and Pago Pago at 23:30 to the next.
- On March 20 the US clock change has already happened and Vienna's has yet to occur. New York at 20:00 is midnight UTC the next day. Vienna at 20:00 is 19:00 UTC. Use date-specific offsets.
- Preserve the existing [listing cutoff](../../../../lib/listing-selection.php) for site-time rows. [GIGPRESS_NOW](../../../../gigpress.php) uses the UTC date after subtracting eleven hours. It is separate from the event clock.

## Method and limits

1. Use the [visitor fixture](../../../../tests/compat/browser-bootstrap.php) via [browser-fixture](../../../../tests/compat/run.sh) on WordPress 7.0.9 and 7.1.5, each with PHP 8.3.38, 8.4.29, 8.5.14 and 8.6.1 and MariaDB 11.4.5. Start each site on loopback with the extracted 2.8.0 ZIP and verify installed files inside the container.
2. As the fixture administrator, load the first synthetic show with its artist, venue and tour. In a transaction, vary the dates, time and venue fields on copies. Use the plugin's country keys AT, UK and US. Compare `gigpress_event_dates`, `gigpress_prepare` and `gigpress_calendar_payload`. Vary only the site zone when checking revisions.
3. Exercise `gigpress_show_validate` in Add mode, `gigpress_csv_validate_record` on a 23-field record, `gigpress_schedule_time_problem` and `gigpress_move_date_problem`. Independently check UTC constants and the number of valid local instants using Python `zoneinfo`. Roll back, flush the fixture cache and compare all 31 stored shows, the timezone settings and calendar records. Stop each owned fixture.

All eight combinations agreed. WordPress 7.0.9 on PHP 8.6.1 emitted two core deprecation messages in `wp-includes/pomo/streams.php` and `wp-includes/plugin.php`. The [evidence](25-BASELINE.json) records both. The final probes emitted no GigPress diagnostics. The checks exercised installed PHP functions, with no browser interactions or external calendar accounts.

## Decisions after the baseline

The organizer approved all four recommendations. [Phase 25 verification](25-VERIFICATION.md) records the observed behavior after implementation.

| Decision | Recommendation | Reason |
| --- | --- | --- |
| Venue choices | Offer WordPress site time or a named timezone, including UTC. Show the effective zone beside the local clock with its offset for the show date. Keep the form usable without JavaScript. | One country or abbreviation may correspond to several rules. Existing sites can use a manual offset. |
| New shows, edits and copies | Suggest the venue default on a new show. Save the named choice on the show. Retain the saved choice on Edit and Copy, even after changing venues, with an explicit way to apply the new default or site time. | A venue correction should leave earlier bookings in place. |
| Changing a show's timezone | Keep the entered date and clock. Show the resulting calendar time before save, including a different date in the site timezone when relevant. | Correcting London to New York usually means the ticket still says 20:00. |
| Clock changes | Reject newly proposed missing or repeated times at either boundary and explain how to choose a valid time. Preserve untouched legacy records. | The existing scheduler already prevents accidental selection of an occurrence. |

The [upgrade and editor checks](25-ZIP-ACCEPTANCE.md) verified additive storage without inferring historical timezones. Phase 26 will cover bulk changes and CSV. Phase 27 owns public labels and day membership. Phase 28 verifies the complete package and subscriber experience.
