# Phase 19 · Installed package checks

The focused rehearsal used a clean Git snapshot of `a61151f0d5ec259f590f738f191e34444c45348c` with temporary 2.7.0 metadata. The two builds agreed byte for byte. The published plugin and upgrade baseline stay at 2.6.0.

| Artifact | Size | SHA-256 |
| --- | --- | --- |
| ZIP | 567,817 bytes, 123 files | `0adf70dd40272725e7d61255eb47a74c65f4125068248c0db7552149eaf29d8c` |
| Manifest | 123 file digests | `510bab9d8090e5bd612dc432c9c728ee720e3d466d27fd5bdb2f1df76faa7e79` |

The [candidate verifier](../../../../tools/release/candidate.py) checked the expected production paths, archive contents and source digests. Both sites used only the extracted plugin directory, mounted read-only. An independent comparison in WordPress checked every installed file against the manifest. No tests or development tools were inside the installed plugin. Rebuilding the prior two snapshots confirmed that the new package retains every previous file. The four additions since Phase 18 are `blocks/shows/block.json`, `blocks/shows/editor.js`, `blocks/shows/editor.css` and `lib/shows-block.php`.

## Author and visitor observations

The [installed browser exercise](../../../../tests/compat/shows-block.cjs) ran on WordPress 7.0.9 and 7.1.5 with PHP 8.3.38. Each line passed on macOS with Playwright 1.62.1 and in a local Ubuntu 24.04 x64 container with Playwright 1.58.2. The Linux browser used the same Playwright dependency as [CI](../../../../tools/release/setup-linux.sh). All sites were synthetic. Each run verified container and volume cleanup.

1. An author without Shows access inserted GigPress Shows using the WordPress inserter. The initial preview showed 26 matching and displayed shows, with IDs 1 through 5 in the sample. The name picker returned 25 of 32 artists, retained earlier choices across a failed search and handled a long Unicode label.
2. An empty tour produced a valid zero result. A missing tour remained removable and displayed no stale rows. A failed preview offered retry. Resolving an older request late did not change the new result.
3. Two artists, one tour and one venue matched 26 shows. A limit of two displayed three grouped rows or two ungrouped rows. Changing direction changed the order in the preview.
4. The author published two copies of the block beside a shortcode and reopened the post. Each saved block contained the listing choices. The raw content contained no rendered rows or previewed names.
5. A signed-out visitor with JavaScript disabled saw IDs 26 and 25 in all three listings. Selecting May 2032 in the first block, June 2033 in the second and June 2033 in the shortcode preserved the other choices. Resetting the first restored its two-row limit. The calendars and event markup were present. The editor script and stylesheet were absent.
6. An administrator changed show 26 from sold out on June 2, 2033 to cancelled on July 14, 2034. All three listings and date menus reflected the change. The post content and modification timestamp stayed identical.
7. A separate WordPress 7.1.5 page began with the empty Autumn residency tour. Adding show 10 to that tour through Shows made it appear on the public page and in the reopened editor. The saved page remained unchanged.

## Independent comparison

On each installed version, seven temporary artists each received nine shows. The cases included past dates, an ongoing show, today, tied future dates, a cancellation, a sold-out show, a deleted show and multi-day dates. Expected IDs came from sorting the synthetic records directly and applying the selected limit to each group or to the entire result.

| Dimension | Cases |
| --- | --- |
| Scope | Upcoming, today, past, all |
| Date order | Automatic, ascending, descending |
| Grouping | Custom artist order, alphabetical artist order, one list |
| Limit | Unset, 1, 2, 4, 5, 7 |
| Menu | Off, monthly, yearly |

All 648 combinations on each WordPress version passed, for **1,296 comparisons**. The editor REST response matched the builder’s counts and first five displayed rows. WordPress parsed the stored block and the generated shortcode. Both produced the full expected ordered IDs. Calendar links, structured data and date choices agreed. The temporary shows were rolled back.

An additional check on 7.1.5 selected 25 artists, 25 venues and 25 tours together. The expected 25 primary rows and first five preview IDs matched. All three searches found an accented name outside the current selection. Each lookup, preview and public renderer rejected a group of 26. The comparison used primary show rows because the detail row repeats the same show ID. Temporary names were rolled back.

See the [interface review](19-UI-REVIEW.md) for contrast and keyboard checks and the [browser guide](../../../../tests/compat/PUBLIC-BROWSER.md#native-wordpress-block) for the repeatable publishing test. The additional page, Linux and combination checks used local test scripts outside the plugin.
