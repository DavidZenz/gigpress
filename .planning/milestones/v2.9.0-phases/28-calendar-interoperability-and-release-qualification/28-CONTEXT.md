# Phase 28 · Calendar Interoperability and Release Qualification

Approved December 28, 2026.

<domain>
Qualify the international touring milestone against the installed plugin and real subscription clients. Cover TOUR-01, ICAL-02, UPD-09 and REL-13. Preserve the [Phase 27 clocks](../27-public-listings-and-calendar-accuracy/27-HANDOFF.md).
</domain>

<decisions>
## Implementation Decisions

- **D-01:** Follow twelve independent performances through entry, CSV transfer, timezone changes, rescheduling, cancellation and Undo. Keep the same source show IDs throughout. Check the advertised clock, expected UTC instants, date-only spans, relationships and untouched shows at each step.
- **D-02:** Retain the read-only vdirsyncer and khal check and add Thunderbird with isolated profiles. Compare America/Los_Angeles and Pacific/Auckland against independently calculated values. Refresh unchanged URLs again at each stage. Record versions, event counts, changes, cancellations, duplicates and observation limits.
- **D-03:** Upgrade the pinned 2.8.0 plugin on single-site and network installations on both supported WordPress lines. Compare each of the upcoming, all-dates, stable and filtered subscriptions to its own earlier IDs. Preserve existing site-time rows, settings, reviews, published pages, relationships and overrides.
- **D-04:** Build the same rehearsal ZIP and manifest twice. Run the full 129-job suite including the new evidence checks. Retain the exact manifest, machine-readable results and sanitized client observations for audit. Keep release dispatch and deployment approval separate.
</decisions>

<canonical_refs>
## Canonical References

- [Requirements](../../v2.9.0-REQUIREMENTS.md#calendar-interoperability-and-release-qualification), [roadmap](../../v2.9.0-ROADMAP.md#phase-28-calendar-interoperability-and-release-qualification), [milestone research](../../v2.9.0-research/ARCHITECTURE.md#phase-28--calendar-interoperability-and-release-qualification), [organizer workflow](../../../../tests/compat/international-tours.cjs).
- [Tour subscriptions](../../../../tests/compat/tour-calendars.cjs), [client check](../../../../tests/compat/tour-client.py), [visitor guide](../../../../tests/compat/PUBLIC-BROWSER.md#tour-calendar-subscription-acceptance), [network calendars](https://support.mozilla.org/en-US/kb/creating-new-calendars) and [separate profiles](https://support.mozilla.org/en-US/kb/profile-manager-create-and-remove-thunderbird-profiles).
- [Update browser](../../../../tests/compat/updates/browser.cjs), [saved preferences](../../../../tests/compat/updates/preferences.php), [upgrade pins](../../../../tools/release/baseline.json), [candidate](../../../../tools/release/candidate.py), [matrix](../../../../tools/release/matrix.py), [release guide](../../../../docs/releasing.md), [workflow](../../../../.github/workflows/release.yml).
</canonical_refs>

<code_context>
The current client uses Vienna for display and expectations. The adapter may replace the local UID, so verify original identities from the served calendar. The transfer exercise uses a different artist from the scheduled tour. The upgrade browser compares all-dates and stable feeds. Use private fixtures and retain the existing checks as controls.
</code_context>

<specifics>
Include true midnight, unspecified time, fractional offsets and a span across a daylight-saving change. Verify the three July 15 shows at 20:00 in Vienna, London and New York as July 15 at 18:00Z, July 15 at 19:00Z and July 16 at 00:00Z. Keep subscriber profiles and raw UID values out of the committed evidence.
</specifics>

<deferred>
No personal calendar, system timezone change, new public route, automatic conversion, live update, tracked version bump, tag or publication. Milestone audit follows qualification.
</deferred>
