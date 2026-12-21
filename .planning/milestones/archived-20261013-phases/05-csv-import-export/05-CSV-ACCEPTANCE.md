# CSV acceptance follow-up

On 2026-12-21 the JavaScript-disabled check (D-01) and the optional spreadsheet exercise passed. This closes the October waiver. The original [acceptance record](05-UAT.md) retains the observations made at that time.

## Import and export without JavaScript

Two isolated WordPress 7.1.2 sites ran PHP 8.3.38 on loopback. Playwright drove Google Chrome 159.0.8154.113 on macOS 26.6.2 in a fresh context with `javaScriptEnabled: false`. An inline script failed to change a test marker as expected. The checks used real HTML forms, keyboard events and browser downloads. No manual observation by a site owner is implied.

| Check | Observation |
| --- | --- |
| Layout at 1250 × 940 | The Import panel ended at 542 CSS pixels. Export began at 568. Both were visible, including **Apply filters**. |
| Keyboard access | Enter opened both the column reference and spreadsheet help. Space closed each disclosure. |
| Review | Each site started with 26 shows. Both rows were ready and the preview left the count at 26. |
| Confirmation | Two rows imported with no skips or failures. With the correction below, the response immediately showed 28 matches and included the new artist and tour. |
| Export | Applying the artist and tour together returned two matches. Each browser download contained the header and exactly two records. |

The initial run on `72716b2` exposed a stale export count until reload. GigPress had read the count and choices before processing the import. The fix processes the import first. The new `csv.confirmation_refreshes_export_count_and_choices` assertion failed alone before the fix and passed afterward, alongside all 17 other HTTP checks. The destination site used the corrected code. Both sites and their temporary volumes were removed.

## Spreadsheet round trip

1. On a fresh `csv-fixture` site, import two synthetic shows for Closeout Band at Closeout Hall on Closeout Tour. Use one active timed show and one cancelled multi-day show at midnight. Download the matching all-dates selection.
2. Use **LibreOfficeDev Calc 26.8.0.0.alpha0** in headless mode with an isolated profile. Import UTF-8 with comma separators and double-quote text delimiters. Set every column from 1 to 23 to Text and disable formula evaluation and special-number detection.
3. Save as XLSX and inspect the worksheet. Export the sheet as a UTF-8, comma-delimited CSV with double-quoted text. Re-import that file into Calc with the same settings. Both workbooks stored every nonempty value as a string and contained zero formula cells.
4. Upload the saved CSV through review and confirmation on the second site. Filter by the same artist and tour and download again.

All 23 headers and 46 data fields survived both conversions. Values included `00100`, `+00012`, `+43-1-555-0100`, literal `=2+2`, `Zażółć 東京 🎟, "quoted"`, `00:00:00`, the end date and both statuses.

| File | SHA-256 |
| --- | --- |
| Source GigPress download | `b57416f5b6724e963c0d8e856a6327f2020bd66889da867c9ec30f7441c56132` |
| CSV saved by Calc | `a35b0cc03a88d624f72882db097f78103f21c22b060d06abf945b03caad2ddc4` |
| Destination GigPress download | `b57416f5b6724e963c0d8e856a6327f2020bd66889da867c9ec30f7441c56132` |

Calc serialized the same field values differently. The two GigPress downloads matched byte for byte. These observations apply to the specified text import in this build of Calc. Excel, other clients and direct opening were outside this test.

Reproduce the disposable sites with [the CSV fixture guide](../../../../tests/compat/CSV-BROWSER.md). Use separate start and stop sessions for each site.
