---
phase: "22"
slug: bulk-editing
status: passed
reviewed: "2026-12-26"
score: 23/24
needs_human_review: false
---

# Phase 22 interface review

Reviewed the [interface specification](22-UI-SPEC.md) on installed rehearsal builds from `0b55b27`. The two sites used WordPress 7.0.9 and 7.1.5 on PHP 8.3.38. The [browser fixture](../../../../tests/compat/bulk-editing.cjs) exercises an administrator's real forms with keyboard input and scripts both disabled and enabled.

| Area | Score | Evidence |
| --- | ---: | --- |
| Copywriting | 4/4 | Explicit Keep unchanged, Set and Clear choices. Blank Set explains the correction. The comparison labels each value and the report distinguishes conflicts from failed writes. |
| Visuals | 4/4 | Each performance has a numbered heading with artist, date and venue. Related values stay together when the comparison stacks. The result names the restored value after Undo. |
| Color | 4/4 | The emphasized value uses the WordPress palette and a text label. A color change alone carries no decision. The scoped contrast scans passed. |
| Typography | 4/4 | System fonts, WordPress headings, labelled controls and wrapped URLs fit at phone and desktop sizes. Screen-reader labels distinguish the action and value for each field. |
| Spacing | 4/4 | A legacy width cap was removed after screenshot review. All six field rows now align. Controls fit their available space and the narrow layout stacks without horizontal page scrolling. |
| Experience design | 3/4 | The review survives loss of list caching, cancellation restores filters and checks, and history remains reachable even from an empty list. Reviewing hundreds of selected shows still requires a long page. |

## Checks and limits

- The installed test compared shows 2 and 26, corrected a blank price, revised an amount, cancelled and checked the same filters and selected IDs. It then confirmed a status change and a long ticket URL. Both shows disappeared from the original filter. History reopened the result and Undo restored the cancelled and sold-out states and original ticket details.
- In the two-tab exercise, a price change on show 26 after review produced one conflict. Only show 2 changed. Undo for the first operation preserved the newer price. Undo for the second tab restored the original details.
- Supplemental Chromium checks covered editor entry twice, comparison, result, history and restored result at 320, 375, 414, 520, 600, 782, 783, 842, 960, 1024, 1041, 1280 and 1440 CSS pixels. Both script modes ran on both sites. All 312 panel and control layout probes passed. No duplicate control IDs or browser errors were observed.
- Axe-core 4.10.3 checked the bulk panel for WCAG A and AA rules through 2.2 at 320 and 1440 pixels in the script-enabled sessions. All 24 scans returned zero violations. The same native form workflow completed separately with scripts disabled. The [acceptance guide](../../../../tests/compat/ADMIN-BROWSER.md#shows-administration-acceptance) documents the repeatable browser checks.

These checks cover Chromium with synthetic schedules. They do not measure screen-reader speech or establish conformance across all browsers.
