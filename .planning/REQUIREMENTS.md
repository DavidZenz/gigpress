# Requirements: GigPress 2.10.0

Defined 2026-12-28 · Show Drafts and Scheduled Announcements

Site owners can manage show information and reliably publish it on their WordPress sites. Preserve WordPress 7.0+ and PHP 8.3+ support. The [four-phase research](research/SUMMARY.md) starts from the [published 2.9.0 plugin](https://github.com/DavidZenz/gigpress/releases/tag/2.9.0). The [Phase 29 decisions](phases/29-publication-controls/29-CONTEXT.md), [Phase 30 decisions](phases/30-draft-management-and-previews/30-CONTEXT.md) and [Phase 31 decisions](phases/31-scheduled-announcements/31-CONTEXT.md) are implemented. Phase 32 covers publication integrity and release qualification.

## v2.10.0 Requirements

### Publication Controls

- [x] **DRAFT-01**: An organizer can save, reopen and edit a private show while retaining its active, sold-out or cancelled performance status and local time.
- [x] **DRAFT-02**: An authorized publisher can make an individual draft public with a clear action and see which state was actually saved.
- [x] **DRAFT-03**: A site owner can rely on GigPress to enforce the configured access level and the agreed publication permissions on every path that changes public show information, including direct submissions, retries and Undo.
- [x] **DRAFT-04**: An organizer can save a draft without publishing or scheduling its linked article or changing the status of an existing WordPress post.
- [x] **DRAFT-05**: An organizer can trash and restore a show without accidentally publishing a draft, losing its performance status or replacing the original show ID.
- [x] **PUB-11**: Visitors can see only eligible public performances in listings, blocks, sidebars, related posts, filters, structured data, RSS and calendars, including requests by show ID. A private show cannot change the visible choices or consume a display slot.
- [x] **UPD-10**: A site owner can install, upgrade or resume a stopped migration without altering the visibility, IDs, relationships, clocks or calendar identities of existing shows.

### Draft Management and Previews

- [x] **FIND-05**: An organizer can filter shows by publication state independently of performance status, search terms and date filters, and retain the selection across pages.
- [x] **DRAFT-06**: An authorized organizer can privately preview the selected shows in their public layout without exposing the preview to visitors, another site or a shared cache.
- [x] **DRAFT-07**: An organizer can copy a show to a new draft with the intended performance details and local time, leaving the original show, post, calendar identity and any announcement unchanged.
- [x] **BULK-08**: A publisher can review specific draft IDs, confirm publication once and see which rows succeeded, changed or failed. Retrying cannot republish successes or add unreviewed dates.
- [x] **CSV-15**: An organizer can import selected rows as drafts through native or mapped CSV review, with the same private intent on correction and retry.
- [x] **CSV-16**: An organizer can continue using 23- and 24-column CSV files and saved mappings without a silent transfer of unpublished dates into a public schedule.

### Scheduled Announcements

- [x] **ANN-01**: A publisher can review the exact shows, chosen timezone, local announcement time and corresponding instant before scheduling one or many drafts together.
- [x] **ANN-02**: A publisher can correct a missing or ambiguous local announcement time without losing the selection or silently shifting the deadline.
- [x] **ANN-03**: Visitors requesting fresh public output see the complete eligible selection from the agreed instant, even with no traffic or scheduled job at that moment. The performances retain their own clocks.
- [x] **ANN-04**: A publisher can postpone a pending announcement without releasing any selected show at the old deadline or changing unrelated dates.
- [x] **ANN-05**: A publisher can cancel a pending announcement and keep the shows private without cancelling the performances. A stale or repeated request cannot reverse the latest decision.

### Publication Integrity and Release Qualification

- [x] **TOUR-02**: An organizer can take a 30-date international tour through private preparation, preview and a common announcement on the installed candidate, with every intended local performance time intact.
- [x] **PUB-12**: A maintainer can verify that all public views, metadata, conditional HTTP responses and cache behavior agree before, at and after announcement, including postponed and cancelled cases.
- [x] **FEED-13**: A subscriber can refresh an existing calendar URL and see newly public shows once, retain established identities through edits and cancellations and receive no private event.
- [x] **UPD-11**: A maintainer can demonstrate native upgrades from the pinned 2.9.0 ZIP on single-site and multisite installations on both supported WordPress lines with existing schedules, views, settings, review safety and subscriptions preserved.
- [x] **REL-14**: A maintainer can reproduce the candidate ZIP and manifest and run the complete compatibility suite, including the new publication scenarios, against the reviewed package before a release decision.

## Future Requirements

- **FUTURE-01** — Ticket sales, bookings, RSVPs, reminders and two-way synchronization still need separate product decisions. See the [previous register](milestones/v2.9.0-REQUIREMENTS.md#future-requirements).

## Out of Scope

| Boundary | Reason |
| --- | --- |
| New ticketing, notification and external calendar services | Focus on when GigPress releases information through its existing public channels. |
| Anonymous draft links or a general editorial approval system | An authorized organizer can review a private selection within WordPress. |
| Rewriting independent WordPress articles or recalling a downloaded event | A separate publisher, subscriber or cache controls its copy. Verify fresh responses and revalidation at the origin. |
| Automatic duplicate merging, general localization work and a new CSV format | Preserve existing import contracts. Keep new UI text translatable and follow established accessibility conventions. |
| Changing public URLs, minimum runtimes, theme overrides or the release approval policy | Protect the existing audience, extensions and [release process](../docs/releasing.md). |

## Traceability

| Requirement | Phase | Status |
| --- | --- | --- |
| DRAFT-01 | Phase 29 | Complete |
| DRAFT-02 | Phase 29 | Complete |
| DRAFT-03 | Phase 29 | Complete |
| DRAFT-04 | Phase 29 | Complete |
| DRAFT-05 | Phase 29 | Complete |
| PUB-11 | Phase 29 | Complete |
| UPD-10 | Phase 29 | Complete |
| FIND-05 | Phase 30 | Complete |
| DRAFT-06 | Phase 30 | Complete |
| DRAFT-07 | Phase 30 | Complete |
| BULK-08 | Phase 30 | Complete |
| CSV-15 | Phase 30 | Complete |
| CSV-16 | Phase 30 | Complete |
| ANN-01 | Phase 31 | Complete |
| ANN-02 | Phase 31 | Complete |
| ANN-03 | Phase 31 | Complete |
| ANN-04 | Phase 31 | Complete |
| ANN-05 | Phase 31 | Complete |
| TOUR-02 | Phase 32 | Complete |
| PUB-12 | Phase 32 | Complete |
| FEED-13 | Phase 32 | Complete |
| UPD-11 | Phase 32 | Complete |
| REL-14 | Phase 32 | Complete |

All 23 requirements are mapped once and verified across [Phase 29](phases/29-publication-controls/29-VERIFICATION.md), [Phase 30](phases/30-draft-management-and-previews/30-VERIFICATION.md), [Phase 31](phases/31-scheduled-announcements/31-VERIFICATION.md) and [Phase 32](phases/32-publication-integrity-and-release-qualification/32-VERIFICATION.md). None are pending or unmapped. The [milestone audit](phases/32-publication-integrity-and-release-qualification/32-HANDOFF.md) is next.
