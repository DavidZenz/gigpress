---
phase: "24"
slug: rescheduling-and-calendar-continuity
status: passed
reviewed: "2026-12-26"
score: 23/24
needs_human_review: false
---

# Phase 24 interface review

The [interface specification](24-UI-SPEC.md) and [approved decisions](24-CONTEXT.md) guided a review of Shows, the native rescheduling forms and private history. The [browser checks](../../../../tests/compat/rescheduling.cjs) exercised the installed package on both WordPress lines with scripts off and on.

| Pillar | Score | Observation |
| --- | ---: | --- |
| Copy | 4/4 | The preview counts ready and skipped shows, identifies conflicts, and gives a local deadline. An entirely blocked selection explains how to recover. Results distinguish skipped, failed and restored dates. |
| Visuals | 4/4 | Each performance has a heading with ID, artist and venue. The date comparison identifies the two endpoints, local time or absence of a time. Dependent rows display a common group number. |
| Color | 4/4 | Standard WordPress primary actions and notices use text for every outcome. The action area has a visible keyboard outline. No tested contrast rule failed. |
| Typography | 4/4 | Native headings and labels remain readable, including the long accented venue name. Multi-day dates and the original local times stay legible in both layouts. |
| Spacing | 4/4 | The two date columns stack on narrow screens. Buttons wrap without clipping. All tested panel widths stayed within the viewport. |
| Experience design | 3/4 | Keyboard users can jump to the actions. Invalid input points to its error. Each history button describes its own move. Large selections still require scrolling to inspect every row. |

## Keyboard and layout

- Seven screens covered entry, invalid input, blocked dates, a ready review, moved results, history and restored results. At 320, 375, 414, 520, 600, 782, 783, 842, 960, 1024, 1041, 1280 and 1440 CSS pixels, both script modes on both installations produced 364 layout checks. There were no duplicate IDs, missing input labels or measured panel overflows.
- With scripts enabled, axe-core 4.11.0 scanned the rescheduling panel at 320 and 1280 pixels on each installation. The 28 scans reported no violations of the configured WCAG A and AA rules through 2.2. Narrow and wide screenshots were also inspected.
- Activating **Jump to actions** with Enter focused the actions. Tab then reached **Move 3 shows**. Correction retained the offset and direction. Cancellation returned to the exact checks across two pages. History reopened the correct operation. After a successful restore, the button to undo that move was gone.
- In supplemental two-tab checks, changing one of two linked shows during review left both in place and moved the independent show. A later cancellation protected both linked shows from Undo while the independent show returned to its original dates. Both public pages reflected those outcomes.

## Limits

The [installed rehearsal](24-ZIP-ACCEPTANCE.md) used Chromium 145.0.7632.6. The checks cover rendered controls, keyboard behavior and automated rules. They do not establish screen-reader speech, every browser engine or every translation.
