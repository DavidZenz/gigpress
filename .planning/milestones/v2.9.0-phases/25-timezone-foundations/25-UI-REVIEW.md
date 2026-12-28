---
phase: "25"
slug: timezone-foundations
status: passed
reviewed: "2026-12-27"
score: 23/24
needs_human_review: false
---

# Phase 25 interface review

Compared the [interface contract](25-UI-SPEC.md) with the venue editor, inline venue, Add, Edit, Copy and correction flows. The [browser checks](../../../../tests/compat/timezones.cjs) use a Vienna site, an Auckland browser and a New York venue.

| Pillar | Score | Evidence |
| --- | ---: | --- |
| Copywriting | 4/4 | **Default timezone**, **Show timezone**, **Use venue default** and **Preview time** distinguish each action. Clock errors name the date and zone, explain the skip or repetition and ask for another time. |
| Visuals | 4/4 | WordPress form tables, native selects, notices and status text match the existing editor. The site name stays in wrapping help text. No custom calendar popup is required. |
| Color | 4/4 | Each error includes text and a linked field. Measured ratios for changed text range from 4.85 to 16.67 against the rendered backgrounds. |
| Typography | 3/4 | Separate lines for local, calendar and site time make the date change visible. Long canonical timezone names can still take more than one line. |
| Spacing | 4/4 | Both forms fit at 320 pixels. The wide venue directory has a labeled, keyboard-focusable scrolling region. Space above anchor targets keeps corrections below the sticky Save bar. |
| Experience design | 4/4 | Keyboard entry, live updates and a native preview all reach the same result. Stale input returns to review. A failed live request preserves the draft and allows native confirmation. |

## Browser and keyboard evidence

- With JavaScript off, Tab moved from **Show timezone** to **Preview time**. Enter posted a preview and preserved unsaved notes. The correction link focused the hour selector. Type-ahead changed a repeated time and the copy retained its seconds. With JavaScript on, incoming updates showed the same dates. A bad nonce and a subscriber request each received HTTP 403.
- An early 320-pixel screenshot showed a 483-pixel form. After `aea6f9b` and `7011ccf`, screenshots at 320 and 1000 pixels showed the local clock, UTC date and site date on their own lines. The mobile venue form displayed the full site name in its description. An error for March 14 at 02:30 in New York identified the skipped time.
- The [installed test package](25-ZIP-ACCEPTANCE.md) at `11b9ca6` was exercised on WordPress 7.0.9 and 7.1.5 with PHP 8.3.38. The supplemental checks used an America/Phoenix browser and covered six states on each site. These were the venue form, a venue validation error, an untimed inline venue, a timed multi-day preview, a gap and an overlap. Widths were 320, 375, 414, 520, 600, 782, 783, 842, 960, 1024, 1041, 1280 and 1440 CSS pixels. All 156 checks passed for page and form width, visible control bounds, duplicate IDs and timezone labels and descriptions.
- Chromium 159.0.8154.113 and axe-core 4.11.0 reported no violations in 24 form scans at 320 and 1280 pixels using WCAG A and AA tags through 2.2. Axe left contrast checks incomplete. A separate measurement of computed foregrounds and opaque backgrounds gave 4.85 or higher for timezone help, 4.93 for the preview button, 5.53 for error text, 8.80 for preview text, 13.94 or higher for labels and 16.67 for the selectors.

## Limits

These checks cover the changed English administration surfaces in Chromium. They do not establish conformance in all themes, translations, screen readers or browser engines. Automated scans alone cannot confirm screen-reader announcements.
