# Disposable administration browser fixture

Run from the repository root through OrbStack. No host PHP or package install is used.

```
rtk proxy bash tests/compat/run.sh browser-fixture --action smoke --wp 7.1.2 --php 8.3 --case entry
rtk proxy bash tests/compat/run.sh browser-fixture --action smoke --wp 7.1.2 --php 8.3 --case all
rtk proxy bash tests/compat/run.sh browser-fixture --action start --wp 7.1.2 --php 8.3
rtk proxy bash tests/compat/run.sh browser-fixture --action status --session /private/tmp/gigpress-browser-XXXXXX/session.json
rtk proxy bash tests/compat/run.sh browser-fixture --action stop --session /private/tmp/gigpress-browser-XXXXXX/session.json
```

Start emits a loopback URL and the private session path. The session file has mode 0600 inside a mode 0700 temporary directory. Read `admin_user`, `subscriber_user`, and `password` privately for login; never paste credentials into committed evidence. Only synthetic users and rows are seeded. Repository files are mounted read only. WordPress core is installed from the exact requested official archive before seeding.

Smoke uses actual login cookies, rendered nonces and form POST, then independent database read-back. Cases are entry, settings, guards, and all; all requires every nonempty case. Settings exercises real options.php plus invalid nonce/subscriber requests and independent protected/unknown/falsey snapshots. Guards exercises exact selected IDs, preview/Cancel/Confirm, bypass, nonce, ownership, tampering and replay denial, plus authenticated artist reorder AJAX and denial snapshots. Cleanup removes owned services and volumes on success, failure or interruption. If teardown or inventory fails, it exits nonzero and retains private recovery metadata and logs; use the printed stop command to retry. Stop permits zero or one remaining service after partial cleanup and checks every present container's ownership. Start retains the session for browser interaction; the executor must stop it in final cleanup. Status and stop require private, same-user metadata tied to this repository, a restricted project prefix, and matching container ownership labels. Foreign metadata is rejected before Docker teardown.

Open `/wp-admin/admin.php?page=gigpress/gigpress.php`, `/wp-admin/admin.php?page=gigpress-shows`, and `/wp-admin/admin.php?page=gigpress-settings` after login. Record browser version, exact fixture runtime and source revision, actual actions, observed outcomes, and failed or pending checks. HTTP assertions alone do not certify keyboard, picker, focus or disabled scripts.

Entry procedure: choose start and end dates with the native picker; equal dates; optional time, midnight and minute 17; toggle multi-day using Space and observe focus. Submit an incomplete native date and record what reached the server. Correct the recovered text and explicit replacement picker. Exercise new artist/venue/tour/post choices, notes and related-date radio recovery. Follow error-summary links, success Edit/List links, and add another show.

List procedure: Tab/Space select explicit rows, Enter request single and bulk trash; observe identity/count, Cancel and Confirm. Exercise scope/entity/sort/page-size/page choices and narrow Reset; an empty filter must explain the outcome. Observe mixed outcomes with a row changed between preview and Confirm. Repeat the entry and list sequence with script execution genuinely disabled in browser settings, documenting that setting and the resulting behavior.

Settings procedure: reach and activate all six jump links by keyboard; Advanced is visible immediately; inspect labels/help and save one editable value using the single Save Changes button. Reload and independently read storage. Always stop the owned session afterwards, and record cleanup results without secrets.

### GitHub update acceptance

Use Docker Compose, Python 3, Node with Playwright and Chromium, curl, jq and openssl. Run from the repository root with an optional WordPress patch, PHP branch and mode (`single`, `network` or `both`). Set `CHROMIUM_PATH` when using a local Chromium executable.

```
rtk proxy bash tests/compat/updates/run.sh 7.1.5 8.3 both
rtk proxy bash tests/compat/updates/run.sh 7.0.9 8.6 both
```

