---
phase: "29"
slug: publication-controls
status: passed
reviewed: "2026-12-29"
score: 23/24
needs_human_review: false
---

# Phase 29 interface review

The [interface contract](29-UI-SPEC.md) calls for a safe first action, explicit publication, visible state and separate WordPress article controls. The [browser checks](../../../../tests/compat/publication.cjs) cover the real editor, shared directories, Shows and a signed-out visitor. The [installed results](29-ZIP-ACCEPTANCE.md) cover both supported WordPress lines.

| Pillar | Score | Observations |
| --- | ---: | --- |
| Copywriting | 4/4 | **Save draft**, **Publish now** and **Update public show** distinguish the three actions. The form explains who can see drafts. The success notice reports the saved state. A separate notice explains when an article remains in draft. |
| Visuals | 4/4 | The two save areas use existing WordPress button styles. The primary action appears first. The list identifies visibility separately from **Sold Out** or **Cancelled**. |
| Color | 4/4 | Visibility and permission messages use words. Measured contrast for the changed save actions was at least 4.93 to 1 in the default scheme. |
| Typography | 3/4 | Native WordPress fonts and labels remain consistent. At 320 pixels the contributor explanation wraps to four lines in English. |
| Spacing | 4/4 | The action area wraps. Its sticky positioning switches off at 480 pixels and below so that it does not cover fields on a small screen. All visible form controls fit at every tested width. |
| Experience design | 4/4 | Tab moves from saving to publishing. Enter in a time field saves privately, even for a publisher. A published entry offers one public update action. An obsolete editor tab cannot undo publication. |

## Browser and keyboard observations

- On the contributor account, direct visits to Artists, Venues and Tours show the private-entry instructions. The edit URL for an established public record displays the restriction without offering an edit form. These checks caught an order-of-loading error on Artists and Venues, corrected before final verification.
- A contributor prepared a sold-out show with a new artist, venue and WordPress article. A publisher checked its date, price, seconds, timezone and article ID, saved by pressing Enter, then published. A different browser context checked the result after each change. The article still returned HTTP 404.
- Both a native **Preview time** submission on a public show and a later **Update public show** succeeded. Following cancellation, Trash and Undo restored the cancelled show. The calendar URLs continued to identify the original event.
- In the server-side [entry tests](../../../../tests/compat/publication-entry.php), an author could keep another user's linked draft without seeing its title. Settings, custom capabilities and loss of publication access all changed which actions were allowed.

## Measurements

The optional [layout and axe checks](../../../../tests/compat/ADMIN-BROWSER.md#shared-draft-and-publication-acceptance) ran during review on WordPress 7.0.9 and 7.1.5 with PHP 8.3.38. Chromium used viewport widths of 320, 375, 414, 480, 481, 520, 600, 782, 783, 842, 960, 1024, 1041, 1280 and 1440 CSS pixels. New, draft and published views passed each width with scripting both enabled and disabled, for 180 combinations. The installed suite repeats the 320 and 1280 pixel checks on the final ZIP.

Axe-core 4.11.0 reported no violations on 12 scans of the editor at 320 and 1280 pixels with scripting enabled, using WCAG A and AA tags through 2.2. It left contrast incomplete. A separate check used computed foreground colors and the nearest opaque background for each element on both sites.

| Text | Contrast ratio |
| --- | ---: |
| Visibility and instructions | 8.80 to 1 |
| Save draft and Update public show | 5.61 to 1 |
| Publish now | 4.93 to 1 |
| Publication confirmation | 15.47 to 1 |
| Edit saved show | 6.37 to 1 |

The measured action buttons were 40 CSS pixels tall. This review covers the English interface in Chromium with the default WordPress colors. Screen-reader announcements, translations, other browser engines and custom admin styles remain unmeasured.
