# Project Research Summary

GigPress 2.10.0 · Show Drafts and Scheduled Announcements · December 28, 2026

## Executive Summary

Give the show its own publication state. Keep the performance status, local clock and related WordPress article independent. A publisher should be able to prepare a tour privately, check exactly what will appear and reveal all selected dates at one instant.

Two installed tests across eight combinations of WordPress and PHP gave the same result on [GigPress 2.9.0](https://github.com/DavidZenz/gigpress/releases/tag/2.9.0). A contributor's related article was a draft, yet the show was immediately public. Scheduling an author's article for the future also left the performance visible. An empty filtered subscription still named its artist. Test everything a visitor receives, including names and links.

## Key Findings

| Topic | Finding | Consequence |
| --- | --- | --- |
| [Stack](STACK.md) | GigPress already has versioned tables, capability checks, review records, a request clock and calendar validators. | Keep current runtime requirements. No new service or dependency is needed. |
| [Features](FEATURES.md) | Editors must distinguish changing a show, publishing it and publishing an article. | Display intent and consequences before each public action. Keep older sites' schedules intact. |
| [Architecture](ARCHITECTURE.md) | Listing, sidebar, related-post and feed queries have separate selection paths. | Share one visibility rule and apply it before menus, counts, limits or pagination. Authorize private previews separately. |
| [Pitfalls](PITFALLS.md) | A scheduled task can run late. A stale selection, title, Undo or cached preview can expose a private date. | Compare the effective announcement time on each origin request, bind reviews to current state and test the transition across every output. |

## Implications for Roadmap

1. **Phase 29 · Publication Controls.** Establish the migration, save behavior, rights, post handling and complete public read boundary first. Settle the four editor decisions before planning the implementation.
2. **Phase 30 · Draft Management and Previews.** Add list filters, authenticated previews, safe copying, reviewed publication and draft imports on that foundation. Reuse site and user scoping and preserve both CSV formats.
3. **Phase 31 · Scheduled Announcements.** Review one common instant and allow a pending reveal to be changed or cancelled. Honor it even on a quiet site. Protect the original performance times and the unselected dates.
4. **Phase 32 · Publication Integrity and Release Qualification.** Use 30 dates in different zones, a Friday reveal at 10:00 in Vienna, existing subscribers and control records. Rehearse upgrades from the [pinned 2.9.0 assets](../../tools/release/baseline.json) and run the complete compatibility suite against the candidate ZIP.

## Confidence Assessment

**High** for current behavior on the installed package and the location of public reads. The checks used WordPress 7.0.9 and 7.1.5 with PHP 8.3.38, 8.4.29, 8.5.14 and 8.6.1. The release tooling passed 45 offline tests and confirmed the published baseline.

**Open** for the editor defaults, publication authority, whether a public show can return to draft and the linked-post workflow. Decide those in Phase 29. Later phases should verify concurrent publication, invalidated reviews, daylight saving transitions, external cache boundaries and subscriber refresh against working code.

## Sources

The [2.9.0 milestone audit](../milestones/v2.9.0-MILESTONE-AUDIT.md) and [release rehearsal](../milestones/v2.9.0-phases/28-calendar-interoperability-and-release-qualification/28-ZIP-ACCEPTANCE.md) establish the compatibility contract. The research files above link to the relevant source code, WordPress APIs, calendar standards and HTTP behavior. The [release guide](../../docs/releasing.md) governs any later release.
