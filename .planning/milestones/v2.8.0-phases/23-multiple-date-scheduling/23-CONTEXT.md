# Phase 23 · Multiple-date Scheduling

Approved December 26, 2026.

<domain>
Create ordinary, independent shows from shared details and a finite list of dates. Review the exact proposed performances and protect existing ones. Cover DATE-01 through DATE-05.
</domain>

<decisions>
## Implementation Decisions

- **D-01:** Offer Multiple dates from Add a show. Enter details once, with individual venue and time overrides. Choose existing artists and venues, an optional active tour and an optional editable post. Preserve Add and Copy.
- **D-02:** Support individual dates and weekly schedules with selectable weekdays, an inclusive end date and exclusions. Limit each operation to 100 performances. Keep local times, untimed shows and multi-day spans across clock changes.
- **D-03:** Show a chronological preview with exact counts and correction. Match artist, venue, date and time as in CSV. Flag repeated proposals and existing shows including cancelled and sold-out performances. Ignore Trash. Recheck at confirmation and skip conflicts without overwriting existing shows.
- **D-04:** Create independent shows with IDs and edit links. Report saved, skipped and failed dates. Retry only failed dates and prevent duplicate submissions. Keep private reviews for 15 minutes and results for 24 hours as in Phase 22.
</decisions>

<canonical_refs>
[Requirements](../../v2.8.0-REQUIREMENTS.md#multiple-date-scheduling) · [Roadmap](../../v2.8.0-ROADMAP.md#phase-23-multiple-date-scheduling) · [Handoff](23-HANDOFF.md) · [Prior decisions](../22-bulk-editing/22-CONTEXT.md) · [Research](../../v2.8.0-research/ARCHITECTURE.md) · [Pitfalls](../../v2.8.0-research/PITFALLS.md)

- [admin/new.php](../../../../admin/new.php)
- [admin/handlers.php](../../../../admin/handlers.php)
- [admin/csv.php](../../../../admin/csv.php)
- [admin/csv-preview.php](../../../../admin/csv-preview.php)
- [lib/event-time.php](../../../../lib/event-time.php)
- [tests/compat/administration-entry.php](../../../../tests/compat/administration-entry.php)
- [tests/compat/csv-import.php](../../../../tests/compat/csv-import.php)
- [admin/bulk-edit.php](../../../../admin/bulk-edit.php)
- [admin/bulk-store.php](../../../../admin/bulk-store.php)
- [admin/bulk-apply.php](../../../../admin/bulk-apply.php)
- [admin/db.php](../../../../admin/db.php)
- [lib/mutation-lock.php](../../../../lib/mutation-lock.php)
- [tests/compat/bulk-editing.cjs](../../../../tests/compat/bulk-editing.cjs)
- [tools/release/matrix.py](../../../../tools/release/matrix.py)
</canonical_refs>

<code_context>
Follow the existing native forms and support keyboard use without JavaScript. Reuse the single-show validator and site timezone checks. Single-show preparation may insert related records. Keep it separate from preview. Scope review and results to the current site and administrator. Repeat collision checks under the mutation lock before writing.
</code_context>

<specifics>
Start the milestone exercise with a 12-date tour. Verify a second performance on the same day, clock changes, exclusions, cancellation, interrupted writes, replay and independent editing. Keep Add, Copy and CSV behavior intact.
</specifics>

<deferred>
Moving existing shows and verifying calendar continuity belong to Phase 24. No linked series, open-ended recurrence, automatic post creation or release in this phase.
</deferred>
