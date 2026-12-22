# Phase 09 — Filtered All-Dates Subscriptions

**Gathered** December 21, 2026 · **Status** Ready for planning

<domain>
## Phase Boundary

Publish all-dates calendars for a subset of shows and link them from WordPress content. Preserve existing URLs, behavior, settings and theme overrides. ICAL-01 and ICAL-03 through ICAL-06 apply.
</domain>

<decisions>
## Implementation Decisions

### Selection
- **D-01:** Accept one numeric ID each for artist, tour and venue in any nonempty combination. Require every selected dimension to match. Apply the history cap to this subset before combining it with all matching ongoing and future shows.

### Names and links
- **D-02:** Derive descriptive calendar names and default shortcode labels from current entity names. Include the site and all-dates scope in default calendar names. Honor the configured all-dates title and custom shortcode text. Keep IDs in URLs so renames preserve links.

### Empty and unavailable calendars
- **D-03:** Return a named, empty calendar with HTTP 200 for a valid selection without shows. Return 400 for malformed filters, 404 for missing or deleted entities and 503 for temporary failures. Never widen a rejected selection to the catalog.

### Identity
- **D-04:** Use the existing all-dates UID for each show across all filtered subscriptions, edits, cancellations and reinstatement. Keep the UUID calendar opt-in and separate. Preserve the existing upcoming and site-wide calendars.
</decisions>

<specifics>
## Specific Ideas

A subscriber following Alice at Jazz Club sees only Alice's shows at that venue. The default name is “My Music — Alice at Jazz Club — All dates”. Calendar apps control refresh and presentation of overlapping subscriptions.
</specifics>

<canonical_refs>
## Canonical References

- [Requirements](../../v2.5.0-REQUIREMENTS.md) and [roadmap](../../v2.5.0-ROADMAP.md)
- [Milestone research](../../v2.5.0-research/ARCHITECTURE.md) and [baseline](09-BASELINE.md)
- [Calendar identity contract](../../../../docs/calendar-identity-migration.md)
</canonical_refs>

<code_context>
## Existing Code Insights

The public feed tests assert that the existing all-dates feed ignores legacy selectors. The new path needs explicit opt-in. Reuse the renderer, stored event state, conditional responses and bounded all-dates traversal.
</code_context>

<deferred>
## Deferred Ideas

Multiple values for the same filter are deferred. The settings preview and copy controls belong to Phase 10. Client-specific display and refresh behavior remain outside the plugin.
</deferred>
