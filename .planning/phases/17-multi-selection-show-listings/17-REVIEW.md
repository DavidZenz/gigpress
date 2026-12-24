---
phase: 17-multi-selection-show-listings
reviewed: "2026-12-24"
depth: standard
files_reviewed: 24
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

Reviewed the 24 changed project files from ae6ddae through 593639f against the [decisions](17-CONTEXT.md) and [interface contract](17-UI-SPEC.md). The [browser review](17-UI-REVIEW.md) records the theme and viewport measurements.

## Review results

- The parser rejects an invalid group before any row or count query. The same entity resolver serves calendars and listings. The helper also uses that selection. With 25 distinct IDs in each category, all eligible shows matched in both grouping modes. An additional member in any category stopped all three public paths.
- The row and period queries share the same joins, active selection, deleted-show exclusion and scope cutoff. A test at the exact expiry boundary returned the show for today and upcoming, and excluded it from past. A selected date affects visible rows while leaving the menu counts intact.
- Unlimited grouped output uses one ordered show query. With a limit, one query selects matching artists and a bounded query loads each group. A separate transaction added 100 unrelated artists to a one-matching-group example. The show-query count stayed at two. Sorting ends with numeric IDs in case artist names or show times tie.
- Both rendering modes use the same row template, status, tour and JSON-LD handling. Existing scalar variables still identify a single artist, tour or venue. The bundled footer uses the entire selection, including IDs hidden by a limit, and respects the subscription setting. A custom footer continues to own its markup.
- The upgrade fixture snapshots the 2.4.5 installation before the manual upload, then compares a second set of preferences created on 2.6.0. It uses the saved separator, mapping and date format on a new row and opens the saved calendar in the preview API. Neither action replaces the pending review.
- Compatibility CI retains read-only permissions. The release workflow and deployment environment are unchanged. The release validator requires the listing and browser checks and both preference results. A simulated browser failure failed the fixture job.

## Corrections during implementation

The default destination now falls back to the home URL when no current post exists. The invalid date test verifies a single date message. The separate Ubuntu check identified a native keyboard difference. Commit 593639f preserves the full keyboard path and asserts the resulting value on both platforms. Plan metadata now follows actual calls and dynamically resolved template slugs. All three plans passed structural, artifact, reference and key-link checks.

No unresolved code findings.
