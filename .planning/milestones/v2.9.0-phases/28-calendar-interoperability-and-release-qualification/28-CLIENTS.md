# Phase 28 · Calendar client observations

On December 28, 2026 both readers displayed the same twelve performances on WordPress 7.1.5 with PHP 8.3.38 and WordPress 7.0.9 with PHP 8.6.1. Each client used one persistent profile per display timezone on each installation. The eight profiles completed **176 subscription refreshes and 2,112 displayed event comparisons**. No refresh duplicated or dropped a performance.

The [checked observations](28-CLIENTS.json) retain the first display and the changed rows at every subsequent stage. The [replay command](../../../../tests/compat/calendar/verify.py) reconstructs the expected table for the recorded year and matches both sets of results to the [installed jobs](28-RESULTS.json), ZIP and [manifest](28-MANIFEST.json). Run `python3 -B tests/compat/calendar/verify.py .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-RESULTS.json .planning/milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-CLIENTS.json` from this checkout.

## Observed clocks

All dates below are in 2027. The three evening shows share a printed time, with different instants. Both clients agreed in both zones on every row.

| Advertised start | Expected UTC | Los Angeles | Auckland |
| --- | --- | --- | --- |
| July 15 at 20:00 in Vienna | July 15 18:00 | July 15 11:00 | July 16 06:00 |
| July 15 at 20:00 in London | July 15 19:00 | July 15 12:00 | July 16 07:00 |
| July 15 at 20:00 in New York | July 16 00:00 | July 15 17:00 | July 16 12:00 |
| July 16 at midnight in New York | July 16 04:00 | July 15 21:00 | July 16 16:00 |
| July 19–20 without a clock | Date only, ends before July 21 | July 19–20, all day | July 19–20, all day |

- The New York performance on March 13–14 at 20:00:17 spanned 23 hours. Auckland showed March 14 at 14:00 through March 15 at 13:00. Los Angeles showed 17:00 on both days as its own clocks changed.
- The London performance on October 30–31 at 20:00 spanned 25 hours. Los Angeles showed 12:00 through 13:00. Auckland showed October 31 at 08:00 through November 1 at 09:00.
- Changing the London evening performance to New York time kept 20:00 on the public schedule. The two subscribers moved from 12:00 to 17:00 in Los Angeles and from 07:00 to 12:00 in Auckland. Undo restored the previous display.

## Revisions per profile

| Stage | Changed events | Cancelled events displayed | Outcome |
| --- | ---: | ---: | --- |
| 2.8.0 baseline | 0 | 0 | Twelve initial rows in site time |
| Native upgrade | 0 | 0 | Same subscriptions, clocks and revisions |
| Configure venue defaults | 0 | 0 | Existing shows unchanged |
| Apply venue defaults | 9 | 0 | Ten named choices saved. Kathmandu retains +05:45 |
| CSV export and review | 0 | 0 | All twelve rows recognized as existing |
| Change timezone | 1 | 0 | One displayed clock changes |
| Undo clock change | 1 | 0 | The prior clock returns |
| Move three shows | 3 | 0 | Spring span, midnight and date-only performance each move two days |
| Undo move | 3 | 0 | All three dates and boundaries return |
| Cancel | 1 | 1 | One existing event changes status |
| Undo cancellation | 1 | 0 | Confirmed status returns under the same identity |

Every stage has twelve events, two refreshes and zero duplicates. The [organizer test](../../../../tests/compat/updates/journey.cjs) verifies original show IDs and the identity and sequence of each public event before advancing. None of the 26 other shows changed. The separate receiving site imported twelve shows and preserved all 24 CSV fields.

## Environment and limits

- **khal 0.14.1**, vdirsyncer 0.21.0, icalendar 7.3.3 and Python 3.13.18 used explicit local and default display timezones. The HTTP adapter writes its own local IDs. The browser independently checked the original public UIDs.
- **Thunderbird 153.9.0esr** ran in the [isolated Debian image](../../../../tests/compat/calendar/Dockerfile) on arm64 under Xvfb. Both guests used local folders, an empty profile and the original filtered URL on loopback. Each guest HTTP request triggered a fresh request to the anonymous fixture through a body-preserving relay. The check read the All Events table, including its Status column, twice after each GET. The UI spelling `Canceled` maps to `CANCELLED`.
- The displayed clocks have minute precision. The saved rows, calendar feed and synchronized values preserve seconds. The check exercises explicit refresh. It does not measure automatic polling, caching, invitations or readers outside this setup. No personal profile or system timezone was changed.

## Earlier four-feed check

The existing [Vienna check](../../../../tests/compat/PUBLIC-BROWSER.md#tour-calendar-subscription-acceptance) ran independently of the counts above. Each WordPress line ran the scripted and native forms across regular, all-dates, stable and filtered subscriptions. The [16 profiles](28-MEASUREMENTS.json) had identical stage histories. Each profile retained twelve rows, including one untimed show, after both reads of each stage. The sequence totals progressed from 0 to 3, 6 and 10. Only the last stage showed a cancellation. That adds 128 subscribed reads and 1,536 event comparisons.

See the [setup and retention guide](../../../../tests/compat/README-calendar-acceptance.md) to repeat the run. Only synthetic display values, versions, digests and counts are retained.
