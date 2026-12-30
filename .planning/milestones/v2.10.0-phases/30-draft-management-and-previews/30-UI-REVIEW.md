---
phase: "30"
slug: draft-management-and-previews
status: passed
reviewed: "2026-12-29"
---

# Phase 30 interface review

The [interface contract](30-UI-SPEC.md) covers seven surfaces in WordPress administration. The [browser checks](../../../../tests/compat/publication.cjs) use a contributor, a publisher, a separate session for the contributor and an anonymous visitor. Both supported WordPress lines passed on the [installed candidate](30-ZIP-ACCEPTANCE.md).

| Pillar | Score | Observations |
| --- | ---: | --- |
| Copywriting | 4/4 | Publication and performance status have distinct labels. Copy as draft explains what happens to the original and the article. CSV labels repeat the choice and outcome. |
| Visuals | 4/4 | The private preview has its own heading and a route back to Shows. It uses the public listing structure without working event links. The review and history use the existing WordPress action and result layouts. |
| Color | 4/4 | Text identifies the state, exact count, exclusions and recovery actions. Contrast checks used the default admin scheme. |
| Typography | 3/4 | WordPress fonts and explicit local times remain readable. Extremely long unbroken names take several lines on a phone. They no longer clip the summary or push actions offscreen. |
| Spacing | 4/4 | The controls, long names, time descriptions and recovery links fit the tested widths. The next action stays in the normal page flow on small screens. |
| Experience design | 4/4 | A contributor can correct a copy, navigate selected dates, review the private listing, correct a file and find the drafts without scripting. A publisher can confirm the eligible count once and return to private results. |

**Overall score 23/24.** The line wrapping on very long names is the only deduction.

## Keyboard paths and recovery

- **Shows and copy.** Search, apply the visibility and status filters, check dates and change pages. A copied, cancelled date preserves the saved clock. Clearing the date gives a linked field error. Correcting it retains the private save action and suppresses post controls.
- **Preview.** Submit checked IDs and return to the same selection. A replay in another session or account cannot open that preview. Ordinary block, shortcode and calendar requests remain public-only.
- **Publication.** Review two exact dates and change one in another session. One publishes and one shows a reason for being skipped. Reopen the result in history. Server checks also cover empty selection, expired review, missing dates and a failed-only retry.
- **CSV.** Navigate a two-page file, omit one row, download the private correction report, map the corrected source and skip an existing row. See the draft-only export, then compare both file widths after publishing two dates. The live preview and native Apply filters path agree.

## Measurements and scope

The extended Chromium review used 320, 375, 414, 480, 481, 520, 600, 782, 783, 842, 960, 1024, 1041, 1280 and 1440 CSS pixels. At 320 pixels the uncorrected 298-pixel summary needed 1,042 pixels for one uninterrupted tour name. The corrected version wraps within 298 pixels. Checked the copy error, private preview, publication review, results, history, import choice, correction and export at phone width.

The extended checks exercised 14 screens at 15 widths in each script mode, or 420 combinations on each WordPress line. On WordPress 7.0.9 the local test applied the proposed wrapping rule before it was committed. WordPress 7.1.5 used the corrected plugin stylesheet directly. The installed ZIP then repeated the workflows at 320 and 1,280 pixels on both lines.

On each line, 28 scoped axe runs covered the 14 scripted views at the narrow and desktop sizes. No violations were reported for the selected WCAG A and AA rules through 2.2. A separate check compared text with the nearest opaque background in the default admin colors. It sampled 920 labels on the earlier line and 908 on the later line. The lowest observed ratio was 4.72 to 1. No sample fell below 4.5 to 1.

These checks cover the bundled interface and tested override. Browser automation and scoped axe checks do not establish conformance for every theme, translation or assistive technology.
