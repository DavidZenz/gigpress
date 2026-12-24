---
phase: "14"
slug: flexible-csv-imports
status: passed
reviewed: "2026-12-23"
score: 23/24
---

# Custom CSV import browser acceptance

Reviewed against the [UI specification](14-UI-SPEC.md) on a disposable WordPress site with Chromium 149.0.7827.55. The [browser test](../../../../tests/compat/custom-csv.cjs) checks the width of the import panel at 320px and 1280px. Local captures were used to inspect wrapping, step labels and comparisons.

| Area | Score | Observations |
| --- | --- | --- |
| Copywriting | 4/4 | The user sees the active separator, the five required fields, an explicit date choice and the session lifetime. A rejected date points to its source row and suggests changing the format or correcting the file. |
| Visuals | 4/4 | The standard WordPress primary action remains available for a native file. The custom route shows the steps, sample and labeled controls. Each review row expands to compare values. |
| Color | 4/4 | Current step, text labels, warning messages and keyboard focus remain distinct. Every row outcome has a written label. |
| Typography | 4/4 | Admin headings and body text use the existing type scale. Long phone numbers and quoted multilingual notes wrap inside the comparison table. |
| Spacing | 3/4 | At 320px all four steps fit in two rows. Wide samples require horizontal scrolling within the labeled region. The screen explains this, and the panel itself stays within the page. |
| Experience design | 4/4 | Duplicate assignments are correctable. Back preserves mapping and date choice. Empty reviews offer correction and cancellation. The import action specifies how many rows it affects across pages. |

## Interaction checks

- With JavaScript enabled, focus moved to the current step. The test corrected a collision, navigated to row 27, cancelled, and recovered from an empty comma-separated review by changing the date format.
- With scripts disabled, a keyboard user can change separators, review dates both ways, expand rows with Enter and Space, check the initially empty date confirmation and import two shows. Export then reported 28 shows, up from 26.
- The mobile step list was changed to a two-column grid and a trailing separator was removed from empty row headings. Rechecked both widths. See the [reproduction guide](../../../../tests/compat/CSV-BROWSER.md).

This check covers Chromium and standard WordPress controls. No screen-reader or cross-browser certification is claimed.
