---
phase: "17"
slug: multi-selection-show-listings
status: passed
reviewed: "2026-12-24"
score: 23/24
needs_human_review: false
---

# Phase 17 browser review

Compared the [interface contract](17-UI-SPEC.md) to real WordPress 7.1.5 pages on PHP 8.3.38 with Twenty Twenty-Five. The [automated visitor exercise](../../../../tests/compat/public-listings.cjs) uses anonymous Chromium sessions. The [browser guide](../../../../tests/compat/PUBLIC-BROWSER.md) describes the fixture and how to capture both layouts.

| Area | Score | Observed behavior |
| --- | --- | --- |
| Copywriting | 4/4 | A valid empty period used the site’s empty message. An unavailable artist produced one status message identifying the affected filters. Only the valid selection retained its calendar. |
| Visuals | 4/4 | Flat listings showed the artist column. Grouped listings showed artist and tour headings without a redundant artist column. The single artist kept RSS and iCal. |
| Color | 4/4 | The theme supplied dark text on a light background. The cancellation used a contrasting badge and an explicit cancellation download. Links remained underlined. |
| Typography | 4/4 | The listing inherited the theme’s Manrope font. Table headings and stacked field labels retained their weight. No new web fonts or icon fonts were loaded by this change. |
| Spacing | 3/4 | At 320px the native submit button wrapped under the menu. Both controls and the long subscription label fit without horizontal scrolling. Retain the narrow-width check as the visitor controls expand in Phase 20. |
| Experience design | 4/4 | Keyboard selection, submission and reset worked in both script modes. The link still provided the full matching calendar after changing the visible period. |

## Direct observations

- The default browser fixture showed two rows, one month with a count of 26 and one subscription link. Selecting May showed all 26 rows. Reset restored two. The calendar contained 26 events and its URL never acquired a date or display limit.
- A second disposable site assigned one show to each of two additional artists and made a selected show span November 30 through December 25. At 1100px, the first two artists yielded November 2026 with one show and May 2032 with 24. At 375px the yearly counts agreed. At 320px the embedded and standalone today menus offered only November. The invalid page had no form, results or links. At 800px the single-artist table omitted the artist column.
- macOS Chromium 149.0.7827.55 and Ubuntu 24.04 ARM64 Chromium 145.0.7632.0 with Playwright 1.58.2 both passed the native form exercise. The Linux browser initially ignored the lowercase key for May. Commit 593639f uses the exact visible initials M and A, then Tab and Enter. It checks the value before submission, the URL after navigation and the returned rows. Three fresh Linux repetitions passed, as did the calendar builder and preset flow. A further Ubuntu run on ee345a6 passed the public listing, calendar and custom CSV browser tests with the autofocus correction. The custom import produced exactly the expected CSV bytes.

The review covers Chromium with JavaScript enabled at 1280px and disabled at 320px, plus the additional page captures above. The hosted Actions job runs after a push, pull request or manual dispatch. No calendar client refresh or screen-reader claim is inferred from these checks.
