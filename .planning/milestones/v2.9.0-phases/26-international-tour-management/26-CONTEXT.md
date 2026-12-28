# Phase 26 · International Tour Management

Approved December 27, 2026.

<domain>
Preserve the advertised local time while scheduling, editing, moving, undoing and transferring a mixed-zone tour. Cover DATE-06, BULK-06, MOVE-03, BULK-07, CSV-13 and CSV-14. Build on [Phase 25](../25-timezone-foundations/25-HANDOFF.md).
</domain>

<decisions>
## Implementation Decisions

- **D-01:** For Multiple dates, copy each venue’s default when creating its show. Allow a timezone override for one performance. Preview the local time, offset and UTC instant for each performance. Resolve both boundaries before confirmation.
- **D-02:** A bulk venue change keeps each show’s own timezone unless the organizer explicitly applies the destination venue default, WordPress site time or a named zone. Preserve the advertised date and clock. Show the effect on each selected row and recheck it before writing.
- **D-03:** Move both dates by whole local calendar days. Preserve local clocks, seconds, inclusive spans, unknown times and relationships. Validate each boundary with the saved zone. Undo restores the original values including the timezone choice, without overwriting later edits. Protect linked moves as a group.
- **D-04:** Keep the 23-column CSV and existing saved mappings. Offer an optional 24th `Show timezone` column for named zones and explicit site time. Warn before a download loses timezone information. Report invalid identifiers and conflicting slots, preserve existing shows and leave venue defaults untouched.
</decisions>

<canonical_refs>
## Canonical References

- [Requirements](../../v2.9.0-REQUIREMENTS.md#international-tour-management), [roadmap](../../v2.9.0-ROADMAP.md#phase-26-international-tour-management), [milestone research](../../v2.9.0-research/ARCHITECTURE.md#phase-26--international-tour-management) and [time rules](../../../../lib/event-time.php).
- [Scheduler](../../../../admin/schedule-dates.php), [creation](../../../../admin/schedule-save.php), [bulk comparisons](../../../../admin/bulk-fields.php), [bulk confirmation](../../../../admin/bulk-apply.php), [move proposals](../../../../admin/reschedule-dates.php) and [move confirmation](../../../../admin/reschedule-apply.php).
- [CSV parsing and persistence](../../../../admin/csv.php), [preview](../../../../admin/csv-preview.php), [export](../../../../admin/csv-export.php), [mapping](../../../../admin/csv-mapping.php) and [spreadsheet check](../../../../tools/release/spreadsheet.py).
</canonical_refs>

<code_context>
## Existing Code Insights

Site time is saved as an empty choice. Copy a venue default once. Keep the existing identity of a performance by artist, venue, date and exact local clock. Existing single-show editing, private reviews, selective confirmation, retry, history, keyboard and script-free paths must continue to work. Use the existing mutation lock and transactional writes.
</code_context>

<specifics>
## Specific Ideas

On a Vienna site, the current scheduler and move validator accept 02:30 for New York on March 14, 2027 and reject it on March 28. The show clock requires the opposite. Both PHP 8.3.38 and 8.6.1 reproduced the mismatch at `3619ea8`. Cover the two autumn weekends as well as manual site offsets and partial-hour transitions. Retain the 100-date limit. Verify transfer through real spreadsheet software.
</specifics>

<deferred>
## Deferred Ideas

Public labels, calendar subscriptions, RSS and date membership remain Phase 27 work. Complete tour and calendar-client qualification belongs to Phase 28. No release or runtime version bump is part of Phase 26.
</deferred>
