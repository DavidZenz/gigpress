---
phase: "31"
slug: scheduled-announcements
status: passed
reviewed: "2026-12-30"
---

# Phase 31 interface review

The [interface contract](31-UI-SPEC.md) covers eight Shows surfaces. Review included the native forms, their rendered states on a local WordPress 7.1.5 site and the [installed announcement workflow](31-ZIP-ACCEPTANCE.md) on both supported WordPress lines.

| Pillar | Score | Observations |
| --- | ---: | --- |
| Copywriting | 4/4 | Schedule announcement, Postpone announcement and Cancel announcement distinguish the publishing decision from the performance status. Review names the changed show and gives the group total separately. |
| Visuals | 4/4 | A distinct deadline panel sits above performance details. The postponement review labels both the old and new times. Rows show the exact ID, artist, venue, date and clock. |
| Color | 4/4 | Alerts, selected counts, current and proposed values and confirmation results have text labels. The primary action uses the standard WordPress admin color. |
| Typography | 3/4 | The local and UTC labels wrap legibly. At 320 pixels the closed native venue selector shows only the start of a long label. The confirmation shows the full name, city and ID. |
| Spacing | 4/4 | Inputs stack at phone width, and the longer deadlines, error text and actions remain in the viewport. The desktop layout uses the existing Shows margins and field widths. |
| Experience design | 4/4 | Space and Enter work for selection and confirmation. A user can correct a gap or choose an occurrence without checking the dates again. A jump link reaches actions below a long review. |

**Total 23/24.** No blocking issue remains.

## Workflow checks

- **E1 and E2.** An administrator selected 30 dates on three pages. A contributor could still copy a scheduled date but could not see the scheduling command or pending view. The gap retained all 30 selections. Neither radio button was preselected in the overlap.
- **E3 and E4.** The review showed eligible dates and the UTC equivalent. The result linked to pending groups and Shows. The table filter found 30 scheduled shows without ordinary edit checkboxes. The pending group could be reopened independently of its original review token.
- **E5.** The first version emphasized the 30-date group count above one venue change. The revised comparison names the one affected show, moves it to the top and displays the saved and proposed venue with the unchanged show timezone.
- **E6 to E8.** An unchanged deadline showed a correction. The later one appeared alongside the original. Cancellation explicitly left the single performance in drafts. The result identified each decision and supplied return links. The released group disappeared from the pending list.

## Measurements and scope

[Chromium](../../../../tests/compat/announcements.cjs) checked 12 screen states in each script mode at 320, 375, 480, 600, 782, 783, 960, 1024 and 1280 CSS pixels. No tested panel or control exceeded the viewport. The scripted run captured the 320 and 1280 pixel views and scanned the plugin panels with axe-core 4.11.0 using WCAG 2 A, AA, 2.1 A, AA and 2.2 AA rules. All 24 scans reported zero violations. The installed checks used the endpoint widths with scripts on and off.

These checks cover the tested panels in the default WordPress scheme. They do not establish accessibility conformance across browsers, assistive technologies or custom themes. Reproduce with the [browser procedure](../../../../tests/compat/ADMIN-BROWSER.md#scheduled-announcement-acceptance).
