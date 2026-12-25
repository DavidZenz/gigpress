# Phase 19 · Native WordPress Block

Approved December 25, 2026.

<domain>
Give post and page editors a native GigPress Shows block. Cover BLOCK-01 through BLOCK-04. Preserve the existing shortcode behaviour and public templates.
</domain>

<decisions>
## Implementation Decisions

- **D-01:** One GigPress Shows block defaults to upcoming shows. Use native sidebar controls to search artists, tours and venues by name and configure scope, date order, grouping, artist order, limits and date menus. Private presets stay in the Listing Builder.
- **D-02:** Authorize name lookup and preview for anyone who can edit the specific post or page. Provide only listing data. Keep show management, private presets and site settings behind their existing permissions.
- **D-03:** Show the first five displayed rows in public order and separate matching and displayed counts. Reuse Phase 18 logic. Distinguish loading, empty and failed previews. Keep unavailable selections visible and removable. Allow recovery without broadening the published schedule.
- **D-04:** Save configuration only and render current data dynamically with the existing PHP renderer. Preserve template overrides, calendar links and structured data. Isolate each block’s date menu from other blocks and classic shortcodes.
</decisions>

<canonical_refs>
[Handoff](19-HANDOFF.md) · [Requirements](../../v2.7.0-REQUIREMENTS.md#native-wordpress-block) · [Roadmap](../../v2.7.0-ROADMAP.md#phase-19-native-wordpress-block) · [Architecture](../../v2.7.0-research/ARCHITECTURE.md) · [WordPress research](../../v2.7.0-research/STACK.md) · [Phase 18 verification](../18-show-listing-builder/18-VERIFICATION.md)
</canonical_refs>

<code_context>
Share `lib/listing-preview.php`, `lib/listing-selection.php` and `output/gigpress_shows.php`. Treat `lib/public-input.php` and the existing date forms as the compatibility boundary. Review both `tools/package-release.py` and `tools/release/candidate.py`.
</code_context>

<specifics>
Test actual insertion, publication and reopening from installed ZIPs on WordPress 7.0.9 and 7.1.5. Include mixed pages, template overrides and the full compatibility rehearsal.
</specifics>

<deferred>
Phase 20 adds visitor controls. Keep the published release and upgrade baseline at 2.6.0.
</deferred>
