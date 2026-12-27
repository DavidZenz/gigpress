# Project Research Summary

GigPress 2.9.0 · International Touring and Timezone Support · December 27, 2026

## Executive Summary

Keep the advertised local date and clock as the starting point. Recommend a venue default that an organizer can accept or override on an individual show. Keep existing shows in WordPress site time until an organizer explicitly changes them. Resolve each timed boundary with the rules for that date. These choices await Phase 25 discussion.

On the published 2.8.0 ZIP, a Vienna site returned 18:00 UTC for three July 15 performances entered at 20:00 in Vienna, London and New York. The intended instants are 18:00, 19:00 and 00:00 UTC the following day, respectively. All eight WordPress and PHP combinations agreed. No new runtime dependency is needed.

## Key Findings

| Topic | Finding | Implication |
| --- | --- | --- |
| [Stack](STACK.md) | WordPress site time can be a named zone or a manual offset. PHP supplies named zones, transition rules and immutable dates. | Preserve both legacy settings. Offer named choices for new venue and show zones. |
| [Features](FEATURES.md) | Users need the ticket time to survive entry, scheduling, transfer, rescheduling and calendar refresh. | Carry the same example tour through all four phases. |
| [Architecture](ARCHITECTURE.md) | The common date helper applies the site zone. Day membership uses a separate cutoff. The schema, editor and bulk operations each have their own integration points. | Add a shared way to resolve one show. Test date membership separately from the displayed clock. |
| [Pitfalls](PITFALLS.md) | Single-show and CSV validators accept repeated times that scheduling and moves reject. Clock changes can be shorter than an hour. | Distinguish reading old data from accepting newly entered times. Exercise both boundaries and separate client profiles. |

## Implications for Roadmap

1. **25 · Timezone Foundations.** Establish legacy behavior, venue defaults, individual choices, storage and clock-change validation first. Check a manual site offset, an old edit form and partial upgrades.
2. **26 · International Tour Management.** Carry the choice through scheduling, review, bulk edits, date moves, Undo and CSV. Compare each confirmed row to the preview and cover concurrent changes.
3. **27 · Public Listings and Calendar Accuracy.** Align local labels and machine times across public surfaces. Keep existing calendar identities and test filtering around midnight. Confirm the ordering, cutoff and template policy in this phase.
4. **28 · Calendar Interoperability and Release Qualification.** Reuse the upgraded tour in an independent calendar application. Check refresh after a move, cancellation and Undo. Verify the complete candidate matrix, including single-site and network upgrades from 2.8.0.

## Confidence Assessment

**High** for current behavior, dependency choices and the existing integration points. The source and measured package agree. **Medium** for the suggested editor defaults, CSV representation and date boundary policy. Those depend on the intended organizer experience. Client interoperability remains unverified for the new features until the installed candidate exists.

## Sources

- [Published GigPress 2.8.0](https://github.com/DavidZenz/gigpress/releases/tag/2.8.0), [upgrade pins](../../tools/release/baseline.json) and [prior tour acceptance](../milestones/v2.8.0-phases/24-rescheduling-and-calendar-continuity/24-ZIP-ACCEPTANCE.md).
- [WordPress site clock](https://developer.wordpress.org/reference/functions/wp_timezone_string/), [PHP timezone transitions](https://www.php.net/manual/en/datetimezone.gettransitions.php) and [iCalendar event semantics](https://www.rfc-editor.org/rfc/rfc5545.html#section-3.6.1). Additional sources are linked at the relevant decisions in each report.
