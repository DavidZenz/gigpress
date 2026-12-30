# Phase 31 · Scheduled Announcements

Approved December 30, 2026.

<domain>
Publishers can review one announcement for selected private performances in different timezones, find that announcement again and revise it before it takes effect. Visitors see the eligible selection together on fresh origin requests. Cover ANN-01 through ANN-05.
</domain>

<decisions>
## Implementation Decisions

- **D-01:** Add Schedule announcement alongside Publish selected drafts in Shows. Use the same explicit selection across pages for one show or a tour. Review the exact eligible dates, artists, venues, performance clocks and exclusions before confirmation. Add a Scheduled publication filter and a pending announcements view. Require both GigPress management and publishing access. Preserve keyboard and no-script operation.
- **D-02:** Choose one local announcement date and time for the set. Default to the WordPress site timezone, allow an explicit timezone and display the local choice, UTC offset and UTC equivalent. Reject missing wall times and offer both real occurrences of a repeated time. Keep the selection while correcting errors. Save the resolved instant independently of later site changes and of every performance clock.
- **D-03:** Commit one durable announcement for the complete reviewed group. Evaluate visibility against a single cutoff for each fresh origin request, including every page of a feed. Listings, blocks, downloads, subscriptions and exports must agree with WP-Cron disabled. Document the independent refresh behavior of caches and clients.
- **D-04:** Let publishers postpone or cancel a pending announcement. Require explicit publisher review of changes to scheduled performances. Keep copies separate. Protect newer decisions from concurrent edits, stale confirmations, retries and Undo. Cancellation leaves ordinary private drafts, with no performance or calendar cancellation and no change to articles. Once public, the announcement cannot withdraw dates.
</decisions>

<canonical_refs>
## Canonical References

- [Requirements](../../v2.10.0-REQUIREMENTS.md#scheduled-announcements), [roadmap](../../v2.10.0-ROADMAP.md#phase-31-scheduled-announcements), [Phase 30 handoff](../30-draft-management-and-previews/30-HANDOFF.md), [architecture](../../../research/ARCHITECTURE.md) and [pitfalls](../../../research/PITFALLS.md).
- [Visibility](../../../../lib/publication.php), [event clocks](../../../../lib/event-time.php), [request days](../../../../lib/public-day.php), [calendar identities](../../../../lib/calendar-state.php) and [subscriptions](../../../../output/ical.php).
- [Selection](../../../../admin/show-selection.php), [immediate publication](../../../../admin/bulk-publish.php), [rescheduling](../../../../admin/reschedule-apply.php), [tour checks](../../../../tests/compat/international-tours.php) and [public days](../../../../tests/compat/public-days.php).
</canonical_refs>

<code_context>
## Existing Code Insights

Reuse the site data lock and independent publication and performance states. A review expires after 15 minutes. A confirmed announcement must survive review expiry, a quiet site and a change of site timezone. Preserve the existing public URLs and CSV formats.
</code_context>

<specifics>
## Specific Ideas

Prepare 30 dates spanning Vienna, London and New York. Schedule them together, review a venue change and postpone to Friday, July 2, 2027 at 10:00 Europe/Vienna. At 07:59:59 UTC all remain private. At 08:00:00 UTC every eligible date becomes visible with its own local clock unchanged. Check cancellation, concurrent edits and an unrelated draft and public control separately.
</specifics>

<deferred>
## Deferred Ideas

Phase 32 owns milestone-wide release qualification. Keep release dispatch, deployment approval, public preview links, automatic article publication and changes to subscription addresses outside Phase 31.
</deferred>
