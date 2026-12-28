# Phase 27 handoff · Calendar Interoperability and Release Qualification

[Phase 28](../../v2.9.0-ROADMAP.md#phase-28-calendar-interoperability-and-release-qualification) has four remaining requirements. Start with the [existing organizer tour](../../../../tests/compat/international-tours.cjs) and the [public schedule fixture](../../../../tests/compat/fixtures/public-clocks.php). They exercise separate synthetic schedules. For TOUR-01, take the same set of real show IDs all the way from creation through CSV, changes, publication and Undo.

## Values to preserve

| Advertised performance | UTC or calendar expectation |
| --- | --- |
| July 15, 2027 at 20:00 in Vienna | July 15 at 18:00Z, local offset +02:00 |
| July 15 at 20:00 in London | July 15 at 19:00Z, local offset +01:00 |
| July 15 at 20:00 in New York | July 16 at 00:00Z, local offset −04:00 |
| July 16 at midnight in New York | July 16 at 04:00Z, timed |
| March 13–14 at 20:00:17 in New York | March 14 at 01:00:17Z through March 15 at 00:00:17Z, 23 hours elapsed |
| July 19–20 without a clock | Visible through July 20. Both calendar exports end on July 21, exclusive. |
| July 14–15 at 20:00:17 in London | Start at July 14 at 19:00:17Z. Copying the New York timezone shifts the start to July 15 at 00:00:17Z. Undo restores the London instant. |

The advertised clock stays fixed in the browser. The [day rule](../../../../lib/public-day.php) uses each saved timezone through the inclusive end date. Site time retains the 11:00 UTC rollover. Existing owner templates can adopt the [additional fields](../../../../docs/public-template-adoption.md#show-times-and-calendar-actions) at their own pace.

## Remaining checks

1. **TOUR-01** — Keep one record of the saved IDs, clock values, advertised dates and UTC instants across one installed organizer and visitor journey. Check the original [transfer workflow](../../../../tests/compat/README-international-tours.md), a clock change, a cancellation, a move and both Undo paths.
2. **ICAL-02** — Refresh the original subscription in the [repeatable client setup](../../../../tests/compat/PUBLIC-BROWSER.md#tour-calendar-subscription-acceptance) and an additional client. Compare two subscriber timezones. Record application versions, visible times, event counts, duplicate checks and refresh limits. A one-time download alone does not demonstrate a subscription refresh.
3. **UPD-09** — Repeat the [single-site and network updates](../../../../tests/compat/updates/site.php) on both WordPress lines. Keep the 2.8.0 baseline pinned and compare public pages, overrides, reviews, settings, relationships and saved identities.
4. **REL-13** — Rebuild from the final source and retain both matching packages’ evidence, the manifest, exact results and client observations for the milestone audit. The [Phase 27 rehearsal](27-ZIP-ACCEPTANCE.md) uses temporary metadata. Dispatch and deployment approval remain separate actions.

The [revision tests](../../../../tests/compat/public-zone-revisions.php) follow upcoming, all dates, filtered and UUID subscriptions. Compare each URL to its own earlier identifiers. The filtered feed shares all-dates identities. Switching venues can change the published location while preserving the original instant. An equivalent offset with all other event fields unchanged retains the revision. Keep client databases, historical email-bearing IDs and session files private.
