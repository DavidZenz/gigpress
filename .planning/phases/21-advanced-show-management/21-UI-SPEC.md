# Shows interface

## UI Considerations

Keep the existing WordPress Shows screen, scope controls, row actions, notices and narrow-screen labels. Use system typography, WordPress buttons and familiar table styling. Preserve the active focus ring. Avoid horizontal page scrolling at 320 CSS pixels.

- Start with a visible show search, From and Through dates, and active, cancelled and sold-out checkboxes. Explain the exact number syntax, inclusive overlap and empty status choice.
- Let users expand artists, tours and venues. Give each group its own labelled search, selectable names, checked-name summary and empty message. State the 25-per-group limit. Keep a missing selection visible and removable.
- Show the filtered match count beside sort and page size. Separate the selection count and actions. “Select this page” and “Clear this page” refer to the displayed page. “Review selection” lists the actual show numbers and details. “Clear selection” removes all checks without removing filters.
- On a filter or scope change with a nonempty selection, warn how many choices would be cleared. Provide explicit proceed and cancel controls. Paging, sorting and page-size changes never prompt.
- Keep the existing Trash preview as a separate step. Preserve explicit sold-out and cancelled labels. Show a recovery action for an empty, invalid, expired or changed result.

## Verification

Complete the same task using normal form submissions and JavaScript. Check focus, screen-reader names, live counts, long names, no duplicate IDs, responsive rows and browser errors on both supported WordPress lines.
