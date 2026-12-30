# Phase 32 · Publication Integrity and Release Qualification

Approved December 30, 2026.

<domain>
Qualify the private tour and upgrades for GigPress 2.10.0. Cover TOUR-02, PUB-12, FEED-13, UPD-11 and REL-14 with installed evidence, regression fixes and release guidance.
</domain>

<decisions>
## Implementation Decisions

- **D-01:** Follow one international tour through CSV import as drafts, private preview, reviewed scheduling, postponement, cancellation and later edits. Compare the same 30 show IDs and the intended Vienna, London and New York performance times on the installed candidate. Retain private and public controls.
- **D-02:** A signed-out visitor with no cookies and WP-Cron disabled must see no private content. Check the original deadline, one second before the new deadline, the exact second and later requests. Compare listings, blocks, theme overrides, metadata, filters, RSS, individual downloads and subscriptions. Verify conditional requests, private preview headers, paging, history limits and a quiet site. Premature exposure blocks release.
- **D-03:** Extend real khal and Thunderbird acceptance through the same tour. Keep the existing URL and client profile across repeated refreshes in Los Angeles and Auckland. Verify one event per newly eligible show, correct times, stable identities and revisions through a move and a public cancellation. Require absence of private events and duplicates.
- **D-04:** Use the native updater with the pinned 2.9.0 release on both single and network installations of WordPress 7.0 and 7.1. Preserve settings, data, pending review safety, template overrides and subscriptions. Reproduce the ZIP and manifest from two clean builds. Require every existing compatibility job plus the new scenarios, keep verifiable evidence and document recovery and cache limits.
</decisions>

<canonical_refs>
## Canonical References

- [Requirements](../../v2.10.0-REQUIREMENTS.md), [roadmap](../../v2.10.0-ROADMAP.md#phase-32-publication-integrity-and-release-qualification), [milestone research](../../../research/SUMMARY.md), [prior handoff](../31-scheduled-announcements/31-HANDOFF.md) and [draft handoff](../30-draft-management-and-previews/30-HANDOFF.md).
- [Import and preview](../../../../tests/compat/publication.cjs), [scheduled boundary](../../../../tests/compat/announcements.cjs), [public clocks](../../../../tests/compat/public-timezones.cjs), [shared cutoff](../../../../lib/publication.php) and [HTTP responses](../../../../lib/feed-response.php).
- [Tour subscriptions](../../../../tests/compat/tour-calendars.cjs), [feed reader](../../../../tests/compat/tour-client.py), [real client guide](../../../../tests/compat/README-calendar-acceptance.md), [observations](../../../../tests/compat/calendar/verify.py) and [upgrade checks](../../../../tests/compat/updates/browser.cjs).
- [Baseline](../../../../tools/release/baseline.json), [build](../../../../tools/release/candidate.py), [compatibility](../../../../tools/release/matrix.py), [release guide](../../../../docs/releasing.md) and [workflow](../../../../.github/workflows/release.yml).
</canonical_refs>

<code_context>
## Existing Code Insights

Phase 30 exercises CSV import and a private preview. Phase 31 inserts performances directly to test the deadline independently. Connect those workflows and reuse the disposable fixture clock. Keep existing four-feed, spreadsheet and 12-show client checks. Bind evidence to the exact candidate and the installed WordPress versions.
</code_context>

<specifics>
## Specific Ideas

Postpone the announcement to July 2, 2027 at 10:00 in Vienna. All dates remain private at 07:59:59 UTC and become public at 08:00:00 UTC. Distinguish cancellation of a pending announcement from cancellation of an already public performance.
</specifics>

<deferred>
## Deferred Ideas

Keep milestone audit, publication, version changes and deployment approval separate. Client polling intervals and third-party caches remain outside the origin guarantee.
</deferred>
