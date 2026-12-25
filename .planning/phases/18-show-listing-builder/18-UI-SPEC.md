# Listing Builder interface

[Approved decisions](18-CONTEXT.md) · WordPress administration · BUILD-01 through BUILD-05

## Layout and copy

Open **GigPress → Listing Builder** below Shows. Start with one heading and a sentence explaining where to paste the shortcode. Present **Choose shows** and **Display options** in the main column. Keep **Preview**, the shortcode and **My listing presets** within easy reach on the right. Stack in form order on narrow screens. Use native WordPress system typography, heading sizes, button colors, focus indicators, neutral borders and white panels with 16–20 px padding and 8–16 px gaps. Avoid fixed heights except scrollable option lists. Long labels and the read-only shortcode wrap. Keep a single primary action for copying.

## UI Considerations

- **Filters.** Label searchable artist, tour and venue checkbox groups. Include cities for venues. Show the unrestricted state, explain any within a group and every group used, and state the 25-per-group cap. Keep checked names visible through search, with keyboard removal and a no-matches message. Retain missing entries as unavailable for correction.
- **Display.** Default to upcoming, automatic date order, grouped in custom artist order, no limit, no date menu. Offer four scopes, date direction, custom or alphabetical grouping, a flat list, limit per artist or total and monthly or yearly menus with counts and order. Explain the effect of a visitor choosing a date.
- **Preview.** Announce updates politely, distinguish matches and displayed shows, and show up to five ordered dates with artist, venue and status. Explain zero results. While updating or after an error clear the code and disable saving from the preview. Keep a retry action. A late reply cannot replace newer results.
- **Publishing.** Provide a labeled field and Copy shortcode button. Announce success only after confirmation, select text for manual copy on failure and leave a native Update preview path with JavaScript off.
- **Presets.** Explain user and site privacy and the independence of existing pages. Offer explicit save, reopen, update, rename and confirmed deletion. Preserve the current form after a failed action. Use native labels, focus and translated messages.

## Verification

Check keyboard operation, narrow and wide layouts, empty and failed previews, recovery, stale responses, unavailable selections, successful and manual copy, and a no-script round trip against a real public listing. Verify the flow under an account that can manage shows without changing plugin settings.

### Edge cases

The UI probe identified empty, loading, failure, partial, long-text, overflow and zero/one/many states. The searchable checkbox group was reviewed directly. Empty groups stay unrestricted, a search with no hits keeps selected items, and a missing item requires removal. Long names wrap and scrolling preserves keyboard focus. A partially entered invalid limit clears output. Counts, sample size and the no-match message remain distinguishable for zero, one or many results. Empty preset lists allow saving a new name. Duplicate names keep existing records intact. Incomplete requests and clipboard errors provide a way to retry.
