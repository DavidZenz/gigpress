# Public listing browser checks

## Multiple artists, tours and venues

Run the following from the repository root with [the compatibility dependencies](../../docs/releasing.md#rehearse-locally) installed. The layout case checks exact show IDs, date menus, limits, statuses, structured data and subscription links. The browser case uses a separate disposable WordPress site. Keep its private session file local.

```sh
rtk proxy bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 --scenario public-publishing --case layout-main
(
    set -eu
    session=$(rtk proxy bash tests/compat/run.sh browser-fixture --action start --wp 7.1.5 --php 8.3 | rtk proxy jq -er .session)
    trap 'rtk proxy bash tests/compat/run.sh browser-fixture --action stop --session "$session"' EXIT
    rtk proxy node tests/compat/public-listings.cjs "$session"
)
```

The public page shows two dates initially. Use **M** to select May, Tab to reach **Show dates** and Enter to submit. Expect 26 rows. Use **A** to return to **All dates** and submit again to restore the two-row limit. The subscription target must stay the same. The browser test checks this with JavaScript enabled at 1280px and disabled at 320px. Pass an existing local directory as the second script argument to capture both layouts.

## Native WordPress block

Use a fresh disposable site for each run. The [browser test](shows-block.cjs) publishes two blocks beside a shortcode and changes one synthetic show. Run from the repository root with the same dependencies as above.

```sh
(
    set -eu
    for version in 7.0.9 7.1.5; do
        session=$(rtk proxy bash tests/compat/run.sh browser-fixture --action start --case block --wp "$version" --php 8.3 | rtk proxy jq -er .session)
        trap 'rtk proxy bash tests/compat/run.sh browser-fixture --action stop --session "$session"' EXIT
        rtk proxy node tests/compat/shows-block.cjs "$session"
        rtk proxy bash tests/compat/run.sh browser-fixture --action stop --session "$session"
        trap - EXIT
    done
)
```

Check the author’s read-only preview access, keyboard search and removal, limits, reload, stale responses, retry, saved configuration, anonymous dates, cancellation and reset. At 25 selected names the search field should be disabled and the last removal button should receive focus. Pressing Enter should remove that name and return focus to search. A second script argument names an existing local directory for screenshots.

These commands and the Linux fixture job exercise the checkout. The [full rehearsal](../../docs/releasing.md#rehearse-locally) verifies the archive, mounts only the extracted plugin and compares every installed file with the manifest inside each WordPress container. Both block jobs must report the candidate ZIP and manifest digests.

## Visitor filters and subscriptions

Use the same [compatibility dependencies](../../docs/releasing.md#rehearse-locally). Run the [visitor test](visitor-filters.cjs) on its own disposable site for each version. The test publishes content, reschedules a show and cancels it. Only use the private session created by the runner.

```sh
(
    set -eu
    for version in 7.0.9 7.1.5; do
        session=$(rtk proxy bash tests/compat/run.sh browser-fixture --action start --case visitor --wp "$version" --php 8.3 | rtk proxy jq -er .session)
        trap 'rtk proxy bash tests/compat/run.sh browser-fixture --action stop --session "$session"' EXIT
        rtk proxy node tests/compat/visitor-filters.cjs "$session"
        rtk proxy bash tests/compat/run.sh browser-fixture --action stop --session "$session"
        trap - EXIT
    done
)
```

A writer enables the four filters, duplicates a block and reorders the pair alongside a shortcode. A signed-out visitor with JavaScript disabled can use Tab to reach each control, make several choices, then press Enter on **Apply filters**. Check visible focus, long names and dates from 320 to 1280 CSS pixels. Reload the link, navigate back and forward, then reset one listing. The other listings and the page arguments should retain their selections. An unavailable choice should offer recovery without showing unrelated shows or a subscription.

The test downloads the calendars anonymously. The May view has 20 rows, while its subscription has 24 events, including an ongoing show and the two retained past shows. A valid empty combination has an empty calendar. The moved show should leave the old month, keep the same event UID and appear as cancelled with a higher sequence number. Pass an existing directory as a second script argument for screenshots.

These commands use the checkout. The full rehearsal runs both visitor jobs against the installed ZIP. The release report must include the WordPress and PHP versions and both asset digests for each job.

## Tour calendar subscription acceptance

Run the [Shows administration sequence](ADMIN-BROWSER.md#shows-administration-acceptance) on a fresh visitor site. The block and shortcode pages must show the same show IDs before and after each change. Check the original upcoming, all-date, stable and artist-filtered URLs twice per stage. Moving three dates and restoring them should each advance just three revisions. On the final pass the three moves and one cancellation should advance four revisions. Both sold-out shows remain confirmed.

For a separate subscription check install `vdirsyncer==0.21.0`, `khal==0.14.1` and `icalendar==7.3.3` together in an isolated Python environment. Set `GIGPRESS_CALENDAR_PYTHON` to that environment’s Python executable and `GIGPRESS_CALENDAR_DIR` to an existing private temporary directory before running `rescheduling.cjs`. Each tour gets a read-only loopback subscription, local calendar and database for each of the four feeds. Inspect the eight `tour-*/checks.json` files per WordPress version for twelve shows and two refreshes per stage. The profile folder names include the version, script mode and feed. The HTTP adapter generates local identifiers, so the browser checks original UIDs directly on the feeds. Keep the temporary profiles outside the repository.

## Historical public template and calendar-client fixture

This owned WordPress fixture is prepared for browser and calendar-client observation after the final public fixture and production source edits. It is not acceptance evidence by itself. HTTP assertions and the nine-case matrix are supporting evidence only.

Start it from the repository root after rebuilding `.planning/phases/04-public-publishing/04-PUBLIC-MATRIX.md`:

```sh
rtk proxy bash tests/compat/run.sh public-fixture --action start --wp 7.1.2 --php 8.3 --case all
```

The command reports a loopback-only `url`, page URLs, private `session` path, WordPress/PHP/image identities, source revision and source fingerprint. The session file is mode `0600` in a mode `0700` directory. Keep it local; it contains Compose credentials and ownership metadata. The WordPress site is public inside the loopback fixture and does not require a login.

Open the URLs returned under `pages`:

| Page key | What it contains |
|---|---|
| `listing` | Migrated show 109 plus supplemental shows 801–803, grouped main listing, visible details/calendar actions and subscription links. This is also the site front page. |
| `compact` | Artist-filtered listing, compact widget and related-show display. |
| `child` | Complete, unmarked child-theme override set. |
| `parent` | Complete, unmarked parent-theme override set. |
| `content` | Complete, unmarked `wp-content/gigpress-templates` override set. |
| `complete` | Complete child override with explicit bundled-layout opt-in. |
| `mixed` | Child start, parent body and `wp-content` end partials, with no bundled-layout opt-in. |

## Required observations

Record the actual browser name/version, operating system, session path, source revision/fingerprint, WordPress version, PHP version and image ID with the results in `.planning/phases/04-public-publishing/04-BROWSER.md`. Preserve screenshots or other direct evidence locally and reference them from that record. Record failed or unavailable items as blocked; do not infer a pass from the automated checks.

1. **Main listing at exactly 320 CSS pixels.** Set the browser viewport to exactly 320 CSS pixels wide. Record viewport width, `document.documentElement.clientWidth/scrollWidth`, `document.body.clientWidth/scrollWidth`, and the listing bounds from `getBoundingClientRect()`. Keep a screenshot. Confirm there is no page-level horizontal scrolling and the entire date, artist/group context, city, venue, detail text, status, ticket link, both calendar links and subscription group are visible and readable. Check the long supplemental venue, address and note text, and the no-time, midnight and multi-day examples.
2. **Wide listing.** At a wide viewport, confirm the existing table presentation, group headings, show order, labels, details, ticket destination and calendar-link placement.
3. **Theme inheritance and compact surfaces.** Inspect computed font family, link color and listing width on `listing` and `compact`. Confirm typography/link color inherit from the active theme and the plugin adds no maximum width. Confirm widget and related-show rows remain compact and wrap long text.
4. **Override ownership.** Compare `child`, `parent`, and `content`: each complete but unmarked owner set remains owner-controlled. `complete` has the explicit opt-in and may receive bundled responsive treatment. `mixed` combines partials from multiple locations and remains unmarked. Record the pages and the visible marker/layout behavior.
5. **Keyboard and actual disabled-JavaScript behavior.** Disable JavaScript in the browser itself, reload `listing`, and record the browser setting. Use Tab to reach and Enter to activate the ticket, “Add to Google Calendar”, “Download iCalendar”, RSS and iCalendar subscription links. Confirm the links are present, visible, keyboard reachable and have their expected destinations without executing page scripts.
6. **Calendar-client import.** Download the unfiltered iCalendar feed from `listing` and open that file in an available calendar client. Confirm supplemental show 801 is an all-day multi-day event spanning May 10–12, 2031; show 802 is an event at actual midnight rather than an unspecified-time event; and no-time show 801 has no invented clock time. Record the client/version, imported event details and any limitations.

The fixture includes no-time show 801 (`2031-05-10` through `2031-05-12`), actual-midnight show 802 (`2031-05-14 00:00`), and cancelled show 803. Do not edit fixture or production source during these observations. A fingerprinted change requires a new matrix/evidence build and a replacement fixture before repeating all observations.

The owned session can be inspected with `rtk proxy bash tests/compat/run.sh public-fixture --action status --session <private-session-path>` and its anonymous HTTP assertions can be repeated with `... --action check --session <private-session-path> --case all`. Cleanup belongs to the post-approval Task 04-05-03; do not treat stopping the fixture as a substitute for recording the browser and calendar-client observations.