Start from a clean checkout. The script verifies the 2.4.5 installation ZIP against its audit and the previous published ZIP and manifest against [baseline.json](../../tools/release/baseline.json). It reads cached files from `dist/` or downloads missing assets from GitHub. A standalone run builds the target from the checkout. When the checkout still matches the published version, it uses a temporary next patch for that exercise. The [release workflow](../../docs/releasing.md) supplies its exact candidate pair and checks the reported hashes.

Each site starts on 2.4.5. WordPress receives controlled HTTP responses on a loopback-only site. The browser uploads the published baseline, opens the native update details, checks that an incomplete ZIP leaves the installation intact and retries **Update now** with the correct ZIP. The checks compare installed files with the manifests, read back database state and compare both calendar ID sets. The network run uses the primary site of a subdirectory network. Each run has its own writable plugin volume. The script removes its containers and volumes even after a failure.

The separate offline checks run inside a repository-supported WordPress PHP image with no network. Replace the tag with a pinned image ID for release evidence.

```
rtk proxy docker run --rm --network none --read-only --tmpfs /tmp -v "$PWD:/workspace:ro" -w /workspace wordpress:php8.3-apache php tests/compat/updates/contracts.php
```

### Shows administration acceptance

Start a fresh browser fixture with `--case visitor` on WordPress 7.0.9 or 7.1.5 and PHP 8.3. Run these checks in order before the public visitor scenario changes the fixture. The second argument is an optional screenshot directory.

```
rtk proxy node tests/compat/show-management.cjs /private/tmp/gigpress-browser-XXXXXX/session.json /private/tmp/show-screenshots
rtk proxy node tests/compat/bulk-editing.cjs /private/tmp/gigpress-browser-XXXXXX/session.json /private/tmp/show-screenshots
```

The test uses the keyboard with JavaScript off and on. It checks exact search results, dates, status, name groups, 320-pixel layout, cross-page review, return links, filter warnings and cancellation. The administrator cancels both Trash previews. The bulk test edits a cancelled and a sold-out show together. It checks validation, correction, cancellation, a long ticket URL, keyboard access, private history after a filter hides both rows and exact restoration of the original statuses. A second tab changes one price during review and verifies that the first tab skips that show. Set `GIGPRESS_BULK_AXE=1` with `axe-core` available for an additional automated accessibility check. The visitor test then completes a mixed-status Trash and Undo. Run the remaining checks in this order on the same disposable site.

```
rtk proxy node tests/compat/visitor-filters.cjs /private/tmp/gigpress-browser-XXXXXX/session.json
rtk proxy node tests/compat/multiple-date-scheduling.cjs /private/tmp/gigpress-browser-XXXXXX/session.json
rtk proxy node tests/compat/rescheduling.cjs /private/tmp/gigpress-browser-XXXXXX/session.json
rtk proxy node tests/compat/timezones.cjs /private/tmp/gigpress-browser-XXXXXX/session.json
rtk proxy node tests/compat/international-tours.cjs /private/tmp/gigpress-browser-XXXXXX/session.json
rtk proxy node tests/compat/public-timezones.cjs /private/tmp/gigpress-browser-XXXXXX/session.json
rtk proxy node tests/compat/publication.cjs /private/tmp/gigpress-browser-XXXXXX/session.json
rtk proxy node tests/compat/announcements.cjs /private/tmp/gigpress-browser-XXXXXX/session.json
```

### Shared draft and publication acceptance

The publication check can also run alone on a fresh `--case visitor` fixture. A contributor with the site's required management capability prepares a sold-out date and a related article. The administrator publishes the same show and later cancels, removes and restores it. A signed-out visitor checks the shortcode, block, JSON-LD, RSS, individual download and calendar subscriptions throughout the test. Private saves must preserve all four unfiltered feed validators. Publication must change them. The article must remain private. A stale copy of the draft cannot change the published show.

