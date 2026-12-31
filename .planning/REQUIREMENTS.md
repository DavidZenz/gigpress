# Requirements: GigPress 2.11.0

**Ticket Availability and Sales Scheduling** · December 30, 2026 · [Roadmap](ROADMAP.md) · [Research](research/SUMMARY.md)

Let organizers announce a performance before releasing ticket links. Preserve show publication, performance clocks and existing external providers.

## v2.11.0 Requirements

### Ticket Availability Foundations

- [x] **SALE-01**: An organizer can save, reopen, change and remove optional ticket start and end times on an individual show while preserving price, provider details and performance status.
- [x] **ZONE-07**: An organizer can check the local sale time, timezone and UTC instant, correct invalid or skipped times and resolve a repeated time without losing the form.
- [x] **SALE-02**: A visitor gets only the eligible ticket action at each boundary on a fresh request, including on an idle site. Publication, performance status and the sale window remain separate.
- [x] **SALE-03**: Existing GigPress access and WordPress publishing permissions govern ticket changes. A stale form, lost permission, direct submission or retry cannot change a public sale without authorization.
- [x] **SALE-04**: An organizer can copy, move or reannounce a show without silently opening a restricted link, losing a saved sale decision or changing an unrelated date.
- [x] **UPD-12**: Fresh installations, upgrades and resumed migrations preserve existing visibility, IDs, schedule clocks and ticket details. Shows without timing retain their established behavior.

### Presales and Tour-wide Management

- [x] **SALE-05**: A publisher can set a distinct presale window and provider destination, review its handoff to general admission and correct invalid combinations before publication.
- [x] **SALE-06**: An authorized organizer can privately preview the actionable destination and local opening or closing information at relevant points in the sales schedule.
- [x] **BULK-09**: A publisher can change timing across exact shows selected on multiple pages while retaining each venue's own ticket link unless replacement is explicit.
- [x] **BULK-10**: A publisher can compare old and new values and local times per show, identify conflicts and confirm only the reviewed changes.
- [x] **BULK-11**: A publisher can see successes, skips and failures and retry safely without changing successful, newly added or subsequently edited rows.
- [x] **BULK-12**: A publisher can undo eligible ticket changes without losing intervening edits, overriding publication restrictions or restoring a link at an unintended time.

### Public Ticket Experience

- [x] **VISIT-04**: A visitor can distinguish an upcoming sale, active presale, general sale, ended sale, sold-out show and cancellation, with a readable local time and zone where relevant.
- [x] **VISIT-05**: Visitors can understand availability and use ticket actions with a keyboard, narrow viewport and JavaScript disabled. Dynamic updates provide accessible feedback.
- [x] **PUB-13**: Shortcodes, the Shows block, sidebars, related shows and the supported template data expose the same eligible destination and keep existing theme overrides usable.
- [x] **PUB-14**: Ticket fields in HTML, embedded data and structured offers never disclose an unreleased destination or advertise an unavailable purchase action.
- [x] **FEED-14**: Fresh RSS, calendar and download responses respect ticket eligibility. Conditional requests reflect effective content changes and keep established event identities.
- [x] **CSV-17**: Organizers can still transfer shows with 23- and 24-column files and saved mappings. Exports explain omissions and cannot turn restricted ticket destinations into unrestricted links on import.

### Ticket Integrity and Release Qualification

- [x] **TOUR-03**: An organizer can prepare a 30-date international tour, announce it, open presale and general admission and finish sales on the installed ZIP without changing local performance clocks.
- [x] **PUB-15**: A maintainer can verify all timed destinations across public channels at exact boundaries, including changed deadlines, sold-out dates and cancellations, and distinguish fresh origin responses from external caching.
- [x] **FEED-15**: A subscriber can refresh an existing calendar through ticket transitions and show edits without duplicates, private ticket details or unexpected identity changes.
- [x] **UPD-13**: A maintainer can demonstrate native upgrades from the pinned 2.10.0 release on both WordPress lines in single-site and network installations, including recovery after a rejected ZIP.
- [x] **REL-15**: A maintainer can reproduce both release assets and verify the complete compatibility suite, including new sales evidence, against the same candidate before any publication decision.

## Future Requirements

- **FUTURE-01** — Provider transactions, bookings, RSVPs, reminders and two-way synchronization still need separate product decisions. This milestone covers timing and presentation of external links. See the [previous register](milestones/v2.10.0-REQUIREMENTS.md#future-requirements).

## Out of Scope

| Boundary | Reason |
| --- | --- |
| Payments, buyer authentication, presale codes, inventory and seat limits | The ticket provider handles access and purchases. |
| A new CSV layout, a mandatory sales migration or breaking template changes | Existing transfers, untimed shows and theme integrations must continue to work. |
| Recalling released URLs or controlling the refresh interval of external caches and clients | Verify fresh GigPress responses and conditional requests. A previously shared URL can persist elsewhere. |
| Publication of 2.11.0 during development | Qualification and GitHub release approval are separate decisions. |

## Traceability

| Requirement | Phase | Status |
| --- | --- | --- |
| SALE-01 | Phase 33 | Complete |
| ZONE-07 | Phase 33 | Complete |
| SALE-02 | Phase 33 | Complete |
| SALE-03 | Phase 33 | Complete |
| SALE-04 | Phase 33 | Complete |
| UPD-12 | Phase 33 | Complete |
| SALE-05 | Phase 34 | Complete |
| SALE-06 | Phase 34 | Complete |
| BULK-09 | Phase 34 | Complete |
| BULK-10 | Phase 34 | Complete |
| BULK-11 | Phase 34 | Complete |
| BULK-12 | Phase 34 | Complete |
| VISIT-04 | Phase 35 | Complete |
| VISIT-05 | Phase 35 | Complete |
| PUB-13 | Phase 35 | Complete |
| PUB-14 | Phase 35 | Complete |
| FEED-14 | Phase 35 | Complete |
| CSV-17 | Phase 35 | Complete |
| TOUR-03 | Phase 36 | Complete |
| PUB-15 | Phase 36 | Complete |
| FEED-15 | Phase 36 | Complete |
| UPD-13 | Phase 36 | Complete |
| REL-15 | Phase 36 | Complete |

All 23 requirements map to one phase each. The [Phase 33 measurements](phases/33-ticket-availability-foundations/33-BASELINE.md) describe 2.10.0 behavior. [Phase 33 verification](phases/33-ticket-availability-foundations/33-VERIFICATION.md), [Phase 34 verification](phases/34-presales-and-tour-wide-management/34-VERIFICATION.md), [Phase 35 verification](phases/35-public-ticket-experience/35-VERIFICATION.md) and [Phase 36 verification](phases/36-ticket-integrity-and-release-qualification/36-VERIFICATION.md) cover all 23 completed requirements.
