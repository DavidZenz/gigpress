# Phase 19 · GigPress Shows editor

## Authoring

Find **GigPress Shows** by name in the WordPress inserter. Use a native calendar icon. A new block shows upcoming dates. A selected block provides a native inspector with three panels.

| Panel | Controls |
| --- | --- |
| Choose shows | Search artists, tours and venues. Keep chosen names visible during search with a keyboard-operable remove action. Empty groups include all. Show the 25-item boundary. |
| Display | Scope, date order, grouping, conditional artist order and optional positive limit. Label the limit per artist or total. |
| Date menu | Off, monthly or yearly. When enabled expose label, count and menu order. |

## Preview and recovery

Show the block name, matching and displayed counts, then up to five rows in public order. Include date, artist, venue and status. Explain when only the first five are visible. A compact, text-first schedule fits a narrow editor canvas. Preserve the public template outside the editor.

- On edits, clear previous rows and announce loading. Ignore late responses.
- Show a distinct zero-match state that confirms a valid empty schedule.
- Keep an unavailable selection visible, allow removal and explain that the listing needs correction. Display a retry action on load failure. Do not lock unrelated content.
- Avoid exposing settings, preset controls and raw server diagnostics.

## Presentation and interaction

Follow WordPress typography and color variables. Use system text, 13–14 px for supporting text, a stronger heading, and 4, 8, 12 and 16 px spacing. Use a restrained border and row dividers. Reserve the editor accent for controls and focus. Maintain readable text contrast, visible keyboard focus and textual status even without color. Wrap long names. Scope all styles to the block or its inspector. Use the canvas document provided by WordPress without parent DOM assumptions.

## Acceptance

Insert and select the block, choose by keyboard, remove by keyboard, change settings, retry a failed request and reopen saved content. Review the canvas and inspector at wide and narrow widths. Test a valid empty selection separately from an unavailable name. Confirm that editor scripts and styles stay off the public page.