The same script copies a cancelled booking into two private drafts with second-accurate times and no linked article. Clearing the date and correcting the resulting error must keep the first save private. A publisher reviews the two dates while the contributor changes one. Only the unchanged copy may appear in the feed, under its own event ID. The private preview must reject a separate login to the same account, a publisher in another session and a signed-out request. Check that the response forbids storage and indexing and contains no working event links.

The contributor also uploads 27 rows, omits one valid row, corrects the invalid row and retries a duplicate through mapping. Expect 26 drafts. Select the first and last across two pages, check the listing preview and verify both individual calendars are empty. After the publisher confirms both, the live and server-rendered export summaries must report two public shows and 24 excluded drafts. Compare the two downloaded files after removing the timezone column. A long unbroken tour name must wrap inside the export summary at 320 pixels.

Run with JavaScript enabled and disabled using the single command above. It checks keyboard submissions and form layout at 320 and 1280 pixels. To test 15 widths from 320 to 1440 pixels, set `GIGPRESS_PUBLICATION_LAYOUT=1`. For WCAG A and AA checks through 2.2, make `axe-core` available to Node and set `GIGPRESS_PUBLICATION_AXE=1`. The scans cover new, draft, published and copy forms, date correction, the private listing, publication review, results and history, CSV choices, review, results and export controls with scripts enabled at 320 and 1280 pixels. Set `GIGPRESS_PUBLICATION_CAPTURE` to a private, existing directory to inspect screenshots. The separate ZIP upgrade suite repeats draft, edit and publish on single-site and network installations, including original themed listings, a named timezone and second-accurate time. It checks that a pending 2.4.5 CSV review can only import privately after both upgrades, then copies a show, previews it with the theme override and publishes the selected copy exactly once.

### Scheduled announcement acceptance

Run `announcements.cjs` last on the disposable `--case visitor` site or on a fresh fixture. It sets a test clock in the container, disables WP-Cron and changes the site's timezone. Only the fixture command can set the clock or arm a page transition. Stop the fixture after the run. The clock plugin and fixture scripts stay outside the release ZIP.

A publisher selects 30 performances across three pages in Vienna, London and New York. Check the spring gap, both offsets at the autumn overlap, the count and the UTC equivalent. A contributor can copy a scheduled booking but cannot manage the announcement. The publisher moves one show to another venue, postpones the group by a day, then schedules and cancels a separate draft.

After switching the site timezone to Auckland, make signed-out requests at the original deadline and at July 2, 2027, 07:59:59 UTC. Only the public control should appear for this artist. Let the server clock advance between calendar pages. The whole response must use the earlier cutoff. At 08:00:00 UTC the first fresh request must include all 30 dates plus the control. Compare event IDs, local clocks, JSON-LD, the block, shortcode, RSS, individual downloads, subscriptions and conditional responses. The cancelled announcement, independent draft and copy stay private. Compare the 23- and 24-column CSV downloads and the exclusion counts before and at the deadline. The administration cell checks the underlying selection separately.

The default run checks keyboard use and 320 and 1280 pixel layouts with scripts enabled and disabled. Set `GIGPRESS_ANNOUNCEMENT_LAYOUT=1` for nine widths and `GIGPRESS_ANNOUNCEMENT_AXE=1` with `axe-core` installed for automated accessibility checks on the two endpoint widths. Set `GIGPRESS_ANNOUNCEMENT_CAPTURE` to an existing private directory for screenshots.

### Multiple dates acceptance

Scheduling creates the twelve shows used by rescheduling. The matrix requires all nine visitor tests on both supported WordPress lines. Stop the fixture after testing, including on failure. Start a fresh fixture before repeating the test.

With JavaScript off and on, review a repeated date, change one time and cancel. Check the keyboard jump to the actions on a 100-date preview. Then schedule Fridays from 5 March through 28 May in the next matching year (2027 initially), excluding 2 April, with a two-day length. Make the fourth performance untimed at a different venue. Verify twelve separate IDs, reopen the result from history, edit one price and check the next show. A second tab adds a match between review and confirmation.

