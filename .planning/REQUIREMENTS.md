# Requirements: GigPress

**Milestone:** v1.0 Security Follow-up  
**Defined:** 2026-10-13  
**Core Value:** Site owners can manage show information and reliably publish it on their WordPress sites.

This file defines the current milestone. Previously validated compatibility and UX requirements remain recorded in `.planning/PROJECT.md` and the archived phase evidence.

## v1 Requirements

### CSV Import Security

- [x] **SEC-01**: CSV-imported artist names containing markup render as inert text in the Artists administration table while their stored values remain unchanged, and the import/admin paths retain their required capability and nonce checks.
- [x] **SEC-02**: CSV import rejects invalid values in optional Artist URL, Venue URL, Ticket URL, and External URL columns before persistence, reports the affected column, and preserves accepted absolute HTTP(S) values unchanged.

### All-dates iCalendar Feed

- [x] **CAL-01**: Site owners can publish a separate site-wide iCalendar feed and subscription link containing historical and future non-deleted shows while the existing upcoming feed remains unchanged.
- [ ] **CAL-02**: The all-dates feed is unlimited by default and has an independent optional past-history cap; when capped, it still includes every ongoing and future show plus the most recent N past shows, without using the existing RSS/iCalendar limit.
- [ ] **CAL-03**: The all-dates feed uses stable event identities, includes sold-out shows, marks cancelled shows as cancelled, and excludes deleted shows.

## v2 Requirements

Deferred until separately requested or supported by user evidence.

- **ICAL-01**: Artist-, tour-, and venue-filtered all-dates iCalendar feeds.
- **ICAL-02**: Calendar-client-specific refresh schedules or guarantees about how far into the past a client displays events.
- **FUTURE-01**: New event operations such as ticket sales, booking, RSVP, reminders, or external synchronization.
- **FUTURE-02**: An import preview/mapping wizard for arbitrary third-party CSV schemas.

## Out of Scope

| Feature | Reason |
|---------|--------|
| Changing the current upcoming-only iCalendar endpoint, its filters, or its shared feed limit | Existing subscriptions must keep their current behavior. |
| Adding a dedicated historical-events web page | This milestone adds a subscription feed and link; it does not redesign public listing pages. |
| Guaranteeing that every calendar application displays every historical event or refreshes at a fixed interval | Calendar clients control their own history views and refresh behavior. |
| Adding a database index or cache before measuring the final query | Research recommends a production-shaped query plan and benchmark first. |
| Repairing or rewriting user-supplied CSV URL values | Invalid values are rejected; accepted values are preserved exactly. |

## Traceability

Each requirement will map to exactly one phase when the roadmap is approved.

| Requirement | Phase | Status |
|-------------|-------|--------|
| SEC-01 | Phase 6 | Complete |
| SEC-02 | Phase 6 | Complete |
| CAL-01 | Phase 7 | Complete |
| CAL-02 | Phase 8 | Pending |
| CAL-03 | Phase 8 | Pending |

**Coverage:**
- v1 requirements: 5 total
- Mapped to phases: 5
- Unmapped: 0

---
*Requirements defined: 2026-10-13*  
*Last updated: 2026-10-13 after approval of all-dates feed and cap semantics*
