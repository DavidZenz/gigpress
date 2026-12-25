# Phase 20 · Visitor Experience and Accessibility

Approved December 25, 2026.

<domain>
Give visitors control over the shows they see on a published page and explain the selection their calendars receive. Cover VISIT-01 through VISIT-03, FEED-08 and REL-11 while keeping existing publishing and subscription contracts.
</domain>

<decisions>
## Implementation Decisions

- **D-01 — Visitor filters** Offer opt-in artist, tour, venue and date dropdowns in the Listing Builder, native block and shortcode. A visitor can only narrow the publisher’s choices. An empty intersection has a visible recovery path.
- **D-02 — Sharing and reset** Give each enabled listing a persistent identifier. Support copying a URL, reload, browser history and independent reset. Preserve existing URLs, other listings and unrelated query parameters. Implement identity first and cover reordering and duplication.
- **D-03 — Accessibility** Use native labelled controls with explicit Apply and Reset, visible keyboard focus, readable cancelled and sold-out states and useful empty results. Support desktop and 320 CSS pixels with JavaScript disabled.
- **D-04 — Calendar subscription** The subscription follows the exact effective artist, tour and venue combination across dates. Explain how the displayed month and site calendar history differ. Keep existing event identities and cancellation handling.
</decisions>

<canonical_refs>
[Handoff](20-HANDOFF.md) · [Requirements](../../v2.7.0-REQUIREMENTS.md#visitor-experience-and-accessibility) · [Roadmap](../../v2.7.0-ROADMAP.md#phase-20-visitor-experience-and-accessibility) · [Architecture](../../v2.7.0-research/ARCHITECTURE.md) · [Phase 19 verification](../19-native-wordpress-block/19-VERIFICATION.md) · [Release process](../../../../docs/releasing.md)
</canonical_refs>

<code_context>
Share the query and renderer in `lib/listing-selection.php` and `output/gigpress_shows.php`. Coordinate `lib/public-input.php`, `lib/shows-block.php`, the builder, public templates and calendar selection helpers. Keep site overrides intact.
</code_context>

<specifics>
Check mixed pages and no-script forms in an installed package on both WordPress lines. Exercise anonymous subscription downloads. Extend the 127-job compatibility matrix and compare two independent clean rehearsal builds.
</specifics>

<deferred>
Additional calendar-client observations are useful where practical. Broader certification, version changes, milestone audit, tags and publication remain separate. Keep the 2.6.0 upgrade baseline.
</deferred>