For additional layout checks set `GIGPRESS_DATES_LAYOUT=1`. Set `GIGPRESS_DATES_AXE=1` with `axe-core` installed to scan the scheduling screens at 320 and 1280 pixels in the extended run. An existing screenshot directory can follow the session path. Keep local session files and screenshots out of Git.

### Rescheduling acceptance

Keep the same session and follow the twelve independent shows with scripts disabled and enabled. Check a blocked date, recovery from an invalid offset, correction, cancellation, confirmation across pages and Undo from private history. Confirm the ten-day move again, cancel a fourth show and mark two others sold out. Both original listings and all four calendar subscriptions are checked at each stage. Check the original local times, the absence of a time on the fourth performance and each public status. Each history button describes its own move. The private `tour-snapshot` command reads the owned fixture directly and compares saved data with the original rows.

Set `GIGPRESS_MOVE_LAYOUT=1` to check 13 widths from 320 to 1440 pixels. Set `GIGPRESS_MOVE_AXE=1` with `axe-core` installed to scan the seven rescheduling screens. See [calendar subscription acceptance](PUBLIC-BROWSER.md#tour-calendar-subscription-acceptance) for the additional calendar client check.

### Listing builder acceptance

Start a fresh default browser fixture with WordPress 7.1.5 and PHP 8.3. It includes a synthetic editor and subscriber. With Playwright and Chromium available, run the following command using the private session path from the start command. The optional second argument is an existing screenshot directory.

```
rtk proxy node tests/compat/listing-builder.cjs /private/tmp/gigpress-browser-XXXXXX/session.json /private/tmp/listing-screenshots
```

The test uses the disposable editor to publish real shortcode blocks on the loopback site. It checks keyboard search and removal, live preview ordering, delayed and failed responses, native form submission, clipboard access and refusal, private presets and unchanged anonymous pages. It checks 320 and 1440 pixel layouts. Stop the fixture after the test, including on failure. The compatibility matrix runs the listing test on the same site as the public listing and calendar builder tests.

### Calendar builder acceptance

Start a fresh browser fixture with WordPress 7.1.5 and PHP 8.3 using the start command above with the updated version. Use its private session path. With Playwright and its Chromium browser available to Node, run

```
rtk proxy node tests/compat/calendar-builder.cjs /private/tmp/gigpress-browser-XXXXXX/session.json /private/tmp/calendar-screenshots
```

The optional second argument saves cropped views at 1440, 375 and 320 pixels. Set `CHROMIUM_PATH` to use an existing compatible Chromium executable. The test adds synthetic artists to the loopback fixture, compares the preview with an anonymous download, and checks keyboard navigation, search, reset, delayed and failed responses, a removed selection, unsaved settings and JavaScript-disabled forms. It also checks combined filters and the saved preset lifecycle. The original anonymous URL must still return 26 events after changing the saved selection to zero matches and deleting the preset. It simulates clipboard outcomes to avoid changing the system clipboard. Run the separate settings smoke case for an actual save and database read-back. Stop the browser fixture after the test, even on failure.

### Feeds regression checks

- At 1440px and 375px, activate the Feeds link with Enter. Check the focus outline on the heading and tab through the scope, filters, URL, shortcode, copy buttons and Past shows to include field. Try a longer button label such as “Öffentliche Kalenderadresse in die Zwischenablage kopieren”. The button should wrap without widening the page.
- In an isolated test browser, use a pending promise for `navigator.clipboard.writeText`. Activate Copy URL twice. Expect one write of the entire URL, a disabled button and no early success message. Resolve the promise and check that the button is enabled and the status announces success.
- Reject a second write and simulate an unsuccessful legacy copy. Expect the full URL to remain selected, manual copy instructions and an enabled button. Repeat with the Clipboard API absent and a successful legacy copy.
- Check server validation by submitting a negative history limit to `options.php` in the fixture, bypassing native number validation for this check. The error should name **Past shows to include** and the saved value should remain unchanged.
