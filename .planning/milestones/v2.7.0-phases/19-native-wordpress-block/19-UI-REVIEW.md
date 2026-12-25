---
phase: "19"
slug: native-wordpress-block
status: passed
reviewed: "2026-12-25"
score: 23/24
needs_human_review: false
---

# Phase 19 editor review

Compared the [interface design](19-UI-SPEC.md) to real WordPress editor sessions. The [browser checks](../../../../tests/compat/shows-block.cjs) used an author who could publish a post and could not manage shows. A separate page test used an administrator. The [browser guide](../../../../tests/compat/PUBLIC-BROWSER.md) covers local execution and screenshots.

| Area | Score | Observed behavior |
| --- | --- | --- |
| Copywriting | 4/4 | The inserter names GigPress Shows. Choose shows explains empty groups and the maximum. Display distinguishes a total limit from a per-artist limit. The preview separates matches, displayed rows and the five-row sample. |
| Visuals | 4/4 | The calendar icon, sidebar panels and native controls fit the editor. The preview uses a heading, light dividers, text statuses and consistent date and venue positions. The public page keeps the existing templates. |
| Color | 4/4 | Text identifies cancellations, sold-out dates and errors. The minimum measured text contrast was 4.61 to 1 in the inspector and 7.33 to 1 in the preview. Keyboard focus was visible. |
| Typography | 3/4 | The preview uses system text with a stronger title, 14 px rows and 13 px metadata. The sidebar uses the compact 12 px WordPress help size, one pixel below the design’s supporting text range. |
| Spacing | 4/4 | Names wrap, including an accented name with a 72-character unbroken word. At a narrow width, the preview stacks each row. Neither the 248 px name picker nor the 258 px preview canvas scrolled horizontally. |
| Experience design | 4/4 | Keyboard selection, removal, retry, unavailable names and rapid updates worked. At 25 names, the last removal button received focus. Enter removed that name and focused the enabled input. The changed schedule survived publication and reopening. |

## Checks and limits

On WordPress 7.1.5, Chromium 151.0.7922.34 displayed the preview without horizontal overflow at 1440, 1120, 900, 782, 600, 375 and 320 CSS pixels. The two installed versions also passed the editor’s narrow-screen assertion and anonymous date navigation without JavaScript.

Axe-core 4.10.3 reported zero violations within the expanded GigPress panels and preview, with 21 and 10 passing rules respectively. Overlapping editor layers left its contrast check incomplete. A separate check compared rendered text and background colors in the default scheme. The lightest enabled help text used #757575 on white. The preview’s secondary text used #50575e on white. This review covers Chromium and keyboard use. Screen readers and other admin color schemes were outside the exercise.

WordPress logged a warning about global-styles-css-custom-properties-inline-css in the editor iframe. The warning appeared on a new post both with GigPress deactivated and after its reactivation on the same disposable site. No page script errors occurred.
