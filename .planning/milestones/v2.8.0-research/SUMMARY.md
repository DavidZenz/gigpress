# Project Research Summary

GigPress 2.8.0 · Show Management and Tour Scheduling · December 26, 2026

## Key Findings

Start with the exact shows an administrator chose. Use those IDs for preview and confirmation. A filter may match different shows by the time the administrator presses Apply. Preserve existing show rows when moving dates and create ordinary independent rows for new dates.

| Phase | Evidence from 2.7.1 | Recommendation |
| --- | --- | --- |
| 21 · Advanced Show Management | A two-artist request with 24 expected shows returned all 25 visible rows and a warning. A single ID worked. The list rendered ten checkboxes on page two. | Share filter conditions between counts and pages. Track explicit selections separately. Make invalid choices easy to correct. |
| 22 · Bulk Editing | The existing Trash operation records prior status for each successful row. Its Undo record cannot recover a price, venue or tour. | Review each difference, recheck current values and retain reversible changes per show. Keep single-row actions independent. |
| 23 · Multiple-date Scheduling | Single-show preparation can create related records. CSV already identifies a duplicate by artist, venue, date and time. | Generate and validate all dates without writing. Check duplicates again on confirmation, then return independent show IDs. |
| 24 · Rescheduling and Calendar Continuity | Moving by 168 hours shifted the local time at both Vienna clock changes. The plugin preserved all three event identities through cancellation and a move. | Move by calendar days, preserve the original IDs and compare actual refreshed events and public pages. |

## Implications for Roadmap

The proposed order avoids separate selection, preview and date implementations. Phase 21 supplies a reliable list and selection. Phase 22 supplies safe confirmation and Undo. Phase 23 adds finite date generation and collision checks. Phase 24 applies those checks to existing rows and verifies the whole workflow on an upgraded site.

Create twelve dates, move three, cancel one and mark two sold out. Check six changed and six unchanged shows plus unrelated controls. The block, shortcode and eligible calendar events must reflect the intended changes without editing the page or replacing subscription links.

## Evidence and limits

High confidence in the existing behavior. On WordPress 7.0.9 and 7.1.5 with PHP 8.3.38, all 471 administration list assertions passed on each site. A synthetic calendar check saw revision numbers 0, 0, 1, 2 and 2 for active, sold out, cancelled, moved and refreshed. The sites were removed. The public 2.7.1 package matched all 124 files. The 32 offline release tests passed with both the current and proposed previous-version pins.

Selection lifetime, limits, conflict policy, Undo duration and handling of repeated local hours require design decisions. Performance at archive scale, client refresh behavior and the 2.8.0 upgrade must be measured during implementation. No runtime or dependency change is proposed.

## Sources

- [Technology choices](STACK.md) links to the WordPress, PHP, accessibility and iCalendar references.
- [Administrator workflows](FEATURES.md) covers precedents, scope and the end-to-end exercise.
- [Integration points](ARCHITECTURE.md) traces the existing code and the proposed sequence of changes.
- [Acceptance risks](PITFALLS.md) describes failure cases and evidence for each phase.
