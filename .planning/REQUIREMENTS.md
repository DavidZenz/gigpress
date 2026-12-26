# Requirements: GigPress 2.8.0

Defined 2026-12-26 · Show Management and Tour Scheduling

Site owners can manage show information and reliably publish it on their WordPress sites. Preserve WordPress 7.0+ and PHP 8.3+ support. The [research summary](research/SUMMARY.md) covers the four phases. All 22 requirements passed phase verification. The milestone audit is pending.

## v2.8.0 Requirements

### Advanced Show Management

- [x] **FIND-01**: An administrator can search the Shows screen by text and identify the matching performances.
- [x] **FIND-02**: An administrator can narrow the list by date range and show status, including shows that span more than one day.
- [x] **FIND-03**: An administrator can combine multiple artists, tours and venues without seeing unrelated shows when a choice is invalid or unavailable.
- [x] **FIND-04**: An administrator can sort, page through and reset a filtered list with accurate counts and predictable return links from existing show actions.
- [x] **SEL-01**: An administrator can select and deselect individual shows across pages without adding unchecked results.
- [x] **SEL-02**: An administrator can see the exact selection count, review the selected shows and clear the selection by keyboard or without JavaScript.

### Bulk Editing

- [x] **BULK-01**: An administrator can set the status, tour, venue or ticket information of selected shows while preserving fields left untouched.
- [x] **BULK-02**: An administrator can review the proposed differences for each show and either confirm or cancel before anything is changed.
- [x] **BULK-03**: An administrator can identify conflicts when a show or destination changes during review without overwriting newer work.
- [x] **BULK-04**: An administrator can see the outcome for each selected show and recover from failures without repeating successful changes.
- [x] **BULK-05**: An administrator can undo verified bulk changes and recover each show's original values without reverting subsequent edits.

### Multiple-date Scheduling

- [x] **DATE-01**: An administrator can enter shared show details once and provide several individual performance dates.
- [x] **DATE-02**: An administrator can generate weekly dates with a finite end and exclude specific occurrences.
- [x] **DATE-03**: An administrator can review the exact proposed dates, correct invalid entries and cancel without creating shows or related records.
- [x] **DATE-04**: An administrator can identify duplicates within the proposed schedule and against existing shows before saving, including matches added during review.
- [x] **DATE-05**: An administrator can save the confirmed dates as independent shows, open each one for editing and retry failed dates without creating extra copies.

### Rescheduling and Calendar Continuity

- [x] **MOVE-01**: An administrator can shift selected shows by calendar days while retaining local times, untimed shows and multi-day spans.
- [x] **MOVE-02**: An administrator can review destination dates and conflicts, confirm or cancel the move and safely undo applied changes.
- [x] **PUB-07**: Visitors see the revised dates, cancellations and sold-out labels in existing blocks and shortcodes without the editor republishing the page.
- [x] **FEED-09**: Subscribers can refresh existing calendar URLs and see the eligible updated events under their original identities without duplicate dates.
- [x] **UPD-08**: An administrator can upgrade a verified 2.7.1 single site or network while preserving shows, relationships, saved preferences, published listings, pending CSV reviews and calendar identities.
- [x] **REL-12**: A maintainer can verify the integrated 2.8.0 package against the full compatibility suite and the 12-date tour exercise before any publication decision.

## Future Requirements

- **ICAL-02** — [Phase 20](milestones/v2.7.0-phases/20-visitor-experience-and-accessibility/20-ZIP-ACCEPTANCE.md#subscription-refresh-in-a-calendar-client) and [Phase 24](phases/24-rescheduling-and-calendar-continuity/24-ZIP-ACCEPTANCE.md#subscription-refresh-in-a-calendar-client) verified repeated refreshes with vdirsyncer and khal. Broader calendar-client certification remains optional.
- **FUTURE-01** — Ticket sales, bookings, RSVPs, reminders and two-way synchronization need separate product decisions.

## Out of Scope

| Boundary | Reason |
| --- | --- |
| Open-ended recurrence and linked edits across an entire series | Each confirmed date becomes an ordinary, independently editable show. |
| Automatic replacement of duplicate shows or silent merging of concurrent edits | The administrator must be able to review the intended changes. |
| Changing public routes, rewriting posts or replacing theme overrides | Existing subscriptions and published pages must continue working. |
| New minimum runtimes or automatic publication | Keep the supported platforms and the [reviewed release process](../docs/releasing.md). |

## Traceability

| Requirement | Phase | Status |
| --- | --- | --- |
| FIND-01 | Phase 21 | Complete |
| FIND-02 | Phase 21 | Complete |
| FIND-03 | Phase 21 | Complete |
| FIND-04 | Phase 21 | Complete |
| SEL-01 | Phase 21 | Complete |
| SEL-02 | Phase 21 | Complete |
| BULK-01 | Phase 22 | Complete |
| BULK-02 | Phase 22 | Complete |
| BULK-03 | Phase 22 | Complete |
| BULK-04 | Phase 22 | Complete |
| BULK-05 | Phase 22 | Complete |
| DATE-01 | Phase 23 | Complete |
| DATE-02 | Phase 23 | Complete |
| DATE-03 | Phase 23 | Complete |
| DATE-04 | Phase 23 | Complete |
| DATE-05 | Phase 23 | Complete |
| MOVE-01 | Phase 24 | Complete |
| MOVE-02 | Phase 24 | Complete |
| PUB-07 | Phase 24 | Complete |
| FEED-09 | Phase 24 | Complete |
| UPD-08 | Phase 24 | Complete |
| REL-12 | Phase 24 | Complete |

22 requirements mapped once each across four phases. None unmapped.
