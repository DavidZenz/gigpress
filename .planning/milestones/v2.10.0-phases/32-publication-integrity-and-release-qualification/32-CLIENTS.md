# Phase 32 calendar acceptance

The same rehearsal at `5e010ca03e66e1e193091c6c9d925bbbcf8ad503` supplied every reader profile. The [compatibility report](32-RESULTS.json) and [manifest](32-MANIFEST.json) identify the ZIP. Each verifier was run first against new observations and again against the retained file. All three passed.

| Exercise | Profiles | Refreshes | Event comparisons |
| --- | ---: | ---: | ---: |
| [Scheduled 30-date tour](32-PUBLICATION-CLIENTS.json) | 8 | 160 | 2,080 |
| [Twelve-show upgrade and edits](32-CLIENTS.json) | 8 | 176 | 2,112 |
| [Four Vienna subscriptions](32-REFERENCE.json) | 16 | 128 | 1,536 |
| Total | 32 | 464 | 5,728 |

## The announced tour

Each site had two clients in each of two display timezones. Each profile retained the same URL and store over ten stages. The count was one at baseline, after draft import, after a private edit, while scheduled, at the superseded deadline and one second before the new deadline. At equality the same subscription acquired thirty new events. It still had 31 entries after the quiet interval, the move and the public cancellation. Two refreshes at each stage gave the same display. Neither private control appeared. The subscribed artist feed had no duplicate titles or public UIDs.

| Performance at 20:00 local time | UTC start | Los Angeles | Auckland |
| --- | --- | --- | --- |
| Vienna, July 12 | July 12, 18:00 | July 12, 11:00 | July 13, 06:00 |
| London, July 14 | July 14, 19:00 | July 14, 12:00 | July 15, 07:00 |
| New York, July 16 | July 17, 00:00 | July 16, 17:00 | July 17, 12:00 |
| New York, moved to July 23 | July 24, 00:00 | July 23, 17:00 | July 24, 12:00 |
| London, cancelled July 26 performance | July 26, 19:00 | July 26, 12:00 | July 27, 07:00 |

The [origin comparison](../../../../tests/compat/publication-origin.cjs) checked original route-specific identities, exact UTC bounds, titles, sequences and last modification times. The moved sixth performance advanced once. The eighth performance advanced once to `CANCELLED`. An earlier cancellation of a pending announcement kept its show private. The [reader verifier](../../../../tests/compat/calendar/verify_publication.py) recomputed displayed times from venue timezones independently of the CSV offsets.

## Earlier subscriptions

The twelve-show exercise retained all 26 controls on the broader feeds. Both upgrade runs kept the original URLs through eleven stages including a zone change, moves, cancellation and Undo. Each upgrade job imported the tour on its receiving installation and compared the 24 exported columns. The Vienna check covered original, moved, restored and final stages for each combination of WordPress line, script mode and route. Each retained one untimed show among twelve performances. Sequence totals were 0, 3, 6 and 10. Only the final stage showed a cancellation.

## Replay

Run from the root of the tested implementation with the retained files available. For a fresh run, follow the [isolated client guide](../../../../tests/compat/README-calendar-acceptance.md#run-both-subscribed-clients). After milestone archival, point `phase` at the archived evidence. The validators use the tested inventory and baseline.

```sh
phase=.planning/milestones/v2.10.0-phases/32-publication-integrity-and-release-qualification
python3 -B tests/compat/calendar/verify_publication.py "$phase/32-RESULTS.json" "$phase/32-PUBLICATION-CLIENTS.json"
python3 -B tests/compat/calendar/verify.py "$phase/32-RESULTS.json" "$phase/32-CLIENTS.json"
python3 -B tests/compat/calendar/verify_reference.py "$phase/32-RESULTS.json" "$phase/32-REFERENCE.json"
```

The two live readers were khal 0.14.1 with vdirsyncer 0.21.0 and icalendar 7.3.3, and Thunderbird 153.9.0esr in local image `sha256:79619d32f3441cad40608e5fa586e2332849e7a49c2489c49250fcd2c77d635c`. Thunderbird read its visible event table through the accessibility API. khal compared synchronized storage and displayed rows. Readers may assign local IDs. The browser independently checked the original calendar identifiers.

Only synthetic display values, versions, counts and build identities were retained. No profiles, private endpoints, raw calendar files, credentials or calendar UIDs are included. These checks cover explicit refreshes in isolated clients. Polling schedules, third-party caches and other calendar applications remain outside this result.
