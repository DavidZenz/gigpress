# Bulk editing interface

## UI Considerations

Follow the existing WordPress Shows page. Use its system typography, blue primary action, neutral secondary buttons, visible focus and inline notices. Keep Trash visually separate. Use the native 8, 12, 16 and 24 pixel spacing rhythm. All essential steps use standard links and POST buttons.

1. **Shows and Selected shows.** Place “Edit selected shows” alongside selection controls. Link to “Bulk edit history” even on empty results. Explain how to select at least one row when necessary.
2. **Edit selected shows.** Show the count and six labelled choices. Default to “Keep unchanged”. Explain “Set” and “Clear”. Offer existing venues and active tours with distinguishing details. Never offer Clear for status or venue. Identify invalid values in words and retain valid input. Use “Review changes” and “Cancel”.
3. **Review changes.** Give the 15-minute limit, a count and each show number, artist, date and time. Label current and proposed values. Mark changes in text and visually. Call out unchanged and unavailable shows. Provide “Confirm changes”, “Edit choices” and “Cancel”. A correction invalidates the old review.
4. **Bulk edit results.** Distinguish changed, unchanged, conflict and failed counts with row-level reasons. Show “Review failed shows” only while eligible. Explain which verified changes can be undone and when recovery expires. Keep “Undo changes” distinct from Trash. Give separate outcomes after restoration. Return to Shows with original filters.
5. **Bulk edit history.** Show the operator’s own unexpired results with time, counts and a way to reopen each. Explain the 24-hour window, the empty state and how to recover from an expired link.

## Verification

Run the installed task using keyboard and with scripts disabled on both supported WordPress lines. Check accessible names, headings, focus, meaningful labels, unique IDs, long ticket strings, readable changes without color, no page overflow at 320 CSS pixels and no browser errors. Test the return path after a status change hides a row. Do not rely on a dialog, hover, JavaScript or a disappearing notice for Undo.
