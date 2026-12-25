# Phase 18 · Show Listing Builder

Approved December 25, 2026.

<domain>
Give people who manage shows a way to select, preview and publish schedules by name. Cover BUILD-01 through BUILD-05. Preserve the Phase 17 semantics for classic shortcodes, date menus, template overrides and subscriptions.
</domain>

<decisions>
## Implementation Decisions

- **D-01:** Add GigPress → Listing Builder immediately after Shows. Use the same configured permission as Shows, including preview and preset requests.
- **D-02:** Search artists, tours and venues by name. Keep choices visible and keyboard-removable as searches change. Use existing shortcode defaults and expose upcoming, past, today, all dates, sort order, grouping, artist order, display limits and date menus. Make the scope of the limit explicit.
- **D-03:** Preview the first five displayed rows live in Phase 17 public order. Distinguish matches from displayed shows and the sample. Invalidate outdated or failed results and allow retry. Allow copying valid empty schedules. Support ordinary form submissions and manual copying. Keep selection and preview logic reusable by Phase 19.
- **D-04:** Save named listing presets privately per user and site. Support opening, updating, renaming and deleting. Keep them separate from calendar presets and CSV profiles. Publish settings directly in the shortcode so preset changes never affect existing pages.
</decisions>

<canonical_refs>
[Handoff](18-HANDOFF.md) · [Requirements](../../v2.7.0-REQUIREMENTS.md) · [Roadmap](../../v2.7.0-ROADMAP.md) · [Architecture](../../v2.7.0-research/ARCHITECTURE.md) · [Phase 17 verification](../17-multi-selection-show-listings/17-VERIFICATION.md)
</canonical_refs>

<code_context>
Build on `lib/listing-selection.php`, `output/gigpress_shows.php` and the examples in `admin/calendar-builder.php`, `admin/calendar-presets.php`, `scripts/gigpress-admin.js` and `tests/compat/calendar-builder.cjs`. An explicit date chosen on a public page does not apply to the builder.
</code_context>

<deferred>
Phase 19 adds a native block. Phase 20 adds visitor controls. Keep the published plugin version and the release baseline at 2.6.0.
</deferred>
