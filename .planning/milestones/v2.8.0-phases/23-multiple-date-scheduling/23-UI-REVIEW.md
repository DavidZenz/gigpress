---
phase: "23"
slug: multiple-date-scheduling
status: passed
reviewed: "2026-12-26"
score: 23/24
needs_human_review: false
---

# Phase 23 interface review

Reviewed the [interface specification](23-UI-SPEC.md) against both installed rehearsal sites. The initial and final builds at `5e05c2a` and `3769115` have identical ZIP and manifest bytes. The supplemental checks used those same bytes. The [Chromium exercise](../../../../tests/compat/multiple-date-scheduling.cjs) used WordPress 7.0.9 and 7.1.5 with PHP 8.3.38. The full workflow ran with JavaScript off and on.

| Area | Score | Evidence |
| --- | ---: | --- |
| Copywriting | 4/4 | The entry screen gives the date format and site timezone. Review names the ready count on Create and distinguishes skipped dates from corrections. Results identify saved, skipped and failed dates, explain private expiry and offer a retry for failures. |
| Visuals | 4/4 | Grouped details and a chronological list pair dates and venues with their outcomes. A time or venue override has its own text label. Results link to specific show IDs. |
| Color | 4/4 | WordPress primary and secondary controls distinguish actions. A colored edge accompanies the written reason for a conflict or time correction. Automated contrast checks passed. |
| Typography | 4/4 | Native headings, labels and descriptions remain legible. Long venue names, Unicode text and a long ticket URL wrap within the panel. Controls have unique IDs and labels. |
| Spacing | 4/4 | The revised grid keeps each radio with its label. Weekdays and field pairs wrap on small screens. At 320 pixels the date, status and Change button stack without horizontal scrolling. |
| Experience design | 3/4 | Each Change button describes its performance. The jump link reaches confirmation without tabbing through 100 rows. Checking every date still requires scrolling the full list. |

## Checks and limits

- A malformed individual date remained editable. A repeated date became a second performance after changing its time. Cancelling preserved the database. A 100-date review let the keyboard jump to the actions and cancel without saving.
- The weekly tour generated 12 two-day shows after one exclusion. The fourth performance used a different venue and an unspecified time. Those details survived a shared edit. Reopening results, changing its price and checking the next performance demonstrated independent editing. A second tab introduced a match and the first tab saved only the unmatched date.
- Seven screens covered individual entry, weekly entry, duplicate review, one-performance correction, full review, results and history. Each was checked at 320, 375, 414, 520, 600, 782, 783, 842, 960, 1024, 1041, 1280 and 1440 CSS pixels. That gives 364 combinations over both sites and script modes. The checks found no remaining overflow, detached radio labels, duplicate IDs or unlabelled form fields.
- With scripts enabled, axe-core 4.10.3 checked the scheduling panel at 320 and 1280 pixels on both lines. All 28 scans reported zero violations for the configured WCAG A and AA rules through 2.2. Screenshot inspection covered narrow and wide layouts. On 7.0.9 a separate Tab and Shift+Tab pass found no hidden stops in 240 visits across entry and review, including the native date and time segments.
- The [installed results](23-ZIP-ACCEPTANCE.md) also cover 100 saves and conflicting time changes. Browser checks used Chromium. Screen-reader speech, other engines and every possible translation were outside this exercise.
