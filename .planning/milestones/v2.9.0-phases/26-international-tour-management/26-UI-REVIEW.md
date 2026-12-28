---
phase: "26"
slug: international-tour-management
status: passed
reviewed: "2026-12-27"
score: 23/24
needs_human_review: false
---

# Phase 26 interface review

Compared the [interface contract](26-UI-SPEC.md) with the nine panels in [the browser test](../../../../tests/compat/international-tours.cjs). The site uses Europe/Vienna and the browser uses Pacific/Auckland. The organizer works with New York and London venues and a show in site time.

| Pillar | Score | Evidence |
| --- | ---: | --- |
| Copywriting | 4/4 | A gap names the affected date and zone and stays visible during correction. The 23-column warning states the affected count and explains how the receiving site interprets those shows. |
| Visuals | 4/4 | Native WordPress controls and notices match the existing forms. Side-by-side move and bulk comparisons stack in the same reading order at narrow widths. |
| Color | 4/4 | Labels distinguish current and proposed values, invalid clocks, conflicts and skipped rows without relying on color. The loss warning remains visible beside the checkbox. |
| Typography | 3/4 | Separate lines and tabular digits keep local offsets and UTC dates aligned. Long labels in a collapsed native select can still truncate at 320 px. The review shows the full venue and timezone in wrapping text. |
| Spacing | 4/4 | The file picker and timezone template now fit the panel at 320 px. Review tables wrap long timezone names. No checked panel or control exceeded its viewport. |
| Experience design | 4/4 | Keyboard users can correct a date, compare changes, undo them, map a file and recover after requesting a lossy download. Changing a filter clears the previous acknowledgment. |

## Browser and keyboard evidence

- The [reproduction guide](../../../../tests/compat/README-international-tours.md) covers the test accounts and private capture option. With JavaScript off and on, each run checked entry, one correction, scheduled dates, bulk choices, bulk comparison, moves, CSV upload, mapped review and export. The layout pass covered 320, 375, 600, 782, 783, 1024 and 1280 CSS pixels on WordPress 7.1.5 with PHP 8.3 and 7.0.9 with PHP 8.6. For each run, 9 panels × 7 widths × 2 modes gave 126 panel checks.
- Scoped axe-core 4.11 checks on the enhanced panels reported no violations under the selected WCAG A and AA tags through 2.2 at 320 and 1280 px. The layout pass checked form bounds, duplicate IDs and label associations. Screenshot inspection led to the corrections in `8b9d22c`. Captures used synthetic content and stayed outside the repository.
- The final keyboard pass checked Tab from venue to timezone to clock and from the preserving download to the acknowledgment and classic download. Enter submits forms. Space selects shows, rows and acknowledgment. Refusing an unacknowledged download retains the artist filter. Both installed WordPress lines repeated the flow in the [rehearsal](26-ZIP-ACCEPTANCE.md).
- After Undo, each saved link opened the same show ID with the original first and last dates. The single-show preview agreed with all six expected UTC instants. The unspecified show retained no clock.

## Limits

These observations cover the changed English administration panels in Chromium. They leave screen-reader announcements, other browser engines and translations unmeasured. Public listings and calendar clients have separate acceptance criteria in later phases.
