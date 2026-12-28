---
phase: 27-public-listings-and-calendar-accuracy
plan: "05"
subsystem: verification
tags: [wordpress, shows, timezones]
provides: ["Verify the installed visitor experience and compatibility suite"]
key-files:
  modified: [tests/compat/public-timezones.cjs, tests/compat/README-public-timezones.md, tools/release/matrix.py, tools/release/test_release.py, README.md, docs/public-template-adoption.md, docs/releasing.md, tests/compat/fixtures/public-clocks.php, tests/compat/run.sh, tests/compat/browser-bootstrap.php, tests/compat/public-calendar-times.php, templates/related.php, templates/shows-list.php, templates/sidebar-list.php, css/gigpress.css, tests/compat/hardening-calendar-identities.php, tests/compat/public-zone-revisions.php, docs/calendar-identity-migration.md, gigpress.php]
requirements-completed: [PUB-08, PUB-09, FEED-10, FEED-11, FEED-12, PUB-10]
completed: 2026-12-27
---

# Phase 27 plan 05 · Verify the installed visitor experience and compatibility suite

The [installed visitor case](../../../../tests/compat/public-timezones.cjs) publishes nine performances on a shortcode page, a Shows block, an actual sidebar widget and a post with related shows. Signed-out Chromium in Los Angeles with scripts disabled and Auckland with scripts enabled read the same advertised clocks. Keyboard navigation reached the cancellation downloads. `341e716` added the fixture and browser case. `4c4ad44` kept both halves of a short date range together at narrow widths.

[Release checks](../../../../tools/release/matrix.py) in `59164d6` and `c0b1c86` require 66 date and output assertions, 17 revision and paging assertions and the installed browser result. The three extra cases distinguish venue-only changes, copying a default and Undo. All 39 release unit tests and the [129-job rehearsal](27-RESULTS.json) passed against `7721422`. Both [extended layout checks](27-UI-REVIEW.md) used the same ZIP.

The [reproduction guide](../../../../tests/compat/README-public-timezones.md) and [theme adoption notes](../../../../docs/public-template-adoption.md#show-times-and-calendar-actions) in `657d022` document the local clock, day policy, actions, optional output fields and test commands. [Installation evidence](27-ZIP-ACCEPTANCE.md) includes the four upgrades, browser tests, spreadsheets and archive measurements.

## Deviations from plan

A visual check found split date ranges. Package review then found a repository-only relative link and six Google links with a malformed query flag. The first rehearsal was stopped. `3301073` made the migration guide self-contained. `7721422` corrected the flag and added regression assertions. The full rehearsal restarted in a fresh directory. Phase 28 retains the end-to-end tour and additional subscribed client.

## Self-Check: PASSED
