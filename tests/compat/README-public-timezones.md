# Public timezone acceptance

Use disposable WordPress sites. The [release rehearsal](../../docs/releasing.md) exercises the installed ZIP on WordPress 7.0.9 and 7.1.5. Run the following from the repository root with the same Docker, Node, Chromium and Playwright setup. If needed, set `COMPAT_CORE_DIR` to the verified core archive directory and `CHROMIUM_PATH` to your browser.

## Read the schedule as a visitor

```sh
(
    set -eu
    session=$(bash tests/compat/run.sh browser-fixture --action start --case visitor --wp 7.1.5 --php 8.3 | jq -er .session)
    trap 'bash tests/compat/run.sh browser-fixture --action stop --session "$session"' EXIT
    node tests/compat/international-tours.cjs "$session"
    node tests/compat/public-timezones.cjs "$session"
)
```

Repeat on 7.0.9. The [organizer test](README-international-tours.md) follows the same filtered event through a bulk timezone change, Undo, a one-day move and Undo. The [visitor test](public-timezones.cjs) publishes a separate artist after the existing count checks. It visits the real shortcode, Shows block, Legacy Widget and related post anonymously. Keep the session private.

- Check New York, London and Vienna at the same clock time. The offset belongs to the advertised date. The browser uses Los Angeles without scripts and Auckland with scripts. The site uses Vienna.
- Check both offsets for the March span, midnight, the untimed July 19–20 show, the show on site time and the sold-out Kathmandu performance. The widget adds a time line only for an explicitly zoned timed show.
- Tab to **Download cancellation (iCalendar)** and press Enter. Expect one cancelled event. The show has no Google link or ticket action. Active Google links are checked locally without visiting Google.

The default widths are 320 and 1280 CSS pixels. Set `GIGPRESS_CLOCK_LAYOUT=1` to inspect seven widths in both modes. With `axe-core` available to Node, `GIGPRESS_CLOCK_AXE=1` checks accessibility at both extremes while scripts are enabled. Pass a private screenshot directory after the session argument for visual review. Keep captures out of the package.

## Compare the dates and subscriptions

```sh
bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 --scenario hardening --case time-calendar
bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 --scenario hardening --case calendar-identities
bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 --scenario public-publishing --case all
bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 --scenario public-publishing --case ical-query-evidence
```

[Day selection](public-days.php) compares MariaDB membership with local dates for every supported zone and the empty site choice. [Rendered times](public-times.php) cover the theme fields and author previews. [Calendar outputs](public-calendar-times.php) compare the actual Google links, iCalendar, RSS and JSON-LD to fixed expectations. On July 15, 2027, 20:00 in Vienna, London and New York means 18:00Z, 19:00Z and midnight UTC the next day. The March 13–14 New York span covers 23 elapsed hours. The last day of the untimed show is July 20. Both calendar formats end it on July 21.

[Subscription checks](public-zone-revisions.php) follow upcoming, all dates, filtered and UUID URLs. Check the original ID on each route, shared revision numbers and unchanged responses for equivalent offsets or a changed venue default. Switching venues changes the event location while keeping the saved clock. The capped three-page case includes 205 ties and must yield all 209 expected IDs once.

The release validator requires 66 public date and output checks plus 17 identity and paging checks in each full hardening job. Both installed visitor jobs must report `public_timezones_browser: true`. This evidence covers site output and the downloaded files. External clients control subscription refresh and display.
