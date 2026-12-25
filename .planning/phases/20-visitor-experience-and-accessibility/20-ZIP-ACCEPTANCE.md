# Phase 20 installed package checks

The [rehearsal](../../../docs/releasing.md#rehearse-locally) used a clean checkout of `08ddb0338d30c015fc0e3e4686883a3ef87cd8a1`. Version 2.7.0 was substituted only in temporary builds. The plugin and the published upgrade baseline remain 2.6.0.

| Artifact | Size | SHA-256 |
| --- | --- | --- |
| ZIP | 574,623 bytes, 124 files | `17718465ed6c0df0e7d83475c6172c13d676d267d06ad2396ddecf8019863c5c` |
| Manifest | 124 file digests | `dfdd42ea48d0a6cbce51d2a45c1117733d77942117bcafcf2f881b1cc9007cd2` |

## Package identity

The [candidate verifier](../../../tools/release/candidate.py) compared both builds byte for byte. Two more builds from the same Git commit produced the same ZIP and manifest. An independent comparison checked the ZIP integrity, every path, each manifest digest and the source bytes with the temporary version changes. No tests, release scripts or planning files were in the installation. Rebuilding the original Phase 17, 18 and 19 packages confirmed that this build retains all 115, 119 and 123 of their respective paths. The only addition since Phase 19 is `lib/visitor-filters.php`.

WordPress 7.0.9 and 7.1.5 on PHP 8.3.38 loaded separate, read-only installations extracted from the rehearsal ZIP. Both installations matched all 124 manifest entries inside the running WordPress container. Temporary test data used synthetic accounts and loopback-only sites. Both sites reported successful cleanup.

## Publish and share

On each site, Ubuntu Chromium with Playwright 1.58.2 ran the [visitor test](../../../tests/compat/visitor-filters.cjs). A writer with no show-management permission enabled the four filters, duplicated a block and published the pair alongside a filtered shortcode. After reopening, moving and saving the blocks, an earlier URL still applied to the original block.

Two signed-out browser contexts used the page without JavaScript. One selected a tour in the shortcode and used the keyboard to narrow a block to show 23. The other opened the saved link and saw the same selection. Back and Forward restored the result. Reset cleared only the chosen listing. Nested, dotted and repeated arguments survived, as did a neighboring listing’s invalid state. The [interface review](20-UI-REVIEW.md) covers keyboard, layout and accessibility checks.

## Calendar observations

- May 2032 showed 20 rows for one artist, tour and venue. The anonymous all-dates response contained exactly 24 events, including the ongoing show, a December 2031 show and the two most recent past shows. The earlier historical row and deleted show were absent.
- A valid combination with no dates returned an empty calendar. An unavailable choice exposed no subscription. Reset restored the calendar for both published artists.
- A sold-out show on June 2, 2033 moved to July 14, 2034 and was cancelled. The old month became empty. The same subscription URL returned the same UID with a higher sequence and cancelled status. The new month showed the cancellation.
- On both installations, a separate ICAL.js 2.2.1 parser read the active show 23, cancelled show 26 at sequence 1 and the empty selection. This checks calendar data. Live refresh in Apple Calendar and other desktop clients was outside this exercise.

## Independent comparisons

Two temporary scripts computed expected IDs from synthetic data, ran WordPress’s real shortcode and block parsers, compared the resulting primary show rows and rolled back the fixture changes. All 2,736 comparisons passed.

| Check per installed version | Cases | Outcome |
| --- | ---: | --- |
| Existing publishing | 648 | Four scopes, three sort modes, three layouts, six limits and three menu modes. The builder and authorized REST preview agreed on counts and the first five rows. Public IDs, order, date options, structured data and calendar links matched. |
| Visitor publishing | 720 | All 15 nonempty filter subsets across four scopes, three layouts, two date menu modes and two limits. Public IDs, ordering, exact subscription URLs and applicable period counts agreed. The author preview remained independent of visitor input. |

Each set of 720 included 384 date selections, 124 cases where a limit reduced the visible results and 50 valid empty intersections. In 384 additional out-of-scope artist checks per version the renderer offered recovery and returned no rows, structured data or subscription. The [public fixture](../../../tests/compat/visitor-filters.php) and [browser instructions](../../../tests/compat/PUBLIC-BROWSER.md#visitor-filters-and-subscriptions) provide ongoing regression coverage. The independent comparisons, parser and axe checks used local tools outside the plugin.
