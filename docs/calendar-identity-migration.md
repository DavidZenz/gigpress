# Calendar identities and migration review

## Approved compatibility strategy

Existing subscriptions keep their current URLs and current UIDs. On first initialization, GigPress captures the current regular and all-dates identifiers before its own mutations or changes to the site's timezone, administrator email or URL. An event's captured identifier then survives a reschedule and later settings changes. A restartable snapshot uses batches of 100 and does not change show, artist, venue or tour records.

`/?feed=gigpress-ical-stable` is a separate, opt-in all-dates feed. It uses persisted random UUID identifiers with `@gigpress.invalid`, independent of event dates, administrator email and site hostname. It shares the existing all-dates history-limit setting; ongoing/future events are included. Existing discovery, footer links and subscription URLs do not automatically switch to it.

The historical regular identifiers contain the administrator email. Retaining those exact identifiers necessarily retains that address in that compatibility feed. The new stable feed removes this dependency. Do not claim that the old feed has become non-personal.

Allow enough time for first initialization on large archives. The synthetic 50,000-show snapshot took about 51 seconds locally and stayed below 128 MB. Stage this before rollout with suitable request limits. The snapshot is restartable; plugin mutations and successful calendar responses remain blocked until identity preservation completes. Keep the non-autoloaded identity options in backups alongside the shows.

## Update and cancellation contract

- Every event emits `STATUS:CONFIRMED` or `STATUS:CANCELLED`, including regular/per-show feeds.
- `SEQUENCE` begins at zero and increases when the published event payload changes. `LAST-MODIFIED` and `DTSTAMP` are the UTC time that revision was first published. Repeated reads keep identical event bytes. Simultaneous updates use a compare-and-swap write; a failed metadata write returns an atomic, non-cacheable 503 rather than an incomplete or misleading calendar.
- Reinstating a cancelled event retains its UID, emits `CONFIRMED`, and increases its sequence.
- Legacy feeds keep their membership/filter/limit contracts. The stable feed uses all-dates membership so an ongoing subscription can retain past events. A configured history limit intentionally removes older events from that feed.
- The existing per-show all-dates UID is also frozen against later hostname changes. UUIDs and legacy mappings live in non-autoloaded `gigpress_calendar_event_<id>` WordPress options. Keep these options with database backups and migrations. Explicit data-removing uninstall cleans them; normal uninstall retains them with the shows.

## Review before subscriber migration

There is no universal iCalendar mechanism for aliasing an old UID to a new UID across calendar products. Adding both IDs to a feed can create duplicates; simply replacing the UID can leave an old event behind. Previously emitted IDs that are no longer derivable from current records cannot be reconstructed after the fact. The snapshot freezes current identifiers; it cannot repair an older orphan already stored by a client.

The safe operational migration is therefore a reviewed replacement of the old subscription/calendar, not a redirect or an automatic UID rewrite:

1. Back up the WordPress database, including the calendar options, and export a copy of each affected client calendar.
2. Use an isolated test calendar in each calendar product used by subscribers. Compare the old and stable feeds for dates, timezone offsets, event count, cancellations and identifiers.
3. Reschedule and cancel/reinstate a synthetic event. Confirm it updates one event in that product and does not create duplicates. Distinguish an automatically refreshing subscription from a one-time file import.
4. Prepare product-specific instructions to remove the old subscribed calendar before adding the stable feed. For file imports, use a fresh dedicated calendar instead of mixing two UID sets in a personal calendar.
5. Obtain approval for the affected audience, instructions and rollout before changing published subscription links or asking subscribers to switch. Keep the compatibility URLs available; do not redirect them.
6. After a refresh interval, compare event counts and inspect moved/cancelled examples. Restore the old subscription from the backup if necessary. Preserve both UID maps in WordPress throughout the review and rollback window.

No production deployment or subscriber migration is authorized by implementing this feed. Real-client verification must be reported separately from automated RFC/HTTP checks.

## Time model

Only the exact stored `00:00:01` value means an unspecified clock time. Blank CSV time imports to that sentinel; `00:00:00` is actual midnight; other seconds, including `19:30:01` and `19:30:11`, remain timed. That reserved midnight second cannot also represent a timed event under the legacy storage format.

For an all-day event on June 10, iCalendar and Google Calendar use June 11 as the exclusive end. Untimed JSON-LD events use dates and include the last advertised date. RSS uses local midnight as its timestamp for untimed events. A timed show with no separate end has no iCalendar end property. Its Google link repeats the start instant.

**In development for 2.9.0.** An existing show with no explicit timezone follows WordPress, including manual offsets, and retains the 11:00 UTC daily cutoff. An explicit timezone, including UTC, stays with the show. GigPress uses midnight in that timezone to determine whether the last advertised day has ended. The venue default only affects a show when applied by the organizer.

GigPress resolves each timed boundary separately. A multi-day show can have different offsets on its first and last dates. New clock choices must identify a single real instant. An existing ambiguous clock keeps the original PHP interpretation when displayed.

An edit that changes the published instant, venue or status keeps the original event ID and advances the revision when the event is served. Selecting another timezone with the same offsets at both boundaries leaves the revision unchanged if all other event fields stay the same. See [public timezone acceptance](../tests/compat/README-public-timezones.md) for the checks on each subscription.

Primary references: [RFC 5545](https://www.rfc-editor.org/rfc/rfc5545.html), [Google Event dates](https://developers.google.com/search/docs/appearance/structured-data/event), [Google Calendar event end dates](https://developers.google.com/workspace/calendar/api/v3/reference/events).
