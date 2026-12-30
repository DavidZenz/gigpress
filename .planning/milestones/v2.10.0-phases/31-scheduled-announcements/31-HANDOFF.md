# Phase 31 handoff

The [verification](31-VERIFICATION.md) covers scheduling, changing, postponing and cancelling announcements. Both supported WordPress lines ran the [installed acceptance test](31-ZIP-ACCEPTANCE.md). The repository still declares plugin version 2.9.0. Schema 1.9 is part of the upcoming 2.10.0 work.

## Keep these guarantees

- [Review](../../../../admin/announcements.php) is a short-lived, publisher-owned decision. Another authorized publisher can manage the confirmed group through **Pending announcements**, using a fresh review. Never infer membership from a tour, a date range or an expired selection.
- [Storage](../../../../admin/announcement-store.php) commits a site record and all member projections at once. A change replaces the revision. Cancellation leaves a new revision and zero deadline so previous Undo and old confirmations remain stale. Copy and import do not inherit an announcement.
- [Visibility](../../../../lib/publication.php) uses the committed second at the request cutoff before counts, paging and filters. A public row may retain the stored word `scheduled`. Use the shared helpers for new queries and authorization. Keep permanent removal and review cleanup independent of public visibility.
- [Time](../../../../admin/announcement-time.php) resolves the wall clock to an instant once. The performance timezone is separate. A site timezone edit leaves the deadline and named show timezones intact. A performance deliberately following site time continues to use the site setting.
- The [publisher guide](../../../../README.md#schedule-an-announcement) describes the seven fields available under **Change show**. For other details, cancel the pending announcement, edit the private drafts and schedule the group again. Never reschedule a confirmed group just to clear a cached listing.

## Phase 32 inputs

Use the [roadmap](../../v2.10.0-ROADMAP.md#phase-32-publication-integrity-and-release-qualification) for milestone qualification. Combine the [Phase 30 draft flow](../30-draft-management-and-previews/30-HANDOFF.md) with the [Phase 31 boundary checks](../../../../tests/compat/announcements.cjs) on one installed candidate. The current announcement test seeds the private performances directly so it can isolate membership and timing. Phase 32 should follow those dates from initial preparation and preview through the announcement and repeated client refreshes.

Retain the protected upgrade baselines, existing subscription URLs and identities, both CSV formats, real spreadsheet round trips and the full compatibility inventory. Keep synthetic rehearsal metadata outside release artifacts. An audit, a release dispatch and deployment approval remain separate decisions.
