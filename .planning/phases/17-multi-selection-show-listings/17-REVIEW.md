---
phase: 17-multi-selection-show-listings
reviewed: "2026-12-24"
depth: standard
files_reviewed: 26
files_reviewed_list:
  - .github/workflows/compatibility.yml
  - README.md
  - docs/public-template-adoption.md
  - docs/releasing.md
  - lib/calendar-selection.php
  - lib/listing-selection.php
  - output/gigpress_shows.php
  - output/ical.php
  - readme.txt
  - templates/shows-artist-heading.php
  - templates/shows-list-empty.php
  - templates/shows-list-footer.php
  - tests/compat/PUBLIC-BROWSER.md
  - tests/compat/browser-bootstrap.php
  - tests/compat/calendar-builder.cjs
  - tests/compat/custom-csv.cjs
  - tests/compat/public-layout.php
  - tests/compat/public-listings.cjs
  - tests/compat/public-listings.php
  - tests/compat/updates/browser.cjs
  - tests/compat/updates/preferences.php
  - tests/compat/updates/site.php
  - tools/release/baseline.json
  - tools/release/candidate.py
  - tools/release/matrix.py
  - tools/release/test_release.py
status: clean
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
---

# Phase 17 implementation review

Reviewed the 26 changed project files from ae6ddae through ee345a6 against the [decisions](17-CONTEXT.md) and [interface contract](17-UI-SPEC.md). The [browser review](17-UI-REVIEW.md) records the theme and viewport measurements.

## Review results

- The parser rejects an invalid group before any row or count query. The same entity resolver serves calendars and listings. The helper also uses that selection. With 25 distinct IDs in each category, all eligible shows matched in both grouping modes. An additional member in any category stopped all three public paths.
- The row and period queries share the same joins, active selection, deleted-show exclusion and scope cutoff. A test at the exact expiry boundary returned the show for today and upcoming, and excluded it from past. A selected date affects visible rows while leaving the menu counts intact.
- Unlimited grouped output uses one ordered show query. With a limit, one query selects matching artists and a bounded query loads each group. A separate transaction added 100 unrelated artists to a one-matching-group example. The show-query count stayed at two. Sorting ends with numeric IDs in case artist names or show times tie.
- Both rendering modes use the same row template, status, tour and JSON-LD handling. Existing scalar variables still identify a single artist, tour or venue. The bundled footer uses the entire selection, including IDs hidden by a limit, and respects the subscription setting. A custom footer continues to own its markup.
- The upgrade fixture snapshots the 2.4.5 installation before the manual upload, then compares a second set of preferences created on 2.6.0. It uses the saved separator, mapping and date format on a new row and opens the saved calendar in the preview API. Neither action replaces the pending review.
- Compatibility CI retains read-only permissions. The release workflow and deployment environment are unchanged. The release validator requires the listing and browser checks and both preference results. A simulated browser failure failed the fixture job.

## Corrections during implementation

The default destination now falls back to the home URL when no current post exists. The invalid date test verifies a single date message. The separate Ubuntu check identified a native keyboard difference. Commit 593639f preserves the full keyboard path and asserts the resulting value on both platforms. Plan metadata now follows actual calls and dynamically resolved template slugs. All three plans passed structural, artifact, reference and key-link checks.

The first spreadsheet run exposed a reporting problem. A long JavaScript trace and the Python wrapper filled the six retained lines, hiding the cause. The new regression reproduced that loss before c9b2354. The runner now reserves room for the error, keeps up to four source locations, removes the checkout prefix and still excludes private fixture details. All 29 offline tests passed. No timeout, assertion or acceptance threshold changed.

On the upgrade sites, leaving the subscriber profile immediately after DOMContentLoaded sometimes triggered a WordPress profile error. Waiting for the load event alone also reproduced it. In 8300847 the test submits the login form by keyboard and waits for the profile’s jQuery ready handler before navigating. The profile error disappeared on single sites and networks on both WordPress lines. The test now requires a 403 for the subscriber and a visible rejection notice for the administrator. A separate login timeout recurred in the full matrix.

On a fresh network site, browser instrumentation showed a fully loaded login form, an invalid required field and no submission. WordPress runs a delayed focus handler. In six of twelve repeat visits the browser completed loading before that handler ran. Commit ee345a6 waits for focus before filling forms in scripted upgrade, calendar and CSV tests. All three now check native form validity before submitting. Script-disabled tests skip the focus wait. Six fresh upgrade sites passed with instrumentation. Four more sites passed through the original matrix runner at ee345a6 without instrumentation. The Ubuntu recheck also passed the calendar and custom CSV cases in both script modes.

One separate WordPress core issue remains visible in instrumented runs. After the deliberately invalid ZIP, the Plugins screen shows the failure message and core’s updates.min.js then tries to read an undefined card. In both tested core archives, wp-admin/js/updates.js assigns the card only on the plugin installation screen and reads it on line 719 after either branch. The verified retry returns to Plugins and starts a fresh request. The test checks the notice, the preserved installation and the successful retry. No change was made to WordPress core.

No unresolved GigPress code findings.
