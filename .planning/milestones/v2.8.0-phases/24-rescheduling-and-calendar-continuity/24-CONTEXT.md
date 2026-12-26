# Phase 24 · Rescheduling and Calendar Continuity

Approved December 26, 2026.

<domain>
Move existing performances safely while preserving published listings and subscriptions. Qualify the integrated 2.8.0 milestone for a separate release decision. Cover MOVE-01, MOVE-02, PUB-07, FEED-09, UPD-08 and REL-12.
</domain>

<decisions>
## Implementation Decisions

- **D-01:** Offer **Reschedule selected shows** from the existing cross-page selection. Shift all selected dates earlier or later by a positive whole number of calendar days. Show original and proposed dates side by side. Keep IDs, local times, untimed shows and spans. Support keyboard use with scripts disabled.
- **D-02:** Keep previews private for 15 minutes and Undo available for 24 hours. Detect exact matches and missing or repeated local times. Move linked groups together or skip the whole group. Allow independent valid moves. Recheck at confirmation and Undo, preserve later edits and report outcomes.
- **D-03:** Keep the original block, shortcode, subscription URLs and calendar identities. Advance revisions only for changed calendar content. Keep cancellations visible and sold-out shows clearly labelled. Refresh the same subscriptions in a real client twice after rescheduling and after Undo.
- **D-04:** Use twelve independent performances. Move three, cancel one other and mark two others sold out. Check six changes and six untouched shows by ID. Test upgrades from verified 2.7.1 on both supported WordPress lines including multisite and failed installation recovery. Rehearse two matching ZIP builds and the full extended compatibility suite. Keep publication separate.
</decisions>

<canonical_refs>
[Requirements](../../v2.8.0-REQUIREMENTS.md#rescheduling-and-calendar-continuity) · [Roadmap](../../v2.8.0-ROADMAP.md#phase-24-rescheduling-and-calendar-continuity) · [Handoff](24-HANDOFF.md) · [Review and Undo](../22-bulk-editing/22-CONTEXT.md) · [Scheduling](../23-multiple-date-scheduling/23-CONTEXT.md) · [Release procedure](../../../../docs/releasing.md)

[Selection](../../../../admin/show-selection.php) · [Bulk transaction](../../../../admin/bulk-apply.php) · [Matching and local dates](../../../../admin/schedule-dates.php) · [Calendar state](../../../../lib/calendar-state.php) · [Calendar feed](../../../../output/ical.php) · [Installed upgrades](../../../../tests/compat/updates/browser.cjs) · [Matrix](../../../../tools/release/matrix.py)
</canonical_refs>

<code_context>
Compare exact artist, venue, date and time, including cancelled and sold-out rows and excluding Trash. Distinguish an occupied destination that will be vacated from one that must stay occupied. Keep the existing site and user boundaries and the verified 2.7.1 baseline.
</code_context>

<specifics>
If Friday needs Saturday's slot and Saturday cannot move, keep both original shows in place. A separate venue can still move. Exercise both seasonal time changes and the original published URLs.
</specifics>

<deferred>
No linked recurrence, changes to public routes, rewriting published posts, version bump, release dispatch or deployment approval.
</deferred>
