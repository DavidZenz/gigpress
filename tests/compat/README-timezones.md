# Timezone acceptance

The release matrix runs [timezones.cjs](timezones.cjs) on both installed visitor sites, after the public counts, scheduling and rescheduling checks. It also exercises the venue form during native single-site and network updates. All records are synthetic. These tests deliberately create and change shows. Use only a disposable fixture.

## Organizer workflow

For a standalone check, use the browser dependencies in the [release guide](../../docs/releasing.md). From a clean checkout, run the following in a shell with Docker, Playwright and Chromium available. Set `COMPAT_CORE_DIR` to a directory of verified WordPress archives if needed. Repeat for WordPress 7.0.9.

```sh
(
    set -eu
    session=$(bash tests/compat/run.sh browser-fixture --action start --case visitor --wp 7.1.5 --php 8.3 | jq -er .session)
    trap 'bash tests/compat/run.sh browser-fixture --action stop --session "$session"' EXIT
    node tests/compat/timezones.cjs "$session"
)
```

Keep the session file private. The runner restricts access to the local fixture. No external calendar or service credentials are required.

The site uses Vienna time, the browser uses Auckland time and the venue starts in New York. Verify the following with JavaScript disabled and enabled.

- The venue and show forms fit at 320 CSS pixels. Keyboard focus reaches **Preview time**. The preview retains unsaved fields. Live preview requests exclude notes and inline venue details other than the timezone. An invalid nonce is rejected.
- At 20:00 on July 15, 2027 the New York show starts at 00:00 UTC on July 16 and 02:00 in Vienna. Updating the venue default leaves the show in New York. Reapplying London gives 19:00 UTC. Resetting to the site gives 18:00 UTC.
- Edit and Copy keep the saved choice. A skipped start and repeated end can be corrected from the keyboard. October 30 and 31 have different offsets in Vienna. The corrected copy preserves seconds and the inclusive end date.

## Preservation and failure paths

```sh
bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 --scenario hardening --case time-calendar
bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 --scenario administration-workflows --case all
bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 --scenario upgrade-preservation --case all
bash tests/compat/updates/run.sh 7.1.5 8.3 both
bash tests/compat/updates/run.sh 7.0.9 8.6 both
```

The PHP cases compare records before and after preview, rejection, partial failure and retry. They also cover half-hour transitions, an interrupted upgrade, existing edit and Undo approvals, and manual WordPress offsets.

The [native update fixture](updates/site.php) starts on the pinned legacy ZIP, installs the published baseline and uses WordPress’s plugin updater for the target. It checks every installed file against the corresponding manifest. Original rows, settings, pending import, calendar identities, UTC starts and user preferences must survive. The only schema differences accepted here are two empty timezone fields and the expected database version change. It also compares the values used to detect changes to each of the 26 shows, a bulk destination and a scheduled venue. The test then creates, changes and clears a named venue default.

When the checkout is still at the published version, the standalone update fixture uses a temporary version increment. A full `--rehearse` run uses the version supplied to the release tool. Neither run authorizes publication.
