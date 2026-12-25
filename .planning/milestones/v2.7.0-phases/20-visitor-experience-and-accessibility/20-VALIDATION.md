---
phase: 20
slug: visitor-experience-and-accessibility
status: validated
nyquist_compliant: true
wave_0_complete: true
---

# Phase 20 validation

All eight tasks passed. The [full results](20-RESULTS.json) identify the exact source, runtime pins and rehearsal artifacts. The [installed checks](20-ZIP-ACCEPTANCE.md) cover the additional comparisons and calendar client. The [browser guide](../../../../tests/compat/PUBLIC-BROWSER.md#visitor-filters-and-subscriptions) describes the repeatable visitor exercise.

| Task | Requirements | Verified outcome |
| --- | --- | --- |
| 01-01 | VISIT-01, VISIT-02 | The first implementation test failed five new assertions against the original renderer and passed classic isolation. The completed [shortcode checks](../../../../tests/compat/visitor-filters.php) exercised opted-in artist selection, independent form names and reset. |
| 01-02 | VISIT-01, VISIT-02 | Entity intersections, publishing scopes, fixed months, years, counts, limits and rejected or stale choices matched expectations. Nine public jobs each required 24 main visitor and two owner template assertions. |
| 02-01 | VISIT-01, VISIT-02 | The [builder](../../../../tests/compat/listing-builder.cjs) generated an ID, accepted an edited one, rejected invalid input and reopened the same private preset. Native and enhanced authoring worked. Nine administration jobs required 25 builder assertions each. |
| 02-02 | VISIT-01, VISIT-02 | A duplicated block got a separate ID. Reopening and reordering the blocks preserved the shared URL for the original listing alongside a shortcode. All 19 block assertions remained required in each public job. |
| 03-01 | VISIT-03 | Signed-out keyboard use worked without JavaScript at eight widths from 320 to 1280 pixels. The [interface review](20-UI-REVIEW.md) covers readable statuses, focus, long names, no matches, forced colors and the separate accessibility scans. |
| 03-02 | FEED-08 | The subscription retained the publisher’s remaining groups and visitor choices across dates. Tests covered disabled subscriptions, empty and unrestricted selections, the past cap, ongoing shows and stable UIDs. An explicit client refresh replaced the old date with a single cancellation. |
| 04-01 | VISIT-01, VISIT-02, VISIT-03, FEED-08 | The release matrix required both installed visitor jobs. Both also passed in local Ubuntu Chromium with Playwright 1.58.2. The public listing and both builders passed in the same Linux environment. The 32 release-tool tests, three session checks and five cleanup checks passed. |
| 04-02 | REL-11 | Two clean rehearsal builds and two additional builds agreed byte for byte. All 129 jobs and all eight separate diagnostics passed. Four upgrades, all 124 plugin file digests and both spreadsheet exports were independently checked. |

## Corrections and retests

- The initial empty-state date query hid alternative dates. Conditional counts now keep each eligible period available. A visitor can choose a new combination in one submission even when the previous combination has no shows.
- The accessibility scan initially identified a tour label as a column heading. A spanning data cell corrected the bundled visitor markup. Retests on both WordPress versions passed without incomplete checks.
- A manual sharing check reproduced a repeated parameter being dropped and a dotted name being changed. That could turn a sibling’s invalid duplicate into a valid choice. After 08ddb03, Apply and Reset retained both values and the original name. The PHP fixture now clears the raw query between independently simulated requests. All ten publishing cases passed 326 assertions on WordPress 7.1.5 and PHP 8.3.
- A focused package setup initially attempted to pull an image by local ID. Supplying the cached MariaDB image as the release runner does resolved the fixture setup. A supplemental text-sizing test stalled while adding a style tag with page scripts disabled. The replacement changed the test document’s CSS directly, retained the no-script setting and passed.

The diagnostic runner deliberately keeps its top-level release status at FAIL. Its exit code was zero with eight passing jobs and no missing or failed rows. Only the separate 129-job rehearsal produced the archived PASS report. The repository and upgrade baseline stay at 2.6.0.
