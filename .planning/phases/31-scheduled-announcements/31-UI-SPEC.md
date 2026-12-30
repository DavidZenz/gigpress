# Phase 31 interface contract

December 30, 2026 · WordPress administration · [Decisions](31-CONTEXT.md)

## Design system

Build on Shows, publication reviews and existing field labels. Use system typography, inherited WordPress heading sizes, regular and semibold weights, admin colors, visible keyboard focus and the existing 4, 8, 12 and 16 pixel spacing. Keep one primary submit per form. Put the common announcement time above the local dates. No new dependencies, scripted countdown, icons or animation.

## Surfaces

- E1 · Shows table with publication dropdown, selection checkboxes across pages, schedule button and pending announcements link.
- E2 · Announcement form with date, time and timezone dropdown, validation errors and radio choice for repeated times.
- E3 · Schedule review list of eligible and skipped shows with announcement deadline, confirm button and back link.
- E4 · Pending announcements list with counts, times, change venue and postpone buttons, an empty state and return link.
- E5 · Edit form for one scheduled show with venue dropdown, proposed changes, review and submit button.
- E6 · Postpone form with old and new date, time and timezone, review and confirm button.
- E7 · Cancel announcement review with dates, warning and confirmation button.
- E8 · Saved result notice with a link back to Shows and pending announcements.

## Copywriting Contract

| Surface | Normal state | Empty, error and recovery |
| --- | --- | --- |
| Shows | Add **Scheduled** to Publication and **Schedule announcement** beside **Publish selected drafts**. | Require checked IDs. Keep the **Pending announcements** link available with no selection. |
| Timing | Label the announcement date, time and timezone. Give the site default a concrete name or offset. | Retain invalid input and selection. Explain a skipped time or list both occurrences with UTC offsets and UTC instants. Require a future instant. |
| Review | Show local choice, UTC offset and UTC equivalent, exact IDs, artist, venue, dates, local clocks, status, eligible count and exclusions. | Explain each exclusion. No confirmation for zero eligible rows. Leave safely without saving. |
| Pending | List deadlines and member counts. Identify the selected group and show each date. | Explain when nothing is pending. Reopen current details after expiry or a concurrent change. |
| Changes | **Review changes** compares a scheduled performance with the proposal. Postponement shows both deadlines. | Keep every other date and the current deadline visible. A stale change requires fresh review. |
| Cancellation | **Cancel announcement** explains that shows remain drafts and performances continue. | Keep the announcement if the user goes back. Distinguish cancellation of the announcement from performance status. |
| Result | Confirm the count, decision and deadline where applicable. Offer pending announcements and Shows. | Never report a write as successful if its transaction failed. |

## UI Considerations

- Check zero, one and several selected dates and pending groups. Only the publisher sees scheduling controls. Never infer an entire tour from a partially checked page.
- Server-rendered, labeled, keyboard-operable controls work with scripts off. Leave the last screen available during native navigation. Show a result only after the server verifies the write. A second submission cannot apply it again.
- Use explicit text and alert or status semantics. Preserve corrections. Empty, expired and denied states offer a safe return without showing another user's review.
- Keep long local and UTC labels, excerpts, names, errors and action rows within the content width at 320 CSS pixels. Preserve labels on narrow layouts, a logical tab order and visible focus.

All 49 applicable probe states across eight surfaces are covered by the [validation plan](31-VALIDATION.md).
