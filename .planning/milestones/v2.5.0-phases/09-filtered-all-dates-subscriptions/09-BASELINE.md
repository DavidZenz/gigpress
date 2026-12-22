# Phase 09 calendar baseline

On December 21, 2026, all 64 assertions passed on WordPress 7.1.5 and PHP 8.3.38. The runner recorded `65cca24`. Only planning files differed from GigPress 2.4.5 (`5334dce`). The plugin stayed active in every case, with no plugin errors, fatal errors or menu warnings. These three cases measure existing behavior. Filtered all-dates subscriptions still need implementation and acceptance tests.

## Results

| Public publishing case | Passed | Behavior to preserve |
| --- | ---: | --- |
| `ical-contract` | 19/19 | Upcoming filters, legacy titles, event IDs, date and time handling, shared limit and concurrent reads |
| `ical-all-contract` | 38/38 | Site-wide membership, independent history cap, cancellation and reinstatement, shortcode, footer and unchanged public reads |
| `ical-query-evidence` | 7/7 | Bounded pagination, exact membership and ordering across a large archive |

The query fixture contained 6,100 shows. All 5,783 eligible rows were returned once across 58 pages and 57 page boundaries, with at most 100 rows per page. See the [assertions and query counts](09-BASELINE.json) and [fixture and checks](../../../../tests/compat/public-feeds.php).

## Phase 09 regression targets

- Keep the existing all-dates URL site-wide even with legacy artist, tour or venue parameters. Exercise new filtered links separately, including empty selections, invalid input and renamed entities.
- Verify that the [history limit](../../../../output/ical.php) ranks only matching past shows. Use the [two-artist example](../../v2.5.0-research/ARCHITECTURE.md#worked-acceptance-example) and repeat with more than 100 matching past shows, including tied dates and times.
- Compare event IDs before and after rescheduling, cancellation and reinstatement. Check existing subscriptions against the [identity migration rules](../../../../docs/calendar-identity-migration.md). Include a show moving between selections.
- Check link text and calendar titles for empty, single-event and multi-event subscriptions. Preserve site-owned templates and the existing shortcode without filters.

## Reproduce

Run from the repository root with the pinned Docker image available locally.

```sh
for scenario in ical-contract ical-all-contract ical-query-evidence
do
  rtk proxy bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 \
    --image-id sha256:8d801e7fb2d029f6c8c98c64e342bd20aff3e35eb0f7a6bb9b7cb303d126bfa4 \
    --scenario public-publishing --case "$scenario" || exit 1
done
```
