---
phase: "15"
slug: import-profiles-and-conflict-management
status: passed
reviewed: "2026-12-23"
score: 23/24
---

# Phase 15 browser acceptance

Reviewed against the [UI specification](15-UI-SPEC.md) on disposable WordPress 7.1.2 sites using Chromium 148.0.7778.96. Inspected local desktop and 320px captures and tested the real controls using [the browser scenarios](../../../../tests/compat/CSV-BROWSER.md).

| Area | Score | Observations |
| --- | --- | --- |
| Copywriting | 4/4 | Profile storage, changed assignments, the selection across pages and report lifetime are explicit. The observed conflict compared 00100 with 00200 under the Postal code heading. |
| Visuals | 4/4 | Import actions stay on the existing screen. The original, interpreted and conflicting values each have a labeled column. A disclosure keeps optional profile controls out of the way. |
| Color | 4/4 | Text identifies every outcome. The WordPress focus outline, checkbox state and inline warnings remain visible. |
| Typography | 4/4 | Labels and table headings use standard admin styles. Leading zeroes, blank cells, non-Latin text and phone numbers retain their meaning. |
| Spacing | 3/4 | The review and mapping panels fit both widths. Long comparisons wrap at 320px and make the page taller. The sample table scrolls within its own area. |
| Experience design | 4/4 | A keyboard user toggled a row, navigated to the next page and back, and restored all choices. Without JavaScript, the user saved and reused a profile, reviewed a changed header, corrected a row, renamed and deleted the profile and downloaded both reports. |

## Additional checks

The [capacity test](../../../../tests/compat/selection-csv.cjs) used two fresh 5,000-row inputs without JavaScript. An empty selection left the count at 26. Selecting rows 2 and 27 changed it to 28. Selecting all in the second file changed it to 5,028. The fixture removed its services and volumes.

The first browser run caught a missing handler on the report route. Another run showed that profile management was hidden after a successful import. The corrected workflow passed on a new site. This review covers Chromium with keyboard and script-disabled operation. Other browser engines and assistive technology were outside the exercise.
