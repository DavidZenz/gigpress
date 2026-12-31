# Qualify a scheduled tour

For milestone acceptance, use the [installed candidate and subscribed clients](README-calendar-acceptance.md#run-both-subscribed-clients). The release matrix requires `publication-7.0.9` and `publication-7.1.5`. Each runs on an isolated WordPress site with PHP 8.3 and WP-Cron disabled. It compares every installed plugin file with the candidate manifest. Source fixtures are useful for diagnosis. Only the installed run with matching client observations qualifies the milestone.

## What should be visible

The organizer imports thirty two-day performances at 20:00 local time in Vienna, London and New York. The organizer previews all three pages of drafts and changes one price. A publisher reviews the same show IDs, schedules them, changes a venue and postpones publication by a day. The site timezone then changes to Auckland. The announcement remains fixed at July 2, 2027, 10:00 Vienna time.

| Observation | UTC in 2027 | Expected on the artist subscription |
| --- | --- | --- |
| Baseline, draft, edited, pending | June 30, 08:00 | Only the public control |
| Original deadline | July 1, 08:00 | Only the public control |
| Last second before publication | July 2, 07:59:59 | Only the public control, including the response that crosses the deadline while paging |
| First fresh request | July 2, 08:00:00 | 31 shows, exactly 30 new |
| After a quiet interval | July 10, 12:00 | The same 31 shows |
| Move, then cancel a different public performance | July 10, 12:00 | One revision per operation, all 31 events retained |

A second announcement is cancelled **before** its deadline. Its show stays in draft along with an untouched private control. Neither can appear in the public responses. Cancelling an already public performance instead produces a visible cancellation with the original event ID.

The [organizer test](publication-tour.cjs) checks the private preview, its response headers and separate user sessions. The [signed-out checks](publication-origin.cjs) compare a shortcode, native block, theme overrides, sidebar, filters, structured data, RSS, individual downloads and subscriptions. The global calendars include 105 paging controls and the last two of three tied past rows. At the boundary the test downloads each of the 33 artist shows separately. An empty private download must contain no event. A matching ETag must return an empty 304 for GET and HEAD. A changed representation must return 200 with a new validator.

## Ticket checks on the same installation

The [ticket tour](ticket-tour.cjs) gives every draft a unique presale URL, general URL and phone number. Fifteen dates use UTC and fifteen use venue time. The [origin checks](ticket-origin.cjs) carry the existing subscription URLs, UIDs and ETags from the announcement into 22 observations on July 10, 2027. WP-Cron stays disabled.

| UTC | Expected change |
| --- | --- |
| 12:00 | Advance one presale from 16:00 to 15:00. No links yet. |
| 15:00 and 16:00 | One presale opens early, then 18 more open together. |
| 16:00 | Postpone an open presale, move one performance, sell one out and cancel one. Check each edit separately. |
| 16:30, 17:00 and 22:00 | The postponed sale reopens. London and New York reach 18:00 locally. There are now 26 eligible dates. |
| 22:30 | Fourteen dates enter a gap. Twelve continue presale. |
| 23:00 | All 26 eligible dates show general tickets and phone numbers. |
| 23:30 | All timed contacts disappear. |

Compare the last second before each boundary with the boundary itself. On every step check the shortcode, block, theme, sidebar, related post, structured offers, RSS, four subscriptions and 30 individual downloads. A postponed sale must lose its link immediately. Moving a performance must preserve the sale clock. An unaffected event must keep its exact identity and revision. The two sold-out and two cancelled dates remain visible without contacts.

These checks observe fresh responses and conditional requests at the WordPress origin. A proxy cache, a reader's next refresh and an external ticket provider have independent behavior. Optional client observations still cover the original ten publication stages.

## Reproduce a single failure

Use a fresh shell with the [browser prerequisites](../../docs/releasing.md#rehearse-locally). Run from the repository root. This diagnostic uses **source files** on a fresh loopback site. Keep the session file private. The trap stops the site even if the browser assertion fails.

```sh
(
  set -eu
  unset GIGPRESS_TARGET GIGPRESS_CANDIDATE_DIR
  unset GIGPRESS_TOUR_PYTHON GIGPRESS_TOUR_IMAGE GIGPRESS_TOUR_REPORTS
  session=$(bash tests/compat/run.sh browser-fixture --action start --case publication --wp 7.1.5 --php 8.3 | jq -er .session)
  trap 'bash tests/compat/run.sh browser-fixture --action stop --session "$session"' EXIT
  node tests/compat/publication-tour.cjs "$session"
)
```

Repeat with `--wp 7.0.9` for the older line. Record the last completed stage. Never point the fixture at a real site. For final acceptance, rerun the full candidate on a clean revision, then replay all three [client reports](README-calendar-acceptance.md#run-both-subscribed-clients).

## Diagnose a failure

1. **Check the saved decision.** In **GigPress → Shows**, compare the reviewed UTC instant with the server clock. Check **Pending announcements** and **Publication → Published** before retrying an interrupted save. The performance timezone controls the show time. It does not move an existing announcement.
2. **Check the origin without credentials.** Use a signed-out window and the original listing and feed URLs. Compare the body and ETag before and after the instant. A request begun before the cutoff keeps its original view through the last page. If a fresh origin response leaks a private date, misses an eligible show or returns 304 for changed content, stop qualification. Preserve sanitized timing and counts. Keep private responses out of issue reports and caches.
3. **Check intervening caches.** Compare the same URL at the origin and through the page cache or CDN. If only the latter is stale, expire affected listings and feeds, respect revalidation headers and retest. Exclude authenticated previews from caching. A correct origin cannot force another service to refresh at the deadline.
4. **Check a subscriber.** Refresh the existing subscription twice. Compare its display timezone, event count, time, identity and cancellation with the feed. Keep the original URL and profile while investigating. Importing another file can mask a stale subscription or create duplicates.
5. **Recover a failed upgrade.** Check the installed version, activation and site data before retrying. If WordPress rejected the ZIP before replacement, keep the known-good version active, verify the release assets and retry through Plugins or Network Admin. After success, check the saved listings, pending reviews and unchanged subscription URLs. Review a pending import as its original owner. If it expired, check existing rows before starting a fresh draft import. For an interrupted replacement with inconsistent data, restore a matching backup of files and database in a test environment and verify it before restoring service. Do not uninstall or force database version options.

See the [release guide](../../docs/releasing.md#publication-and-recovery) for release failures. A synthetic rehearsal provides no approval bundle and must never be published.
