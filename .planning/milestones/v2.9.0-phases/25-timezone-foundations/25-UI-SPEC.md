# Phase 25 interface contract

December 27, 2026 · Native WordPress administration · [Decisions](25-CONTEXT.md)

| Surface | Required behavior |
| --- | --- |
| Venues and inline venue creation | Label the control **Default timezone**. Offer WordPress site time, UTC and named choices. Explain that changes affect future shows. Preserve the selection and connect invalid input to a field message. |
| Add a show | Place **Show timezone** with the clock. Default to the selected venue. A missing default means WordPress site time. Offer the venue, site or a named override without requiring scripts. |
| Edit and Copy | Show the saved choice. Changing the venue alone keeps it. Applying another zone preserves the local date and clock. |
| Preview | Show the effective zone and offset for the actual date, with UTC and site dates for timed shows. Include the last day when different. Keep an untimed performance date-only. Include a keyboard-accessible preview action that cannot create records. Invalidate stale previews when inputs change. |
| Errors | Name the invalid date or zone, explain a skipped or repeated time and give a correction. Associate messages with controls and preserve all other fields. Never substitute a silent fallback for an invalid named input. |

Use the native WordPress form table, labels, descriptions, buttons and notices. Follow existing spacing, system fonts and focus treatment. Wrap long names, allow controls to shrink at 320 CSS pixels and keep help text legible. Preview feedback must be available to assistive technology. No new public templates, custom picker dependency or browser timezone inference.
