# Phase 10 — Calendar Subscription Management

**Gathered** December 22, 2026 · **Status** Ready for planning

<domain>
## Phase Boundary

Add a subscription builder to GigPress → Settings → Feeds. Administrators can preview a public calendar and share its URL or all-dates shortcode without saving settings. Preserve existing subscriber behavior.
</domain>

<decisions>
## Implementation Decisions

- **D-01:** Use All dates by default and offer Upcoming shows as the second radio choice. Each uses its existing saved limit. Keep the UUID migration feed separate.
- **D-02:** Provide optional Artist, Tour and Venue dropdowns. Require all chosen filters to match. Add search for longer lists and a Reset filters action. Changing selections updates the preview without a settings save.
- **D-03:** Show the selection, total event count, applicable past and ongoing or upcoming counts, and effective limit. Use a database count that matches the actual feed, including zero, without generating calendar events.
- **D-04:** Provide a selectable URL and Copy URL with accessible feedback and manual fallback. For All dates also generate a selectable, copyable shortcode including only selected IDs. Keep the layout mobile-friendly and consistent with WordPress.
</decisions>

<specifics>
## Specific Ideas

Selecting artist 12 and venue 7 produces `[gigpress_ical_all artist="12" venue="7"]`. A calendar with 20 included past shows and eight ongoing or upcoming shows reports 28 events.
</specifics>

<canonical_refs>
## Canonical References

[Handoff](10-HANDOFF.md) · [Requirements](../../v2.5.0-REQUIREMENTS.md) · [Phase 09 decisions](../09-filtered-all-dates-subscriptions/09-CONTEXT.md) · [Milestone research](../../v2.5.0-research/ARCHITECTURE.md)
</canonical_refs>

<code_context>
## Existing Code Insights

Reuse the existing all-dates URL placement, selector normalization, live CSV preview pattern and manual clipboard fallback. Keep preview inputs independent of the WordPress options form.
</code_context>

<deferred>
## Deferred Ideas

No new shortcode for upcoming subscriptions, automatic public links, saved presets or changes to the UUID migration flow.
</deferred>
