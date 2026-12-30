# Accept an international tour on the installed ZIP

The release matrix runs a disposable tour, a single-site upgrade and a network upgrade in each of `upgrade-7.1.5` and `upgrade-7.0.9`. Each job requires all three exercises. The two [publication jobs](README-publication-tour.md) follow a different 30-date tour from private import through a public cancellation. The local milestone check adds two subscribed clients to both journeys. It has no access to personal accounts. A passing server report alone leaves the client check open.

## What the two upgrade jobs prove

1. On a site upgraded manually from 2.4.5 to the pinned plugin, create twelve independent two-day performances using Multiple dates. Save the original IDs, a published block and a shortcode. Install the candidate via the native updater and verify every installed file.
2. Keep the same four feed URLs and read each twice after every step. The three broad feeds contain twelve tour shows and 26 unchanged controls. The artist-filtered feed contains exactly twelve. Compare each show with its own original UID for that route. The filtered feed uses the all-dates identities. Check sequence, status, UTC boundaries, the saved local clock and both published listings.
3. Set ten venue defaults. The old shows keep site time until an organizer copies the defaults. Nine instants change because Kathmandu already matches the fixed +05:45 setting. Export the 24-column CSV. All twelve rows must be recognized as existing on the source. Import it on the other single site, check the records and calendar and compare re-exported fields. Rows with equal date and time can sort differently by local ID.
4. Edit one zone, move three shows by two days and cancel one show. Undo each operation. In order the eleven stages must show **0, 0, 0, 9, 0, 1, 1, 3, 3, 1, 1** revisions. Only the cancellation stage shows a cancelled event. The repeated read must never create a second copy.
5. The separate single-site and network upgrades exercise a rejected ZIP and retry. Each site must keep its 26 original shows on each of upcoming, all dates, stable and filtered. That gives 78 distinct UIDs and 24 reads per site over the three observations. The two pending import reviews then create one draft each. Check the same URLs twice more for eight further reads per site. Keep the earlier preference, relationship, published override and activation checks.

## Run both subscribed clients

Start at the repository root in a clean checkout. Use the [local rehearsal prerequisites](../../docs/releasing.md#rehearse-locally), including working Playwright and Chromium. The example uses Python 3.13 with timezone data and Docker with local bind mounts. Keep the temporary directory outside the checkout.

```sh
work=$(mktemp -d)
mkdir -m 700 "$work/observations" "$work/reference"
python3.13 -m venv "$work/venv"
"$work/venv/bin/python" -m pip install vdirsyncer==0.21.0 khal==0.14.1 icalendar==7.3.3
docker build --iidfile "$work/image" tests/compat/calendar
export GIGPRESS_TOUR_IMAGE=$(cat "$work/image")
export GIGPRESS_TOUR_PYTHON="$work/venv/bin/python"
export GIGPRESS_TOUR_REPORTS="$work/observations"
export GIGPRESS_CALENDAR_PYTHON="$GIGPRESS_TOUR_PYTHON"
export GIGPRESS_CALENDAR_DIR="$work/reference"
python3 -B tools/release/candidate.py --rehearse 2.10.1 --jobs 3 --output "$work/candidate"
python3 -B tests/compat/calendar/verify.py "$work/candidate/compatibility.json" "$work/observations" --save "$work/clients.json"
python3 -B tests/compat/calendar/verify_publication.py "$work/candidate/compatibility.json" "$work/observations" --save "$work/publication.json"
python3 -B tests/compat/calendar/verify_reference.py "$work/candidate/compatibility.json" "$work/reference" --save "$work/vienna.json"
```

For a rehearsal, use a version higher than both the checkout and the published baseline. To test a committed release candidate newer than the baseline, omit `--rehearse 2.10.1`. For a cached run add `--cache DIRECTORY` to the candidate command as described in the release guide. The last two environment variables enable the [earlier four-feed check](PUBLIC-BROWSER.md#tour-calendar-subscription-acceptance) in both visitor jobs. The last command checks 16 profiles, one per WordPress version, script mode and route. Each must have four stages with two refreshes and twelve shows. The revision totals must be 0, 3, 6 and 10. Run all three verifiers from the tested revision. To replay retained evidence, replace each input directory with its saved JSON array and omit `--save`.

For a focused diagnosis, run `bash tests/compat/updates/run.sh 7.1.5 8.3 tour` or `bash tests/compat/updates/run.sh 7.0.9 8.6 both`. The first stops before the separate import. The second includes both upgrades and reimport. To reuse an existing rehearsal, set `GIGPRESS_CANDIDATE_DIR` to its absolute output path and `GIGPRESS_TARGET` to its version. Otherwise the standalone fixture builds a temporary candidate. Use a fresh private observations directory for every run. Existing results cannot be overwritten.

## Read the evidence

### Scheduled tour

Before the announcement, each profile shows only the already public performance. At the deadline the same subscription gains 30 shows. Moving one and cancelling another changes one displayed entry each time. The cancellation stays visible. Across ten stages, two clients, two zones, two WordPress lines and two refreshes per stage, require **160 refreshes and 2,080 displayed events**. The verifier derives the expected instants independently from the venue timezones. It matches the candidate revision, ZIP, manifest, stage history and reader versions. A missing profile or a duplicate blocks acceptance.

### Upgraded tour

Each profile subscribes to the same loopback artist-filtered URL for all eleven stages. Each stage requires two successful refreshes. The two clients, two zones and two WordPress lines yield **176 refreshes and 2,112 displayed events**. The first observation records all twelve rows. Later observations retain only changed rows plus totals, cancellation and duplicate counts. The verifier checks the ZIP and manifest digests, the installed tour, every displayed date, clock and status, and both sets of reader versions. It also accepts the saved JSON file in place of the observations directory.

| Local show on July 15 at 20:00 | UTC | Los Angeles | Auckland |
| --- | --- | --- | --- |
| Vienna | July 15 18:00 | July 15 11:00 | July 16 06:00 |
| London | July 15 19:00 | July 15 12:00 | July 16 07:00 |
| New York | July 16 00:00 | July 15 17:00 | July 16 12:00 |

The [reference rows](updates/tour-data.cjs) use fixed offsets at each boundary. They include real midnight, an untimed two-day show, two 23-hour spans and two 25-hour spans. The fixture starts in 2027 and advances to a year with the same transition weekends after the first show expires. Readers display inclusive all-day ends and minute precision. The feed and local calendar storage checks retain seconds and verify the exclusive date boundary.

### Reader behavior and cleanup

- **khal** reads a fresh local database synchronized with a read-only HTTP source. The adapter can assign its own local IDs. The browser independently checks every public UID and revision on the original feeds.
- **Thunderbird** runs as an unprivileged user in a network-isolated container under Xvfb. A local relay preserves the same URL inside the guest. Each GET requests the current calendar body from the anonymous fixture without redirects. The test selects All Events and reads the Title, Start, End and Status cells through the accessibility API. It requires two identical table reads after each request. The image uses Debian's packaged Thunderbird. Record the observed version and local image ID. A missing column or changed client behavior requires investigation.
- **Limits** include manual refresh cadence, the synthetic filtered feed and two display timezones. This check makes no claim about third-party polling schedules, HTTP caching, email invitations or other readers.

Retain the checked JSON, exact manifest and compatibility report together with the source commit. The tests discard browser sites, generated profiles and virtual desktops. After review, remove the private reference profiles, temporary rehearsal directory and any dedicated test image you created. Clear the exported variables or close the test shell. Keep calendar bodies, UIDs, private URLs, databases and credentials out of version control.
