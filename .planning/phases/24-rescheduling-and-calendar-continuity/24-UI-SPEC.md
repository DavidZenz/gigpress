# Rescheduling interface

## UI Considerations

Follow the existing WordPress Shows and bulk edit forms. Use the system font, native buttons, the WordPress primary action and normal visible focus outlines. Keep 8 to 16 pixels between related controls. Stack the two date columns on narrow screens with visible headings. Wrap long artist and venue names. Communicate conflicts and outcomes in words.

1. From Shows or Selected shows choose **Reschedule selected shows**. Retain the checked set and show its count. Offer an earlier or later choice, a labelled day count, the site timezone, preview and cancel.
2. On input errors retain the entry and state the correction. Preview the old and new first and last dates with the time or explicit untimed label. Show the artist, venue and ID. Identify linked shows and why blocked groups will be skipped. Give an exact ready count and expiry. Offer correction, cancel and confirmation only for eligible rows.
3. Give keyboard users a way to jump to the actions. Keep IDs and proposed dates out of editable confirmation fields. Return to the original list or selection on cancel.
4. Distinguish moved, skipped, failed and restored dates. Explain how Undo handles later edits. Offer Undo for verified changes and recovery from private history after leaving the page. Display expiry, empty history and unavailable results explicitly.

## Checks

Exercise every essential action without scripts and again with scripts. Check labels, keyboard navigation, errors, focus, history, status announcements and horizontal overflow at narrow and desktop sizes. Public block, shortcode and calendar links remain unchanged.
