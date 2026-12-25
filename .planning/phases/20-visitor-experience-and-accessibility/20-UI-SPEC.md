# Phase 20 · Visitor experience

## Authoring

Use a **Visitor filters** group in the Listing Builder and WordPress inspector. Use the same four native choices in publisher order, Artist, Tour, Venue and Date. All begin unchecked. Explain that only selected controls appear and the published selection still applies. Use the existing monthly or yearly settings for Date, monthly by default. Offer a generated, editable key in the builder with guidance for pasting multiple copies. Handle identity automatically in the block. The published page uses no editor assets.

## Public controls

Use a labelled GET form above each enabled schedule. Keep the **Filter shows** legend and labels visible. Each select starts with a clear unrestricted choice within the published schedule. Allow changes in any order. Keep **Apply filters** first and a **Reset filters** link beside it. Avoid automatic submission and focus jumps when changing a value. Reset should return to this schedule without clearing a neighboring one. Use the existing template hooks around the form.

## Presentation

- Inherit theme typography and colors. Use regular body text, heavier labels and a visible focus outline with at least 2 px offset. Keep underlines or a clearly distinct button shape for actions. Use WordPress components in the inspector and existing admin panels in the builder.
- Use 4–16 px equivalent gaps, controls with comfortable hit areas and a responsive grid. Stack at 320 CSS pixels. Wrap labels, feedback, long names and calendar text. Provide readable selection text when a collapsed select would truncate it.
- Keep the existing bundled narrow screen labels and explicit **Cancelled** and **Sold Out** text. Retain the site’s own override markup. Use a labelled calendar action with nearby text explaining the history policy and the scope of the page.

## UI Considerations

| Situation | Outcome | Verification |
| --- | --- | --- |
| Empty or no matches | Keep the form, current choices and Reset reachable. Explain how to recover. | Browser, no scripts |
| Loading and failure | A native page navigation performs Apply. Retain the existing author loading and retry states. An unavailable filter shows guidance without stale rows or links. | Browser and PHP |
| Partial and invalid input | Unselected fields use publisher defaults. Reject invalid names or keys before copying. A stale public value is recoverable. | PHP and author preview |
| Zero, one or many | Keep labels and limits consistent. Group fields by listing. Preserve calendar links for a valid selection with no visible dates. | Mixed-page and feed checks |
| Overflow and long text | Wrap selections and actions, preserve readable statuses, keep keyboard focus in view. | Desktop and 320 px |
| Subscription | Follow one exact selection. Connect the explanation to the action and honor disabled subscriptions. | Anonymous download and template assertions |

Check keyboard order, visible focus, accessibility names and layout on installed themes with scripts disabled. Inspect author controls in both editors as well.
