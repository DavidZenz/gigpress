# Phase 25 · Timezone Foundations

Approved December 27, 2026.

<domain>
Give venues and individual shows timezone choices and resolve the local clock safely. Cover ZONE-01 through ZONE-06. Keep old site-time schedules, related records and calendar identities intact.
</domain>

<decisions>
## Implementation Decisions

- **D-01:** Offer WordPress site time, named timezones and UTC. Display the effective timezone and its date-specific offset beside the show clock. Preserve site settings that use manual offsets. Support keyboard use without JavaScript.
- **D-02:** A new show starts with the venue default, falling back to site time. Save the choice on the show. Edit and Copy keep it, including after a venue switch. Let the organizer explicitly apply a new venue default, set a named override or return to site time. Later changes to the venue default do not move earlier shows.
- **D-03:** Changing a show's timezone preserves its advertised date and local clock. Preview the resulting calendar instant before saving, including any rollover in the site timezone.
- **D-04:** Reject newly proposed missing or repeated local times at either boundary and explain how to choose a valid time. Preserve untouched legacy records. Keep real midnight, seconds, the unknown-time marker and inclusive dates distinct.
</decisions>

<canonical_refs>
## Canonical References

- [Requirements](../../v2.9.0-REQUIREMENTS.md#timezone-foundations), [roadmap](../../v2.9.0-ROADMAP.md#phase-25-timezone-foundations), [measured baseline](25-BASELINE.md) and [integration research](../../v2.9.0-research/ARCHITECTURE.md).
- [Venue screen](../../../../admin/venues.php), [show entry](../../../../admin/new.php), [save operations](../../../../admin/handlers.php) and [upgrade coordinator](../../../../admin/db.php).
- [Time helpers](../../../../lib/event-time.php), [calendar identities](../../../../lib/calendar-state.php) and the [scheduler clock check](../../../../admin/schedule-dates.php).
</canonical_refs>

<code_context>
## Existing Code Insights

The current show reader uses the WordPress timezone. The scheduler already checks repeated clocks. The editor supports redisplay and partial retries, and preparing related records can write to the database. Keep preview separate. Use the existing four tables and verified upgrade journal. Preserve the existing site-date cutoff and public routes.
</code_context>

<specifics>
## Specific Ideas

Use the July 15, 2027 Vienna, London and New York performances at 20:00, both one-hour and half-hour transitions, a manual +05:45 site, and an upgraded 2.8.0 installation. New posts tied to a timed performance need the corresponding WordPress date and GMT instant.
</specifics>

<deferred>
## Deferred Ideas

Phase 26 handles multi-date creation, bulk editing, date moves, Undo and CSV integration. Phase 27 handles public labels and day membership. Phase 28 qualifies the package and client refreshes. The shared reader must resolve saved choices correctly now.
</deferred>
