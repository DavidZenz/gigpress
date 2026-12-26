---
phase: "21"
slug: advanced-show-management
status: passed
reviewed: "2026-12-26"
score: 23/24
needs_human_review: false
---

# Phase 21 interface review

Compared the [Shows interface](21-UI-SPEC.md) to the installed rehearsal ZIP built from `d8622aa` on WordPress 7.0.9 and 7.1.5 with PHP 8.3.38. The [browser checks](../../../../tests/compat/show-management.cjs) use a synthetic administrator and a writer without Shows access.

| Area | Score | Evidence |
| --- | ---: | --- |
| Copywriting | 4/4 | The number example, overlap guidance, group limit and named page controls make the search and selection rules visible. A filter warning states the count at risk and offers cancellation. |
| Visuals | 4/4 | The WordPress panel separates criteria, scope totals, match count and checked rows. Review retains show numbers, dates and explicit status labels. |
| Color | 4/4 | The Sold Out detail now uses the darker WordPress red. The lowest measured contrast of enabled visible text was 4.93 to 1 in the default scheme. The selected state has a checkmark as well as a background. |
| Typography | 4/4 | Labels, group legends, heading and screen-reader names identify controls. Very long artist and venue names wrap, including on removal buttons. |
| Spacing | 3/4 | All tested widths fit. At 320 pixels, expanding all three name groups requires substantial vertical scrolling. They start collapsed on an unfiltered list. |
| Experience design | 4/4 | Both submission modes support keyboard selection and removal, review and return, sorting, page size, cancellation and reset. The desktop and phone row controls meet the 24-pixel target test. |

## Checks and limits

The initial scan found a 16-pixel-high Trash target when actions wrapped and a Sold Out contrast ratio of 3.72 to 1. `9f56e58` corrected both. The installed regression now checks each row command and the alternating row’s status contrast. The first run of the stale-dialog test also failed. Repeating it after the fix preserved both newer checks.

- Each site covered the initial page, named groups, review, filter warning and reversed dates with and without scripts. Widths were 320, 375, 414, 520, 600, 782, 783, 842, 1024, 1041, 1280 and 1440 CSS pixels. All 240 layout probes fit.
- Axe-core 4.10.3 reported zero violations in 40 scoped scans at 320 and 1440 pixels. Native forms were exercised with JavaScript off. For scanning only, each native DOM was copied without application scripts and loaded with the scanner.
- For inconclusive contrast and table findings, checked rendered colors, eight scoped column headings, row headings, detail cell spans and seven visible mobile labels per row. Date and sort fields used dark text on white. Neither fixture logged a plugin PHP diagnostic or an uncaught page error.
- This covers keyboard behavior, DOM checks and headless Chromium. Screen-reader speech, other browser engines and alternate admin color schemes were outside the exercise.
