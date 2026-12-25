# Phase 17 research

December 24, 2026 · [Decisions](17-CONTEXT.md) · [Observed behavior](17-BASELINE.md) · [Milestone research](../../v2.7.0-research/ARCHITECTURE.md)

## Implementation boundaries

- **D-01**. The renderer applies `gigpress_public_id` to an entire comma-separated attribute. The baseline demonstrates the resulting loss of the artist constraint. Use `gigpress_ical_filters` in [calendar-selection.php](../../../../lib/calendar-selection.php) and the existing per-category entity lookup. A missing group means unrestricted. A supplied blank or malformed group is invalid. The calendar parser enforces the 25-entry limit before deduplication. Retain the widget’s separate input contract. Make `gigpress_has_upcoming` use the same normalized selection.
- **D-02**. [The show renderer](../../../../output/gigpress_shows.php) duplicates row preparation across the two display modes. Preserve the existing unlimited batch and limited per-artist behavior. Restrict group enumeration to selected IDs and finish both display orders with an ID. Keep the artist, tour and venue template variables scalar for one ID or false. Preserve the join with artists and venues, optional tour, artist ordering, schema and cancelled or sold-out status.
- **D-03**. The date menu currently compares the start date while the renderer compares expiry. Use the same joins, selection, status and scope in both paths. Count by start date before applying a period or limit. Use [the existing date parser](../../../../lib/public-input.php) for native GET, legacy links and explicit resets.
- **D-04**. Use [the all-dates URL serializer](../../../../gigpress.php) with the full selection. A row’s entity IDs cannot represent a grouped selection. Keep the standard template lookup, headings and single-ID RSS and iCalendar behavior.
- **UPD-07**. The original [snapshot](../../../../tests/compat/updates/site.php) starts on 2.4.5, before CSV profiles and calendar presets existed. Add a separate digest and reuse check after the manual upload. Verify it through a failed ZIP, retry and reinstall on both WordPress lines and both activation modes.
- **REL-10**. [Compatibility CI](../../../../.github/workflows/compatibility.yml) already defines the Ubuntu browser fixture job, limited to dispatch. Use the existing read-only job on pull requests and default branch pushes. Leave the publication workflow unchanged.

## Validation architecture

Use exact primary show IDs and period counts in the migrated layout fixture. Exercise the rendered form with a native browser. Preserve the release inventory and add required assertions inside existing jobs. Validate the [pinned 2.6.0 files](17-BASELINE.md) before the integrated rehearsal. Check the report independently with the package verifier and matrix validator. A local rehearsal cannot establish the result of a future hosted CI run.
