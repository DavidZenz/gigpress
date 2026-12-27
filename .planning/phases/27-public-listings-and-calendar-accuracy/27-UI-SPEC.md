# Phase 27 interface contract

December 27, 2026 · [Approved decisions](27-CONTEXT.md)

## Design system and components

Keep the theme’s typography and colors, bundled layout rules, existing dates, headings, status text, link focus and spacing. Reuse the information row in the main listing and block, the related time item, and the sidebar date line. Use a short inline timezone label. No new picker, icon, script or third-party component.

| State | Visible result |
| --- | --- |
| Explicit timed show | Retain the configured clock format. Follow it with a readable name and event-date offset such as **20:00 New York time (UTC−04:00)**. Show both offsets in start-to-end order if they differ. Distinguish explicit UTC from a show following the site. |
| Site time or unknown clock | Preserve existing site-time output including the sidebar layout. For an unspecified time show dates alone. Midnight remains a real clock. |
| Dates and menus | Keep the local date on the ticket. Retain the show through the final local day. Keep visitor links, date counts, limits, grouping and empty recovery usable. |
| Active or sold out | Preserve normal links for eligible shows. Retain Sold Out and calendar access for sold-out shows. |
| Cancelled | Show **Cancelled** and **Download cancellation (iCalendar)** where calendar actions are offered. Suppress add-to-Google and ticket actions. Preserve status on small screens. |
| Owner templates | Retain clock-only data and add separate values for authors opting into the label. Keep the theme’s own markup, even with partial overrides. |

## UI considerations

Labels are text, inherit the existing type scale and use natural wrapping. Use existing theme contrast, link decoration and focus indicators. Preserve text order, including for assistive technology. Keep an unambiguous offset on the page even with scripts or CSS disabled. Do not rely on a tooltip, color or the browser timezone. Inspect at 320 CSS pixels and desktop width with keyboard navigation. Leave existing private forms and action labels intact.

## Checker sign-off

The contract names all four public surfaces, status states, narrow layout, template compatibility, text content and script-free access. No registry imports. Verify the rendered states against this contract before closure.
