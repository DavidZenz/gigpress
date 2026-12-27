# International tour acceptance

Test only with disposable data. The [release rehearsal](../../docs/releasing.md) runs [international-tours.cjs](international-tours.cjs) after the [timezone checks](README-timezones.md) on installed visitor sites for WordPress 7.0.9 and 7.1.5. Both must produce `international_tours_browser: true`. The browser uses Pacific/Auckland while the site uses Europe/Vienna.

## Reproduce the organizer workflow

Use Docker, jq, Node, Playwright and Chromium as in the release guide. Set `COMPAT_CORE_DIR` to the directory of verified WordPress archives if needed. Set `CHROMIUM_PATH` if using a system browser. Run from the repository root and repeat with `--wp 7.0.9`.

```sh
(
    set -eu
    session=$(bash tests/compat/run.sh browser-fixture --action start --case visitor --wp 7.1.5 --php 8.3 | jq -er .session)
    trap 'bash tests/compat/run.sh browser-fixture --action stop --session "$session"' EXIT
    node tests/compat/international-tours.cjs "$session"
)
```

Keep the session private. The test checks a 320 px viewport with scripts disabled and a 1280 px viewport with scripts enabled. Set `GIGPRESS_TOUR_LAYOUT=1` to exercise 320, 375, 600, 782, 783, 1024 and 1280 px in both modes. With `axe-core` available to Node, set `GIGPRESS_TOUR_AXE=1` to check each enhanced panel at the two extremes. Optionally pass a private screenshot directory after the session argument. Screen captures and credentials stay outside the repository.

1. From **Multiple dates**, enter four two-day shows. The New York end time at 02:30:17 on March 14, 2027 must block confirmation. The same local clock on March 28 is valid. Correct the first time, switch one venue to London and choose site time with an unspecified hour for the fourth show. Compare the offset and UTC instant at each timed boundary.
2. Select all four by keyboard. A venue-only edit keeps the London timezone. Choosing **Copy each destination venue’s default** changes two shows. Apply and undo, move all four by one local day and undo again. Open the saved show links and verify the original IDs, both dates, timezone choices, seconds and UTC instants.
3. Compare both templates. Map a semicolon file and inspect the two ready rows, one conflicting slot and one invalid timezone. Import the ready rows. Filter by artist and check that any previous acknowledgment clears. Compare the 24-column download to the acknowledged 23-column file, including the final line ending. Use Enter to submit and Space to select.

## Database and spreadsheet checks

```sh
bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 --scenario administration-workflows --case all
bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 --scenario csv-workflows --case all
python3 -B tools/release/spreadsheet.py
```

The [administration cases](international-tours.php) include a manual site offset, Lord Howe's half-hour change, end-date gaps and folds, an old six-field form, changed settings, linked moves, rollback and retry. The [CSV cases](csv-timezones.php) check native and mapped rows, duplicate identity, conflict labels, invalid values, filter changes and the server-side loss acknowledgment.

The spreadsheet check needs LibreOffice Calc on the path as `soffice`. It uses three sites for the original 23-column comparison, two for the [timezone fixture](fixtures/csv/release-timezones.csv) and one for the independent 5,000-row selection test. On the first timezone site, expect four imports, two invalid rows, one conflict and one unselected row. Calc must import every column as text, produce zero formulas and preserve all values through save and reopen. A fresh site must re-export the same bytes. The expected 24-column export SHA-256 is `3aff676d4da52d8e2cd01d9c11d5268af149b95c8b11a05aaac3abf823d3d05b`. The original 23-column digest remains pinned in the [compatibility baseline](../../docs/audits/2.4.5-validation.json).
