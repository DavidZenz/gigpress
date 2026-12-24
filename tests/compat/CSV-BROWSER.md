# Phase 05 CSV browser fixture

This fixture owns an isolated WordPress/PHP container, database, loopback port, session identity, generated administrator credentials, deterministic data, and cleanup. Its HTTP smoke runs authenticated multipart import checks and verifies the Import/Export and tour-conversion routes. It does not substitute for visual browser evidence, disabled-JavaScript review, export downloads, or a spreadsheet-client observation.

## Lifecycle

Run commands from the repository root. The supported fixture cell is WordPress 7.1.2 / PHP 8.3:

```sh
rtk proxy bash tests/compat/run.sh csv-fixture --action smoke --wp 7.1.2 --php 8.3 --case all
rtk proxy bash tests/compat/run.sh csv-fixture --action start --wp 7.1.2 --php 8.3 --case all
rtk proxy bash tests/compat/run.sh csv-fixture --action status --session <private-session-path>
rtk proxy bash tests/compat/run.sh csv-fixture --action check --session <private-session-path>
rtk proxy bash tests/compat/run.sh csv-fixture --action stop --session <private-session-path>
```

`smoke` starts the fixture, checks authenticated routes/actions and multipart behavior, then stops it even on failure. `start` retains the owned fixture and returns a loopback URL and private session path. `status` verifies ownership and reports WordPress/PHP/image identity. `check` repeats the HTTP assertions while retaining the fixture. `stop` removes only the owned Compose project and volumes; cleanup failure retains private recovery metadata.

The session JSON is stored with mode `0600` in a mode `0700` directory. It contains generated administrator and database credentials; do not publish it. The login is `browser-admin`; obtain its generated password locally with `rtk jq -r .password <private-session-path>`. The browser fixture is loopback-only.

## Browser routes and deterministic inputs

Open the `url` returned by `start`, then visit:

- `/wp-admin/admin.php?page=gigpress-import-export` for the stacked Import/Export screen, multipart upload, result details and retry affordance.
- `/wp-admin/admin.php?page=gigpress-artists` for tour conversion selection and preview.

Use the authenticated administrator credentials from the private session. Disable JavaScript in the browser itself before checking the stacked layout and accessible disclosures. Browser/version, operating system and fixture session belong in `05-BROWSER.md`.

Import inputs include `tests/compat/fixtures/shows.csv`, `tests/compat/fixtures/csv/import-records.php`, `tests/compat/fixtures/csv/empty.csv`, and `tests/compat/fixtures/csv/header-only.csv`. The automated smoke uses actual `multipart/form-data`; its imported row has the notes `Quoted, durable notes` and ticket phone `+1-555-0101`.

Export expectations are the established 23 headers in the existing order, selected all-dates/upcoming/past scope and row count, unchanged literal values, empty-selection no-download behavior, retained current choices, and explicit Reset restoring All artists / All tours / All dates. With JavaScript enabled, changing any filter must update the selected artist/tour/scope and server-computed matching count without an Apply filters click; Download CSV must use those current selections. With JavaScript disabled, the Apply filters button remains available as a server-rendered fallback. `tests/compat/fixtures/csv/export-literals.php` supplies formula-like Unicode notes, leading-plus phones, midnight, multi-day and legacy status `0` values.

Conversion fixtures in `tests/compat/fixtures/csv/conversion.php` cover exact-one `Existing Exact Artist`, new target `New Target Artist`, ambiguous `Ambiguous Artist`, independent `Independent Later Tour`, and active/trashed show relationships. Preview, Cancel, Confirm and retry observations must record before/after identifiers and outcomes.

The human reviewer downloads selected nonempty exports and inspects the file; the fixture does not assert a spreadsheet application. If one is exercised, record its actual name/version and only the observed text-import, save and re-import workflow. Never generalize that observation to direct-open safety.

Cleanup after observations:

```sh
rtk proxy bash tests/compat/run.sh csv-fixture --action stop --session <private-session-path>
```

## Custom CSV mapping

Use a fresh disposable site for each run. After starting it as above, run `rtk proxy node tests/compat/custom-csv.cjs <private-session-path> <temporary-export-path>` with Playwright available. An optional third argument names an existing local directory for desktop and 320px captures. Stop the fixture on completion, including after a failure.

The test uses a tab-separated schedule with repeated artist columns, quoted multiline notes, 26 rows and blank times. Check collision recovery, pagination, keyboard operation and cancellation. Use a comma-separated schedule to verify that a review with no ready rows offers no import button and that correcting the date format restores one ready row. With scripts disabled, test a semicolon schedule, wrong separator and recovery, ambiguous dates, return to mapping, invalid dates, a duplicate, a short row, midnight and literal values. The exported shows must match the native fixture.

Run `rtk proxy python3 -B tools/release/spreadsheet.py` to exercise three separate sites with automatic cleanup. The first two round-trip a native export through Calc. The third uses custom mapping. All three exports must match byte for byte. Run `rtk proxy docker run --rm --network none -v "$PWD:/workspace:ro" -w /workspace wordpress:php8.3-apache php tests/compat/csv-mapping.php` for parser checks alone.

## Import profiles, selection and correction reports

The custom browser run also checks the live selected count, preservation across pages, a profile saved without scripts, exact reuse, changed-layout repair, update, rename and deletion. It downloads the private correction report before and after confirmation, compares the two, checks the conflicting postal codes and imports a corrected row alongside an existing show. The baseline export is collected before that retry.

The spreadsheet release job runs this capacity check on a fourth disposable site after the three-site file comparison. To repeat it manually on a fresh site, run `rtk proxy node tests/compat/selection-csv.cjs <private-session-path>` with Playwright available. This test disables JavaScript and uses two uploads containing 5,000 ready shows each. Clearing the first selection must preserve 26 shows. Selecting source rows 2 and 27 must yield 28 shows. Clearing and reselecting all rows from the second upload must yield 5,028. Always stop the site afterward.

For database readback, run `rtk proxy bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 --scenario hardening --case import-preview`. This includes the legacy pending review, personal profiles, incomplete or stale selections, report ownership and expiration, and a venue change between preview and confirmation.
