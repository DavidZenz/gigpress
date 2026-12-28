# Requirements: GigPress 2.9.0

Defined 2026-12-27 · International Touring and Timezone Support

Site owners can manage show information and reliably publish it on their WordPress sites. Keep WordPress 7.0+ and PHP 8.3+ support. The [four-phase research](research/SUMMARY.md) starts from the [published 2.8.0 plugin](https://github.com/DavidZenz/gigpress/releases/tag/2.8.0). The [single-show editor decisions](phases/25-timezone-foundations/25-CONTEXT.md) are settled. Phase 26 will cover tour workflows and transfer formats.

## v2.9.0 Requirements

### Timezone Foundations

- [x] **ZONE-01**: An administrator can set, change and clear a named default timezone for a venue, including a venue created while adding a show.
- [x] **ZONE-02**: An administrator can see the effective timezone when adding, editing or copying a show and choose site time, the venue default or an individual named zone.
- [x] **ZONE-03**: An organizer can change a venue default or edit unrelated show details without silently moving a published performance.
- [x] **ZONE-04**: An administrator can recognize and correct an invalid zone, a skipped clock time or a repeated clock time at either end of a proposed performance before saving.
- [x] **ZONE-05**: An organizer can preserve real midnight, seconds, an unspecified time and inclusive multi-day dates when saving and reopening a show.
- [x] **ZONE-06**: A site owner can upgrade existing data or resume an interrupted upgrade while preserving original records and site-time behavior, including manual WordPress offsets.

### International Tour Management

- [x] **DATE-06**: An administrator can review and schedule independent dates at venues in different zones, with each row showing its local clock, zone and any conflict.
- [x] **BULK-06**: An administrator can review the effect of bulk venue or timezone changes on each selected performance and confirm only changes that still match the review.
- [x] **MOVE-03**: An administrator can move selected shows by calendar days across clock changes while preserving their local times, spans, show IDs and relationships.
- [x] **BULK-07**: An administrator can undo a confirmed bulk change or date move with its original timezone choice while protecting later edits.
- [x] **CSV-13**: An organizer can continue importing and exporting the existing 23-column CSV format and using saved mappings without a silent change of time interpretation.
- [x] **CSV-14**: An organizer can transfer explicit show timezone choices through CSV, review invalid or conflicting rows and recover the same local schedule after reimport.

### Public Listings and Calendar Accuracy

- [x] **PUB-08**: A visitor can identify the advertised local time and timezone of a zoned show in bundled listings, including shortcode, block, sidebar and related-show views.
- [x] **PUB-09**: A visitor can browse date scopes, filters and pages consistently near midnight across zones without missing or repeating eligible performances.
- [x] **FEED-10**: A visitor can use a Google Calendar link or iCalendar download to add the correct timed instant or inclusive set of untimed dates.
- [x] **FEED-11**: A subscriber can refresh an existing calendar URL after a timezone edit, move, cancellation or Undo and receive eligible changes under the original event identities.
- [x] **FEED-12**: An RSS reader can interpret a timed performance with the offset for its local date while existing untimed entries retain their established date behavior.
- [x] **PUB-10**: A site owner can publish structured event data with the correct local date and offset for each timed boundary and date-only values for untimed shows.

### Calendar Interoperability and Release Qualification

- [x] **TOUR-01**: A maintainer can follow the same international tour through entry, transfer, rescheduling, Undo and publication from the installed candidate ZIP.
- [x] **ICAL-02**: A maintainer can document how an additional calendar client displays and refreshes a subscribed international tour, with the existing repeatable client check as a reference.
- [x] **UPD-09**: An administrator can upgrade a verified 2.8.0 installation on a single site and a network while retaining schedules, settings, prior reviews, published views and calendar identities.
- [x] **REL-13**: A maintainer can reproduce the candidate ZIP and manifest and verify the full compatibility suite against the reviewed candidate before making a publication decision.

The [previous register](milestones/v2.8.0-REQUIREMENTS.md#future-requirements) reserved ICAL-02 for more calendar-client evidence. Phase 28 covers observed behavior in an additional client. Each client still controls its refresh interval and how much history it displays.

## Future Requirements

- **FUTURE-01** — Ticket sales, bookings, RSVPs, reminders and two-way synchronization need separate product decisions.

## Out of Scope

| Boundary | Reason |
| --- | --- |
| Automatic conversion of historical shows or guessing a zone from an address | The original local-time intent may be unknown. Preserve it until an organizer makes a choice. |
| Visitor geolocation or automatic conversion of every public listing to the device clock | The primary display is the time advertised at the venue. Calendar software handles its own display. |
| Recurring series, travel planning and itinerary optimization | Existing shows remain independently editable. |
| Replacing shortcodes, rewriting posts, breaking theme overrides or changing subscription URLs | Previously published schedules must keep working. |
| New minimum runtimes, client refresh guarantees or automatic publication | Maintain the [release controls](../docs/releasing.md) and document only verified client behavior. |

## Traceability

| Requirement | Phase | Status |
| --- | --- | --- |
| ZONE-01 | Phase 25 | Complete |
| ZONE-02 | Phase 25 | Complete |
| ZONE-03 | Phase 25 | Complete |
| ZONE-04 | Phase 25 | Complete |
| ZONE-05 | Phase 25 | Complete |
| ZONE-06 | Phase 25 | Complete |
| DATE-06 | Phase 26 | Complete |
| BULK-06 | Phase 26 | Complete |
| MOVE-03 | Phase 26 | Complete |
| BULK-07 | Phase 26 | Complete |
| CSV-13 | Phase 26 | Complete |
| CSV-14 | Phase 26 | Complete |
| PUB-08 | Phase 27 | Complete |
| PUB-09 | Phase 27 | Complete |
| FEED-10 | Phase 27 | Complete |
| FEED-11 | Phase 27 | Complete |
| FEED-12 | Phase 27 | Complete |
| PUB-10 | Phase 27 | Complete |
| TOUR-01 | Phase 28 | Complete |
| ICAL-02 | Phase 28 | Complete |
| UPD-09 | Phase 28 | Complete |
| REL-13 | Phase 28 | Complete |

All 22 requirements map to one phase each. [Phase 25 verified six](phases/25-timezone-foundations/25-VERIFICATION.md). [Phase 26 verified another six](phases/26-international-tour-management/26-VERIFICATION.md). [Phase 27 verified the six public and calendar requirements](phases/27-public-listings-and-calendar-accuracy/27-VERIFICATION.md). [Phase 28 verified the final four](phases/28-calendar-interoperability-and-release-qualification/28-VERIFICATION.md). All 22 have passed their phase checks. The milestone audit remains separate.
