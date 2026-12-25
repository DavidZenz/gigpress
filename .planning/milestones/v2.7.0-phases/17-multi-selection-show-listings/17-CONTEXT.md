# Phase 17 · Multi-selection Show Listings

Approved December 24, 2026. Ready for planning.

<domain>
Extend show shortcodes, their date menus and template output. Preserve existing publishing and subscription behavior for valid single selections. Advance the installation baseline to 2.6.0 and move Linux browser checks earlier. Covers PUB-03 through PUB-06, UPD-07 and REL-10.
</domain>

<decisions>
## Implementation Decisions

- **D-01:** Use the calendar syntax for up to 25 comma-separated positive IDs per group. Match any artist within the artist group and likewise for tours and venues. Require every supplied group. Deduplicate. Reject invalid or unavailable selections as a whole. Distinguish invalid selections from valid empty ones.
- **D-02:** Retain per-artist limits when grouped and one total limit when flat. Show the artist column for flat multi-artist results and headings for groups. Make ties deterministic.
- **D-03:** Use the same eligibility for scopes in rows and menus. Upcoming includes ongoing shows. Today spans start through expiry. Group counts by start month or year and preserve full counts and explicit-date behavior.
- **D-04:** Offer a clearly labeled all-dates subscription to the complete multi-selection when subscriptions are enabled. Preserve existing single-ID behavior, upcoming and RSS routes and custom template compatibility.
</decisions>

<canonical_refs>
[Baseline](17-BASELINE.md) · [Requirements](../../v2.7.0-REQUIREMENTS.md) · [Roadmap](../../v2.7.0-ROADMAP.md) · [Integration research](../../v2.7.0-research/ARCHITECTURE.md) · [Release guide](../../../../docs/releasing.md)

`output/gigpress_shows.php`, `lib/public-input.php`, `lib/calendar-selection.php`, `templates/shows-list-start.php`, `templates/shows-list.php`, `templates/shows-list-footer.php`, `tests/compat/public-layout.php`, `tests/compat/updates/`, `tools/release/baseline.json`, `.github/workflows/compatibility.yml`.
</canonical_refs>

<code_context>
Use the existing PHP renderer, date form, calendar URL serializer and site-specific preference APIs. Preserve the 2.4.5 installation regression. Check profiles and presets after the 2.6.0 upload and through the native update on single-site and network fixtures.
</code_context>

<deferred>
The builder, editor block and public visitor controls follow in Phases 18–20. Keep plugin metadata at 2.6.0 and release approval separate.
</deferred>
