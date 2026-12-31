# Phase 33 · Ticket Availability Foundations

December 30, 2026 · [Measurements](33-BASELINE.json) · [Research](../../../research/SUMMARY.md) · [Release](https://github.com/DavidZenz/gigpress/releases/tag/2.10.0)

## Starting point

The [2.10.0 workflow](https://github.com/DavidZenz/gigpress/actions/runs/52808849649) passed 131 checks at `7e1cf94`. Both downloads matched the reviewed build, GitHub asset digests and [new upgrade pin](../../../../tools/release/baseline.json). The ZIP passed integrity checks. Its 155 files matched the manifest, checkout and installed copies. The baseline command and all 53 offline release tests passed. The plugin remains at 2.10.0 with schema 1.9.

## Installed observations

WordPress 7.0.9 and 7.1.5 each ran on PHP 8.3.38, 8.4.29, 8.5.14 and 8.6.1. All eight sites returned the same results. The table shows which synthetic ticket fields appeared. The CSV columns report the ticket URL only.

| Upcoming show | Listing outside scripts | JSON-LD | RSS | All-dates calendar | 23-column CSV | 24-column CSV |
| --- | --- | --- | --- | --- | --- | --- |
| Active | URL, phone, price | URL, phone, price | URL, phone, price | Phone, price | URL | URL |
| Sold out | Phone, price | URL, phone, price | Phone, price | Phone, price | URL | URL |
| Cancelled | Phone, price | None | Phone, price | Phone, price | URL | URL |
| Draft | None | None | None | None | Absent | Absent |

A button alone cannot control a scheduled destination. [Template data](../../../../gigpress.php), the [structured offer](../../../../output/gigpress_shows.php), [RSS](../../../../output/feed.php), [calendar payload](../../../../lib/calendar-state.php) and [CSV query](../../../../admin/csv-export.php) each need explicit coverage. These are legacy observations. No timed sales feature existed in this version.

## Reproduction and limits

1. Download the pinned ZIP and manifest. Verify the pair, extract the package to the fixture result directory under `installed/gigpress` and use the checksummed WordPress archives. Run the [browser fixture](../../../../tests/compat/run.sh) with case `visitor`, target 2.10.0 and each WP/PHP pair. The runner compares the installed tree with the manifest.
2. On each disposable site, choose the first four active, published future shows ordered by date and ID. Use the fixture database to give each a unique ticket URL, phone and nonnumeric price marker. Leave one active, mark one sold out and one cancelled and set the fourth to an active draft.
3. Issue anonymous HTTP requests to the seeded tour shortcode page, `?feed=gigpress` and `?feed=gigpress-ical-all`. Search the HTML without scripts and the JSON-LD separately. Check the ticket URL column returned by `gigpress_csv_export_selection([], true, $with_zones)` for both modes. Stop the owned session in a finally block and require cleanup to pass.
4. This measures rendering and selection on fresh sites. It does not test saving via the editor, downloading CSV in a browser, a database upgrade, an actual provider or any future opening time. All eight owned sessions reported successful cleanup.

## Decisions for Phase 33

These recommendations are open for discussion. The existing management and publication permissions, external checkout, independent clocks and compatibility boundaries carry forward.

1. **Opt-in window.** Keep immediate availability by default. Allow an optional opening, closing, or both. Treat opening as inclusive and closing as exclusive. An absent close keeps the existing upcoming rule.
2. **Timezone.** Start with the performance zone, allow an explicit different zone and preview local time and UTC. Reject missing wall times and ask which occurrence to use for repeated times. Save the resolved instant.
3. **Early visibility.** For timed sales show the price and next opening on an eligible public show. Withhold the URL and box-office phone until eligible. Suppress purchase actions when sold out, cancelled or past. Do not copy restricted links into legacy exports.
4. **Changes.** Keep sale instants fixed when the performance or announcement moves. Flag conflicts for review. Require deliberate opt-in to a sale schedule on a new copy. Legacy shows without timing retain the established workflow.
