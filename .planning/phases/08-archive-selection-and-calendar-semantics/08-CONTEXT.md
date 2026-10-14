# Phase 08: Archive Selection and Calendar Semantics - Context

**Gathered:** 2026-10-14
**Status:** Ready for planning

<domain>
## Phase Boundary

Give the existing public all-dates iCalendar feed its independent optional past-history cap and durable per-show calendar event semantics. With no cap, include all non-deleted history. With a positive cap, include the most recent N past shows while retaining every ongoing and future show. Cancelled and sold-out shows remain eligible; deleted shows are excluded. Large feeds must return complete membership through bounded retrieval.

Preserve the Phase 7 all-dates route and its public site-wide access, title, settings URL, discovery behavior, and optional shortcode. Keep the legacy `gigpress-ical` route, its upcoming-only membership, filters, and shared `rss_limit` behavior unchanged. Do not add filtered all-dates feeds or promise calendar-client refresh schedules or historical display behavior.
</domain>

<decisions>
## Implementation Decisions

### Past-history cap and settings
- **D-01:** Keep the all-dates past-history cap independent of the existing RSS/iCalendar limit. Missing, blank, or zero means unlimited past history; a positive N selects the most recent N past shows and retains every ongoing and future show.
- **D-02:** Leave the setting blank by default. Place it in the existing Feeds settings section, directly below the all-dates URL and title.
- **D-03:** Label the numeric setting **Past shows to include**. Use this helper text exactly: “Leave blank or enter 0 to include all past shows. Ongoing and future shows are always included.”
- **D-04:** A multi-day show remains ongoing and outside the cap through its end date. Rank past multi-day shows by end date when selecting the most recent N; keep the resulting feed in deterministic chronological order.
- **D-05:** Past cancelled and sold-out shows count toward N like other past shows. The cap remains a firm bound on past shows.

### Calendar event identity and cancellations
- **D-06:** Give each included show a stable event identity that does not change when editable show details change. If an owner changes a cancelled show back to active, restore the same calendar event.
- **D-07:** Mark cancelled events using calendar-native cancellation status. Retain the show's original title, description/details, scheduled date and time, location, and show-page link; do not prefix the title with “Cancelled” or replace its details with a cancellation notice.
- **D-08:** Include sold-out shows and exclude deleted shows.

### Agent's Discretion
- Choose the settings storage and validation details, stable UID construction, standard iCalendar cancellation encoding, bounded query strategy, and deterministic tie-breakers, provided they satisfy these decisions and the roadmap criteria.
- Use authoritative iCalendar standards research to resolve protocol details; do not promise behavior every calendar client may handle differently.

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Scope and requirements
- `.planning/ROADMAP.md` — Phase 8 goal, CAL-02/CAL-03 scope, and five success criteria.
- `.planning/REQUIREMENTS.md` — locked CAL-02 and CAL-03 requirements and phase traceability.
- `.planning/PROJECT.md` — milestone intent, compatibility constraints, and all-dates feed decisions.
- `.planning/STATE.md` — accumulated feed decisions and Phase 8 measurement/deletion concerns.

### Prior all-dates feed decisions
- `.planning/phases/07-all-dates-subscription-contract/07-CONTEXT.md` — public feed access, route separation, title/settings, discovery, shortcode, and legacy-feed contract.

### Current source and tests
- `output/ical.php` — all-dates selection, feed serialization, existing event properties, and iCalendar helpers.
- `gigpress.php` — feed registration, show status handling, prepared calendar data, and canonical URLs.
- `admin/settings.php` — Feeds settings group and all-dates title control.
- `admin/db.php` — GigPress settings defaults and show data schema.
- `tests/compat/public-feeds.php` — current all-dates membership, legacy-feed invariants, serializer, and status fixtures.
- `tests/compat/administration-settings.php` — settings behavior and rendering checks.

### Codebase maps
- `.planning/codebase/ARCHITECTURE.md` — module boundaries and feed data flow; mapped 2026-10-03, so current source takes precedence.
- `.planning/codebase/INTEGRATIONS.md` — WordPress and calendar integration points; mapped 2026-10-03, so current source takes precedence.
- `.planning/codebase/STACK.md` — runtime and persistence overview; mapped 2026-10-03, so current source takes precedence.

No user-supplied external specifications were introduced. The researcher should consult authoritative iCalendar standards for cancellation and stable-event semantics.
</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `output/ical.php` already registers separate all-dates selection and shared serialization paths; the serializer emits event summary, description, location, UID, URL, dates, and timestamps.
- `gigpress_prepare()` in `gigpress.php` produces the calendar text fields and event permalink used by the serializer. Show statuses include active, sold out, cancelled, and deleted.
- `admin/settings.php` renders the Feeds group and the all-dates calendar title; `admin/db.php` defines the option defaults.
- `tests/compat/public-feeds.php` already seeds historical, ongoing, future, cancelled, sold-out, and deleted records for the all-dates contract. `tests/compat/administration-settings.php` covers settings.

### Established Patterns
- GigPress is a procedural WordPress plugin using `$wpdb`, shared option storage, and direct SQL. Keep the all-dates query independent from the legacy feed query and its `rss_limit`.
- Existing calendar event IDs are assembled in `output/ical.php`; the phase requirement supersedes any date-dependent UID behavior because identities must survive editable date changes.
- The current all-dates serializer uses `METHOD:PUBLISH`; research must establish interoperable cancellation semantics before changing event status behavior.
- Show deletion is represented by `show_status = 'deleted'`; canceled and sold-out are non-deleted statuses.

### Integration Points
- Add the cap control to the existing Feeds section in `admin/settings.php`, preserving settings save/sanitization patterns.
- Apply the cap and ongoing/future exception to the all-dates retrieval path in `output/ical.php`, leaving the legacy route untouched.
- Extend calendar event serialization to preserve stable identity and cancellation status while reusing the current plain-text and date serializers.
- Extend existing feed and settings compatibility coverage rather than creating a parallel harness.
</code_context>

<specifics>
## Specific Ideas

- The all-dates subscription serves integrations such as a label website; regular fans do not need past shows promoted in the default public listing.
- The cap label and helper copy are locked exactly as recorded above; blank is the visible unlimited default.
- A cancelled event should remain recognizable by its original details and show-page link, while calendar apps receive its cancellation state. Reversing the cancellation restores that same event.
</specifics>

<deferred>
## Deferred Ideas

None — discussion stayed within Phase 8 scope.
</deferred>

---

*Phase: 08-Archive Selection and Calendar Semantics*
*Context gathered: 2026-10-14*
