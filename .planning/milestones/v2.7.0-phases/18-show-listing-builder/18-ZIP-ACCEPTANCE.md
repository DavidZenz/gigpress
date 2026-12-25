# Phase 18 · Installed package checks

On December 25, 2026 the isolated browser site loaded the temporary 2.7.0 ZIP built from `9d7b62b74e645db862c6eea7eb2800c3ab3721b9`. The disposable WordPress 7.1.5 installation used PHP 8.3.38. The fixture mounted only the extracted `gigpress/` directory as the plugin, read-only. The runner and synthetic data setup were outside that directory.

- Both builds yielded the same ZIP and manifest. Independent inventory, CRC and digest checks covered all 119 files before activation. A second comparison inside the running WordPress container confirmed that every installed file matched the manifest, with no extras.
- The [browser test](../../../../tests/compat/listing-builder.cjs) passed on the installed files. An editor published actual Shortcode blocks through WordPress. A signed-out visitor saw the previewed IDs and menu. Changing or deleting a saved listing left the original page intact.
- The additional checks below used disposable data and separate scripts. They supplement the repeatable [release checks](../../../../tools/release/matrix.py). The site and its volumes were removed after the checks.

## Independent comparison

Added seven artists to a synthetic site. Each artist had nine shows, including one deleted entry, an ongoing show, a cancelled show, a sold-out show and a pair tied on date and time. Custom artist positions included ties and differed from alphabetical order. The selected artists were submitted in reverse ID order with a tour and venue.

Computed eligibility and expected ordering in memory from the seed rows. Applied per-artist or total caps after sorting. For each combination, checked the full rendered list of IDs, the title when a menu was enabled, both preview counts and the first five IDs. All **648 combinations passed**.

| Variable | Tested values |
| --- | --- |
| Scope | Upcoming, today, past, all dates |
| Date order | Automatic, ascending, descending |
| Grouping | Custom artist order, alphabetical artist order, flat |
| Limit | Unlimited, 1, 2, 4, 5, 7 |
| Menu | Off, monthly, yearly |

## Selection boundaries

In Chromium, searches for unaccented names found entries containing Á, Ç and ü. Selected 25 names in each group and added a 26th in turn. Each over-limit selection emptied the shortcode and disabled saving. A search with no hits kept all the selected names available. Removing the extra name with the keyboard restored the previous code.

A preset reopened with all 75 choices and an identical canonical shortcode. The empty schedule remained copyable. Long names and controls fit at widths of 320, 375, 600, 782, 783, 1180, 1181 and 1440 CSS pixels. See the [interface review](18-UI-REVIEW.md) for contrast checks and the limits of automated testing.
