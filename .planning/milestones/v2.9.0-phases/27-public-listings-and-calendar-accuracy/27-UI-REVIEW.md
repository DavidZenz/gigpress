---
phase: "27"
slug: public-listings-and-calendar-accuracy
status: passed
reviewed: "2026-12-27"
score: 23/24
needs_human_review: false
---

# Phase 27 interface review

Compared the [interface contract](27-UI-SPEC.md) to the published [shortcode, block, sidebar widget and related shows](../../../../tests/compat/public-timezones.cjs) on the installed [test package](27-ZIP-ACCEPTANCE.md). The WordPress site uses Vienna. The browser uses Los Angeles without scripts and Auckland with scripts.

| Pillar | Score | Evidence |
| --- | ---: | --- |
| Copywriting | 4/4 | A city and event offset follow the advertised clock. The New York span names start and end offsets. Download cancellation (iCalendar) distinguishes the file from an invitation to add the show. |
| Visuals | 4/4 | The primary listing retains its date, venue, ticket and calendar hierarchy. The compact widget puts the explicit clock below the date. Related shows retain labelled details. |
| Color | 4/4 | Printed Cancelled and Sold Out statuses are visible without color. A focused cancellation link keeps its outline as it wraps. No new color dependency. |
| Typography | 4/4 | The theme supplies the typeface and configured clock format. The same compact time is visible across the four pages. Neither a placeholder nor a zone appears on the untimed dates. |
| Spacing | 3/4 | At 320 px a long date range and a DST label can occupy several lines. Each short end date now moves as a unit. The widget is dense on a full tour, but each row and action fits the tested width. |
| Experience design | 4/4 | Keyboard traversal reaches the download in each view with calendar links. Pressing Enter produces exactly one cancelled event. Active shows keep ordinary links. The widget retains its established ticket and status controls. |

## Browser and keyboard evidence

- The [fixture](../../../../tests/compat/fixtures/public-clocks.php) publishes nine shows for one artist. A registered WordPress Legacy Widget block renders the sidebar. A real associated page renders related shows. The shortcode and native dynamic block each select the same artist.
- The [layout run](../../../../tests/compat/README-public-timezones.md#read-the-schedule-as-a-visitor) checked 320, 375, 600, 672, 673, 1024 and 1280 CSS pixels with JavaScript off and on. WordPress 7.0.9 with PHP 8.6 and WordPress 7.1.5 with PHP 8.3 each passed 56 surface and width combinations. The [full matrix](27-RESULTS.json) repeated its required installed visitor workflow on both lines.
- Scoped axe-core 4.11 checks ran on the rendered GigPress content at 320 and 1280 px in scripted mode. No violations were reported for the selected WCAG A and AA tags through 2.2. The browser checked row widths, displayed clocks and statuses, link destinations and both short end dates. It used Shift+Tab, Tab and Enter to check cancellation downloads. No external calendar or ticket site was opened.
- Screenshot inspection exposed a split final date on a multi-day show. `4c4ad44` keeps a short end date together while allowing long owner formats to wrap. Both observed end dates fit on one line after this change at all seven widths. Captures used synthetic content and stayed outside the repository.

## Limits

These checks cover Chromium with the fixture theme and English labels. They do not measure screen-reader announcements, translations, custom owner CSS or how a separate calendar application displays an import. [Theme compatibility](../../../../docs/public-template-adoption.md#show-times-and-calendar-actions) is also covered by override and upgrade checks.
